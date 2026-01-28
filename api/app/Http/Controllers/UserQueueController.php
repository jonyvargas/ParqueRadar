<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserQueue;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class UserQueueController extends Controller
{
    /**
     * Entrar na fila
     */
    public function enterQueue(Request $request)
    {
        $request->validate([
            'entity_id' => 'required|string',
            'entity_name' => 'nullable|string',
            'wait_time' => 'nullable|integer|min:0',
        ]);

        $user = Auth::user();
        
        // Verificar se já está em fila para esta atração
        $existingQueue = UserQueue::where('user_id', $user->id)
            ->where('entity_id', $request->entity_id)
            ->where('status', 'em_fila')
            ->first();

        if ($existingQueue) {
            return response()->json([
                'success' => false,
                'message' => 'Você já está na fila desta atração',
            ], 400);
        }

        $queue = UserQueue::create([
            'user_id' => $user->id,
            'entity_id' => $request->entity_id,
            'entity_name' => $request->entity_name,
            'status' => 'em_fila',
            'started_at' => now(),
            'wait_time_at_start' => $request->wait_time ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Você entrou na fila!',
            'data' => $queue,
        ], 201);
    }

    /**
     * Abandonar fila
     */
    public function abandonQueue(Request $request, $id)
    {
        $user = Auth::user();
        
        $queue = UserQueue::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'em_fila')
            ->first();

        if (!$queue) {
            return response()->json([
                'success' => false,
                'message' => 'Fila não encontrada ou já finalizada',
            ], 404);
        }

        $startedAt = Carbon::parse($queue->started_at);
        $abandonedAt = now();
        $timeInQueue = (int) round($startedAt->diffInMinutes($abandonedAt));

        $queue->update([
            'status' => 'abandonada',
            'abandoned_at' => $abandonedAt,
            'time_in_queue_before_abandon' => $timeInQueue,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Você abandonou a fila',
            'data' => $queue,
        ]);
    }

    /**
     * Entrar na atração
     */
    public function enterAttraction(Request $request, $id)
    {
        $user = Auth::user();
        
        $queue = UserQueue::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'em_fila')
            ->first();

        if (!$queue) {
            return response()->json([
                'success' => false,
                'message' => 'Fila não encontrada ou já finalizada',
            ], 404);
        }

        $startedAt = Carbon::parse($queue->started_at);
        $enteredAt = now();
        $totalTimeInQueue = (int) round($startedAt->diffInMinutes($enteredAt));

        $queue->update([
            'status' => 'concluida',
            'entered_at' => $enteredAt,
            'total_time_in_queue' => $totalTimeInQueue,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Você entrou na atração!',
            'data' => $queue,
        ]);
    }

    /**
     * Listar filas do usuário
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $status = $request->query('status');
        
        $query = UserQueue::where('user_id', $user->id)
            ->orderBy('started_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $queues = $query->get();

        return response()->json([
            'success' => true,
            'data' => $queues,
        ]);
    }

    /**
     * Verificar se está em fila para uma atração específica
     */
    public function checkQueue(Request $request)
    {
        $user = Auth::user();
        $entityId = $request->query('entity_id');

        if (!$entityId) {
            return response()->json([
                'success' => false,
                'message' => 'entity_id é obrigatório',
            ], 400);
        }

        $queue = UserQueue::where('user_id', $user->id)
            ->where('entity_id', $entityId)
            ->where('status', 'em_fila')
            ->first();

        return response()->json([
            'success' => true,
            'in_queue' => $queue !== null,
            'data' => $queue,
        ]);
    }

    /**
     * Buscar todas as filas ativas do usuário (otimizado para múltiplas verificações)
     */
    public function getAllActiveQueues(Request $request)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuário não autenticado',
            ], 401);
        }
        
        $queues = UserQueue::where('user_id', $user->id)
            ->where('status', 'em_fila')
            ->get();

        // Converter para array associativo com entity_id como chave
        $queuesMap = [];
        foreach ($queues as $queue) {
            $queuesMap[$queue->entity_id] = $queue;
        }

        return response()->json([
            'success' => true,
            'data' => $queuesMap,
        ]);
    }

    /**
     * Contar total de usuários na fila de uma entidade específica
     */
    public function countUsersInQueue(Request $request)
    {
        $request->validate([
            'entity_id' => 'required|string',
        ]);

        $count = UserQueue::where('entity_id', $request->entity_id)
            ->where('status', 'em_fila')
            ->count();

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Contar total de usuários na fila para múltiplas entidades de uma vez (otimizado)
     */
    public function countUsersInQueues(Request $request)
    {
        $request->validate([
            'entity_ids' => 'required|array',
            'entity_ids.*' => 'string',
        ]);

        $entityIds = $request->entity_ids;
        
        // Buscar todos os contadores de uma vez usando groupBy
        $counts = UserQueue::whereIn('entity_id', $entityIds)
            ->where('status', 'em_fila')
            ->selectRaw('entity_id, COUNT(*) as count')
            ->groupBy('entity_id')
            ->pluck('count', 'entity_id')
            ->toArray();

        // Criar um objeto com todos os contadores (incluindo zeros para entidades sem fila)
        $result = [];
        foreach ($entityIds as $entityId) {
            $result[$entityId] = $counts[$entityId] ?? 0;
        }

        return response()->json([
            'success' => true,
            'counts' => $result,
        ]);
    }
}
