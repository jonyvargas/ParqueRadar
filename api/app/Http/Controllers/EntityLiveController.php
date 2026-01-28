<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EntityLiveController extends Controller
{
    /**
     * Retorna dados ao vivo (live) de uma entidade específica da ThemeParks API.
     * Este método faz proxy para GET https://api.themeparks.wiki/v1/entity/{entityID}/live
     * descrito na documentação v1.yaml (operationId: getEntityLiveData).
     */
    public function show(string $entityId)
    {
        try {
            $response = Http::withoutVerifying()
                ->get("https://api.themeparks.wiki/v1/entity/{$entityId}/live");

            if (! $response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar dados ao vivo da API ThemeParks',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar dados ao vivo: ' . $e->getMessage(),
            ], 500);
        }
    }
}
