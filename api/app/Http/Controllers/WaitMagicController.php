<?php

namespace App\Http\Controllers;

use App\Models\LlReservation;
use App\Models\WaitMagicAttempt;
use App\Models\WaitMagicRule;
use App\Models\WaitMagicSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WaitMagicController extends Controller
{
    /**
     * Lista sessões do usuário autenticado.
     */
    public function sessions(Request $request): JsonResponse
    {
        $user = Auth::user();
        $sessions = WaitMagicSession::where('user_id', $user->id)
            ->with(['rules' => function ($query) {
                $query->orderBy('priority', 'asc');
            }])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * Cria uma nova sessão.
     */
    public function storeSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'park_name' => 'required|string|max:120',
            'visit_date' => 'required|date|after_or_equal:today',
            'mode' => 'required|in:BOOK_ONCE,MODIFY_UNTIL_STOPPED',
            'max_attempts_per_hour' => 'integer|min:1|max:100|nullable',
            'run_interval_seconds' => 'integer|min:10|max:3600|nullable',
        ]);

        $session = WaitMagicSession::create([
            'user_id' => Auth::id(),
            'park_name' => $validated['park_name'],
            'visit_date' => $validated['visit_date'],
            'mode' => $validated['mode'],
            'status' => 'STOPPED',
            'max_attempts_per_hour' => $validated['max_attempts_per_hour'] ?? 20,
            'run_interval_seconds' => $validated['run_interval_seconds'] ?? 60,
        ]);

        return response()->json([
            'success' => true,
            'data' => $session,
        ], 201);
    }

    /**
     * Obtém uma sessão específica.
     */
    public function showSession(string $id): JsonResponse
    {
        $user = Auth::user();
        $session = WaitMagicSession::where('user_id', $user->id)
            ->where('id', $id)
            ->with(['rules', 'attempts' => function ($query) {
                $query->orderBy('executed_at', 'desc')->limit(50);
            }])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    /**
     * Inicia uma sessão.
     */
    public function startSession(string $id): JsonResponse
    {
        $user = Auth::user();
        
        return DB::transaction(function () use ($user, $id) {
            $session = WaitMagicSession::where('user_id', $user->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status === 'RUNNING') {
                return response()->json([
                    'success' => false,
                    'message' => 'Sessão já está em execução',
                ], 400);
            }

            // Verificar se há regras ativas
            $activeRules = $session->rules()->where('active', true)->count();
            if ($activeRules === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Adicione pelo menos uma regra ativa antes de iniciar',
                ], 400);
            }

            $session->update([
                'status' => 'RUNNING',
                'started_at' => now(),
                'stopped_at' => null,
                'last_error' => null,
            ]);

            Log::channel('waitmagic')->info("Sessão {$id} iniciada", [
                'session_id' => $id,
                'user_id' => $user->id,
            ]);

            return response()->json([
                'success' => true,
                'data' => $session->fresh(),
            ]);
        });
    }

    /**
     * Pausa uma sessão.
     */
    public function pauseSession(string $id): JsonResponse
    {
        $user = Auth::user();
        
        return DB::transaction(function () use ($user, $id) {
            $session = WaitMagicSession::where('user_id', $user->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'RUNNING') {
                return response()->json([
                    'success' => false,
                    'message' => 'Sessão não está em execução',
                ], 400);
            }

            $session->update([
                'status' => 'PAUSED',
            ]);

            return response()->json([
                'success' => true,
                'data' => $session->fresh(),
            ]);
        });
    }

    /**
     * Para uma sessão.
     */
    public function stopSession(string $id): JsonResponse
    {
        $user = Auth::user();
        
        return DB::transaction(function () use ($user, $id) {
            $session = WaitMagicSession::where('user_id', $user->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $session->update([
                'status' => 'STOPPED',
                'stopped_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'data' => $session->fresh(),
            ]);
        });
    }

    /**
     * Cria uma regra para uma sessão.
     */
    public function storeRule(Request $request, string $sessionId): JsonResponse
    {
        $user = Auth::user();
        $session = WaitMagicSession::where('user_id', $user->id)
            ->where('id', $sessionId)
            ->firstOrFail();

        $validated = $request->validate([
            'entity_id' => 'required|string|max:120',
            'entity_name' => 'required|string|max:160',
            'priority' => 'integer|min:1|nullable',
            'target_time_start' => 'nullable|date_format:H:i:s',
            'target_time_end' => 'nullable|date_format:H:i:s|after:target_time_start',
            'allow_earlier' => 'boolean|nullable',
            'allow_later' => 'boolean|nullable',
            'min_improvement_minutes' => 'integer|min:0|nullable',
            'active' => 'boolean|nullable',
        ]);

        $rule = WaitMagicRule::create([
            'session_id' => $session->id,
            'entity_id' => $validated['entity_id'],
            'entity_name' => $validated['entity_name'],
            'priority' => $validated['priority'] ?? 1,
            'target_time_start' => $validated['target_time_start'] ?? null,
            'target_time_end' => $validated['target_time_end'] ?? null,
            'allow_earlier' => $validated['allow_earlier'] ?? true,
            'allow_later' => $validated['allow_later'] ?? true,
            'min_improvement_minutes' => $validated['min_improvement_minutes'] ?? 5,
            'active' => $validated['active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $rule,
        ], 201);
    }

    /**
     * Remove uma regra.
     */
    public function destroyRule(string $id): JsonResponse
    {
        $user = Auth::user();
        $rule = WaitMagicRule::whereHas('session', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->where('id', $id)
        ->firstOrFail();

        $rule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Regra removida com sucesso',
        ]);
    }

    /**
     * Lista attempts de uma sessão.
     */
    public function attempts(Request $request, string $sessionId): JsonResponse
    {
        $user = Auth::user();
        $session = WaitMagicSession::where('user_id', $user->id)
            ->where('id', $sessionId)
            ->firstOrFail();

        $attempts = WaitMagicAttempt::where('session_id', $session->id)
            ->with('rule')
            ->orderBy('executed_at', 'desc')
            ->paginate($request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $attempts,
        ]);
    }

    /**
     * Lista reservas do usuário.
     */
    public function reservations(Request $request): JsonResponse
    {
        $user = Auth::user();
        $date = $request->get('date');

        $query = LlReservation::where('user_id', $user->id);

        if ($date) {
            $query->whereDate('reservation_time', $date);
        }

        $reservations = $query->orderBy('reservation_time', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $reservations,
        ]);
    }
}
