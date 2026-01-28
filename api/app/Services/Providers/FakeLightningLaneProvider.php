<?php

namespace App\Services\Providers;

use App\Contracts\LightningLaneProviderInterface;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

class FakeLightningLaneProvider implements LightningLaneProviderInterface
{
    /**
     * Gera slots aleatórios simulando disponibilidade.
     * Slots são gerados entre 09:00 e 22:00.
     * Cada chamada pode gerar slots diferentes para simular "abrindo vaga".
     */
    public function getAvailability(User $user, string $entityId, Carbon $visitDate): array
    {
        // Simular variação: às vezes tem disponibilidade, às vezes não
        if (rand(1, 100) <= 30) {
            return []; // 30% de chance de não ter disponibilidade
        }

        $slots = [];
        $numSlots = rand(3, 12); // Entre 3 e 12 slots disponíveis

        // Horário de funcionamento: 09:00 às 22:00
        $startHour = 9;
        $endHour = 22;

        for ($i = 0; $i < $numSlots; $i++) {
            $hour = rand($startHour, $endHour);
            $minute = rand(0, 3) * 15; // Intervalos de 15 minutos (00, 15, 30, 45)

            $slotTime = Carbon::createFromDate(
                $visitDate->year,
                $visitDate->month,
                $visitDate->day,
                $hour,
                $minute,
                0,
                $visitDate->timezone ?? 'America/New_York'
            );

            // Score: slots mais próximos do meio-dia e meio da tarde têm score maior
            $score = $this->calculateScore($hour, $minute);

            $slots[] = [
                'time' => $slotTime->toIso8601String(),
                'score' => $score,
            ];
        }

        // Ordenar por horário
        usort($slots, function ($a, $b) {
            return strtotime($a['time']) <=> strtotime($b['time']);
        });

        return $slots;
    }

    /**
     * Calcula score de um slot baseado no horário.
     * Slots entre 10:00-14:00 e 17:00-20:00 têm score maior.
     */
    private function calculateScore(int $hour, int $minute): int
    {
        $score = 5; // Base

        // Horários de pico têm score maior
        if (($hour >= 10 && $hour < 14) || ($hour >= 17 && $hour < 20)) {
            $score = 10;
        } elseif ($hour >= 14 && $hour < 17) {
            $score = 8;
        } elseif ($hour >= 9 && $hour < 10) {
            $score = 7;
        } elseif ($hour >= 20 && $hour < 22) {
            $score = 6;
        }

        return $score;
    }

    /**
     * Retorna reservas atuais do usuário (mock).
     * Na implementação real, consultaria a API externa.
     */
    public function getCurrentReservations(User $user, Carbon $visitDate): array
    {
        // Na implementação FAKE, retornamos vazio
        // As reservas são gerenciadas pelo banco de dados local (ll_reservations)
        return [];
    }

    /**
     * Realiza uma nova reserva (book).
     */
    public function book(User $user, string $entityId, string $entityName, string $slotTime): array
    {
        // Simular sucesso/erro ocasional
        if (rand(1, 100) <= 5) {
            // 5% de chance de erro
            return [
                'success' => false,
                'external_reservation_id' => null,
                'message' => 'Falha ao realizar reserva (simulado)',
            ];
        }

        // Gerar ID externo fake
        $externalId = 'FAKE-' . Str::upper(Str::random(12)) . '-' . time();

        return [
            'success' => true,
            'external_reservation_id' => $externalId,
            'message' => 'Reserva realizada com sucesso',
            'reservation_time' => $slotTime,
        ];
    }

    /**
     * Modifica uma reserva existente.
     */
    public function modify(User $user, string $externalReservationId, string $slotTime): array
    {
        // Simular sucesso/erro ocasional
        if (rand(1, 100) <= 5) {
            // 5% de chance de erro
            return [
                'success' => false,
                'message' => 'Falha ao modificar reserva (simulado)',
            ];
        }

        return [
            'success' => true,
            'message' => 'Reserva modificada com sucesso',
            'reservation_time' => $slotTime,
        ];
    }
}
