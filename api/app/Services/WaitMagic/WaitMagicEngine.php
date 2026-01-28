<?php

namespace App\Services\WaitMagic;

use App\Contracts\LightningLaneProviderInterface;
use App\Models\LlReservation;
use App\Models\WaitMagicAttempt;
use App\Models\WaitMagicRule;
use App\Models\WaitMagicSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class WaitMagicEngine
{
    protected LightningLaneProviderInterface $provider;

    public function __construct(LightningLaneProviderInterface $provider)
    {
        $this->provider = $provider;
    }

    /**
     * Executa uma sessão WaitMagic.
     */
    public function runSession(WaitMagicSession $session): void
    {
        Log::channel('waitmagic')->info("Iniciando execução da sessão {$session->id}", [
            'session_id' => $session->id,
            'user_id' => $session->user_id,
            'park_name' => $session->park_name,
        ]);

        // Verificar se a sessão está rodando
        if ($session->status !== 'RUNNING') {
            Log::channel('waitmagic')->info("Sessão {$session->id} não está em status RUNNING", [
                'session_id' => $session->id,
                'status' => $session->status,
            ]);
            return;
        }

        // Verificar rate limit
        $rateLimitKey = "waitmagic:{$session->user_id}:{$session->id}:attempts";
        $attemptsThisHour = RateLimiter::attempts($rateLimitKey);

        if ($attemptsThisHour >= $session->max_attempts_per_hour) {
            Log::channel('waitmagic')->warning("Rate limit atingido para sessão {$session->id}", [
                'session_id' => $session->id,
                'attempts_this_hour' => $attemptsThisHour,
                'max_attempts' => $session->max_attempts_per_hour,
            ]);

            // Criar attempt de RATE_LIMITED
            $this->createAttempt($session, null, 'RATE_LIMITED', 'Rate limit atingido');
            return;
        }

        // Incrementar contador de rate limit
        RateLimiter::hit($rateLimitKey, 3600); // 1 hora

        // Processar com lock FOR UPDATE
        DB::transaction(function () use ($session) {
            // Reload com lock
            $lockedSession = WaitMagicSession::where('id', $session->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedSession || $lockedSession->status !== 'RUNNING') {
                return;
            }

            // Obter regras ativas ordenadas por prioridade
            $rules = $lockedSession->activeRules()->orderBy('priority', 'asc')->get();

            if ($rules->isEmpty()) {
                Log::channel('waitmagic')->info("Nenhuma regra ativa para sessão {$session->id}");
                $lockedSession->last_run_at = now();
                $lockedSession->save();
                return;
            }

            $sessionFinished = false;

            foreach ($rules as $rule) {
                try {
                    $result = $this->processRule($lockedSession, $rule);

                    if ($result['session_finished']) {
                        $sessionFinished = true;
                        break;
                    }
                } catch (\Exception $e) {
                    Log::channel('waitmagic')->error("Erro ao processar regra {$rule->id}", [
                        'session_id' => $lockedSession->id,
                        'rule_id' => $rule->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    $this->createAttempt($lockedSession, $rule, 'ERROR', "Erro: {$e->getMessage()}");
                }
            }

            // Atualizar última execução
            $lockedSession->last_run_at = now();

            if ($sessionFinished) {
                $lockedSession->status = 'FINISHED';
                $lockedSession->stopped_at = now();
            }

            $lockedSession->save();
        });
    }

    /**
     * Processa uma regra individual.
     */
    protected function processRule(WaitMagicSession $session, WaitMagicRule $rule): array
    {
        $user = $session->user;
        $visitDate = $session->visit_date;

        // Obter reserva atual para esta entidade
        $currentReservation = LlReservation::where('user_id', $user->id)
            ->where('entity_id', $rule->entity_id)
            ->whereDate('reservation_time', $visitDate->toDateString())
            ->first();

        // Consultar disponibilidade
        $slots = $this->provider->getAvailability($user, $rule->entity_id, $visitDate);

        if (empty($slots)) {
            $this->createAttempt($session, $rule, 'NO_AVAILABILITY', 'Nenhum slot disponível');
            return ['session_finished' => false];
        }

        // Escolher melhor slot
        $bestSlot = $this->chooseBestSlot($rule, $slots, $currentReservation);

        if (!$bestSlot) {
            $this->createAttempt($session, $rule, 'NO_AVAILABILITY', 'Nenhum slot adequado encontrado');
            return ['session_finished' => false];
        }

        // Se já existe reserva, verificar se vale a pena trocar
        if ($currentReservation) {
            $currentTime = Carbon::parse($currentReservation->reservation_time);
            $newTime = Carbon::parse($bestSlot['time']);

            $improvementMinutes = $this->calculateImprovement(
                $rule,
                $currentTime,
                $newTime
            );

            if ($improvementMinutes < $rule->min_improvement_minutes) {
                $this->createAttempt($session, $rule, 'NO_AVAILABILITY', "Melhoria insuficiente: {$improvementMinutes} min");
                return ['session_finished' => false];
            }

            // Modificar reserva
            DB::transaction(function () use ($user, $currentReservation, $bestSlot, $rule, $session) {
                $result = $this->provider->modify(
                    $user,
                    $currentReservation->external_reservation_id,
                    $bestSlot['time']
                );

                if ($result['success']) {
                    $currentReservation->reservation_time = Carbon::parse($bestSlot['time']);
                    $currentReservation->save();

                    $attemptNo = $session->attempts()
                        ->where('rule_id', $rule->id)
                        ->max('attempt_no') ?? 0;

                    $this->createAttempt(
                        $session,
                        $rule,
                        'SUCCESS',
                        "Reserva modificada: {$bestSlot['time']}",
                        $attemptNo + 1,
                        ['new_slot' => $bestSlot],
                        $result
                    );
                } else {
                    $this->createAttempt($session, $rule, 'ERROR', $result['message'] ?? 'Falha ao modificar');
                }
            });
        } else {
            // Criar nova reserva
            DB::transaction(function () use ($user, $rule, $bestSlot, $session) {
                $result = $this->provider->book(
                    $user,
                    $rule->entity_id,
                    $rule->entity_name,
                    $bestSlot['time']
                );

                if ($result['success']) {
                    LlReservation::create([
                        'user_id' => $user->id,
                        'entity_id' => $rule->entity_id,
                        'entity_name' => $rule->entity_name,
                        'reservation_time' => Carbon::parse($bestSlot['time']),
                        'external_reservation_id' => $result['external_reservation_id'],
                        'source' => 'FAKE',
                    ]);

                    $attemptNo = $session->attempts()
                        ->where('rule_id', $rule->id)
                        ->max('attempt_no') ?? 0;

                    $this->createAttempt(
                        $session,
                        $rule,
                        'SUCCESS',
                        "Reserva criada: {$bestSlot['time']}",
                        $attemptNo + 1,
                        ['slot' => $bestSlot],
                        $result
                    );
                } else {
                    $this->createAttempt($session, $rule, 'ERROR', $result['message'] ?? 'Falha ao criar reserva');
                }
            });
        }

        // Se mode é BOOK_ONCE e criamos/modificamos com sucesso, finalizar sessão
        if ($session->mode === 'BOOK_ONCE') {
            return ['session_finished' => true];
        }

        return ['session_finished' => false];
    }

    /**
     * Escolhe o melhor slot baseado na regra.
     */
    protected function chooseBestSlot(WaitMagicRule $rule, array $slots, ?LlReservation $currentReservation): ?array
    {
        if (empty($slots)) {
            return null;
        }

        $visitDate = $rule->session->visit_date;
        $targetStart = $rule->target_time_start;
        $targetEnd = $rule->target_time_end;

        $bestSlot = null;
        $bestScore = -1;

        foreach ($slots as $slot) {
            $slotTime = Carbon::parse($slot['time']);
            $slotHour = (int) $slotTime->format('H');
            $slotMinute = (int) $slotTime->format('i');
            $slotTimeOfDay = Carbon::createFromTime($slotHour, $slotMinute, 0);

            // Verificar se está dentro da janela desejada
            $inWindow = false;
            if ($targetStart && $targetEnd) {
                $targetStartTime = Carbon::parse($targetStart);
                $targetEndTime = Carbon::parse($targetEnd);

                if ($slotTimeOfDay->between($targetStartTime, $targetEndTime)) {
                    $inWindow = true;
                }
            }

            // Verificar se está permitido (earlier/later)
            $allowed = true;
            if ($targetStart) {
                $targetStartTime = Carbon::parse($targetStart);
                if ($slotTimeOfDay->lt($targetStartTime) && !$rule->allow_earlier) {
                    $allowed = false;
                }
            }
            if ($targetEnd) {
                $targetEndTime = Carbon::parse($targetEnd);
                if ($slotTimeOfDay->gt($targetEndTime) && !$rule->allow_later) {
                    $allowed = false;
                }
            }

            if (!$allowed) {
                continue;
            }

            // Calcular score
            $score = $slot['score'] ?? 5;

            // Bonus se está na janela
            if ($inWindow) {
                $score += 10;
            }

            // Se existe reserva atual, verificar melhoria
            if ($currentReservation) {
                $currentTime = Carbon::parse($currentReservation->reservation_time);
                $improvement = $this->calculateImprovement($rule, $currentTime, $slotTime);

                if ($improvement >= $rule->min_improvement_minutes) {
                    $score += ($improvement * 2); // Bonus por melhoria
                } else {
                    continue; // Não vale a pena
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSlot = $slot;
            }
        }

        return $bestSlot;
    }

    /**
     * Calcula melhoria em minutos.
     */
    protected function calculateImprovement(WaitMagicRule $rule, Carbon $currentTime, Carbon $newTime): int
    {
        $targetStart = $rule->target_time_start;
        if (!$targetStart) {
            return 0; // Sem janela de destino, não calculamos melhoria
        }

        $targetStartTime = Carbon::parse($targetStart);
        $targetDate = $currentTime->copy()->setTimeFromTimeString($targetStart);

        $currentDiff = abs($currentTime->diffInMinutes($targetDate));
        $newDiff = abs($newTime->diffInMinutes($targetDate));

        return $currentDiff - $newDiff; // Positivo se melhorou
    }

    /**
     * Cria um registro de attempt.
     */
    protected function createAttempt(
        WaitMagicSession $session,
        ?WaitMagicRule $rule,
        string $status,
        string $message,
        ?int $attemptNo = null,
        ?array $requestPayload = null,
        ?array $responsePayload = null
    ): WaitMagicAttempt {
        if ($attemptNo === null) {
            $maxAttemptNo = $session->attempts()
                ->where('rule_id', $rule?->id)
                ->max('attempt_no') ?? 0;
            $attemptNo = $maxAttemptNo + 1;
        }

        return WaitMagicAttempt::create([
            'session_id' => $session->id,
            'rule_id' => $rule?->id,
            'attempt_no' => $attemptNo,
            'status' => $status,
            'message' => $message,
            'request_payload' => $requestPayload,
            'response_payload' => $responsePayload,
            'executed_at' => now(),
        ]);
    }
}
