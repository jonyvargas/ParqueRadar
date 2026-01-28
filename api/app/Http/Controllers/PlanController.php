<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    /**
     * Listar planos públicos (ativos)
     */
    public function index(): JsonResponse
    {
        $plans = Plan::where('ativo', true)
            ->orderBy('ordem')
            ->orderBy('preco_centavos')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $plans->map(function ($plan) {
                return [
                    'id' => $plan->id,
                    'nome' => $plan->nome,
                    'slug' => $plan->slug,
                    'titulo_exibicao' => $plan->titulo_exibicao,
                    'descricao' => $plan->descricao,
                    'preco_centavos' => $plan->preco_centavos,
                    'moeda' => $plan->moeda,
                    'tipo_cobranca' => $plan->tipo_cobranca,
                    'duracao_em_dias' => $plan->duracao_em_dias,
                    'ordem' => $plan->ordem,
                    'ativo' => $plan->ativo,
                    'destaque' => $plan->destaque,
                    'recursos' => $plan->recursos,
                    'limites' => $plan->limites,
                ];
            }),
        ]);
    }

    /**
     * Exibir plano específico
     */
    public function show(string $id): JsonResponse
    {
        $plan = Plan::where('ativo', true)->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $plan->id,
                'nome' => $plan->nome,
                'slug' => $plan->slug,
                'titulo_exibicao' => $plan->titulo_exibicao,
                'descricao' => $plan->descricao,
                'preco_centavos' => $plan->preco_centavos,
                'moeda' => $plan->moeda,
                'tipo_cobranca' => $plan->tipo_cobranca,
                'duracao_em_dias' => $plan->duracao_em_dias,
                'ordem' => $plan->ordem,
                'ativo' => $plan->ativo,
                'destaque' => $plan->destaque,
                'recursos' => $plan->recursos,
                'limites' => $plan->limites,
            ],
        ]);
    }
}
