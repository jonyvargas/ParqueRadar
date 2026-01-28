<?php

namespace App\Http\Controllers;

use App\Models\Falha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FalhaController extends Controller
{
    /**
     * Listar falhas
     */
    public function index(Request $request): JsonResponse
    {
        $query = Falha::with('monitoramento')->orderBy('created_at', 'desc');

        // Filtrar por resolvida
        if ($request->has('resolvida')) {
            $query->where('resolvida', $request->boolean('resolvida'));
        }

        // Filtrar por tipo
        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        // Filtrar por monitoramento
        if ($request->has('monitoramento_id')) {
            $query->where('monitoramento_id', $request->monitoramento_id);
        }

        // Busca por texto
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('titulo', 'like', "%{$search}%")
                  ->orWhere('mensagem', 'like', "%{$search}%")
                  ->orWhere('entity_name', 'like', "%{$search}%");
            });
        }

        // Paginação
        $perPage = $request->get('per_page', 20);
        $falhas = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $falhas->items(),
            'pagination' => [
                'current_page' => $falhas->currentPage(),
                'last_page' => $falhas->lastPage(),
                'per_page' => $falhas->perPage(),
                'total' => $falhas->total(),
            ],
        ]);
    }

    /**
     * Criar uma nova falha
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'monitoramento_id' => 'nullable|exists:monitoramentos,id',
            'entity_id' => 'nullable|string',
            'entity_name' => 'nullable|string',
            'entity_type' => 'nullable|string',
            'tipo' => 'required|string|max:100',
            'titulo' => 'required|string|max:255',
            'mensagem' => 'required|string',
            'stack_trace' => 'nullable|string',
            'contexto' => 'nullable|array',
            'status_code' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $falha = Falha::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Falha registrada com sucesso',
            'data' => $falha->load('monitoramento'),
        ], 201);
    }

    /**
     * Exibir uma falha específica
     */
    public function show(string $id): JsonResponse
    {
        $falha = Falha::with('monitoramento')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $falha,
        ]);
    }

    /**
     * Marcar falha como resolvida
     */
    public function marcarComoResolvida(string $id): JsonResponse
    {
        $falha = Falha::findOrFail($id);
        $falha->marcarComoResolvida();

        return response()->json([
            'success' => true,
            'message' => 'Falha marcada como resolvida',
            'data' => $falha->fresh(),
        ]);
    }

    /**
     * Estatísticas de falhas
     */
    public function estatisticas(): JsonResponse
    {
        $total = Falha::count();
        $resolvidas = Falha::where('resolvida', true)->count();
        $pendentes = $total - $resolvidas;

        $porTipo = Falha::selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->get()
            ->pluck('total', 'tipo');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'resolvidas' => $resolvidas,
                'pendentes' => $pendentes,
                'por_tipo' => $porTipo,
            ],
        ]);
    }

    /**
     * Deletar falha
     */
    public function destroy(string $id): JsonResponse
    {
        $falha = Falha::findOrFail($id);
        $falha->delete();

        return response()->json([
            'success' => true,
            'message' => 'Falha deletada com sucesso',
        ]);
    }
}
