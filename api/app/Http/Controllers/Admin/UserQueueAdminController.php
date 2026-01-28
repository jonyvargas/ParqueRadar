<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserQueue;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserQueueAdminController extends Controller
{
    /**
     * Listar todas as filas dos usuários (admin)
     */
    public function index(Request $request): JsonResponse
    {
        $query = UserQueue::with('user')
            ->orderBy('started_at', 'desc');

        // Filtro por status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Busca por nome da atração ou usuário
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('entity_name', 'like', "%{$search}%")
                  ->orWhere('entity_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $queues = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $queues,
        ]);
    }

    /**
     * Exibir fila específica
     */
    public function show(string $id): JsonResponse
    {
        $queue = UserQueue::with('user')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $queue,
        ]);
    }

    /**
     * Excluir fila
     */
    public function destroy(string $id): JsonResponse
    {
        $queue = UserQueue::findOrFail($id);
        $queue->delete();

        return response()->json([
            'success' => true,
            'message' => 'Fila excluída com sucesso',
        ]);
    }
}
