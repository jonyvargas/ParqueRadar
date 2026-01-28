<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanAdminController extends Controller
{
    /**
     * Listar todos os planos (admin)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query();

        if ($request->has('ativo')) {
            $query->where('ativo', $request->boolean('ativo'));
        }

        $plans = $query->orderBy('ordem')->orderBy('nome')->get();

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    /**
     * Criar novo plano
     */
    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = Plan::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Plano criado com sucesso',
            'data' => $plan,
        ], 201);
    }

    /**
     * Exibir plano específico
     */
    public function show(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $plan,
        ]);
    }

    /**
     * Atualizar plano
     */
    public function update(UpdatePlanRequest $request, string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        $plan->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Plano atualizado com sucesso',
            'data' => $plan->fresh(),
        ]);
    }

    /**
     * Deletar plano
     */
    public function destroy(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);

        // Verificar se há orders ou subscriptions usando este plano
        if ($plan->orders()->count() > 0 || $plan->subscriptions()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Não é possível deletar plano com pedidos ou assinaturas associadas',
            ], 400);
        }

        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Plano deletado com sucesso',
        ]);
    }
}
