<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DestinoPublicController extends Controller
{
    /**
     * Listar destinos públicos da API externa
     */
    public function index(): JsonResponse
    {
        try {
            // Log da requisição recebida
            Log::info('Requisição para buscar destinos públicos recebida', [
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'origin' => request()->header('Origin'),
                'referer' => request()->header('Referer'),
            ]);

            $response = Http::withoutVerifying()
                ->timeout(30)
                ->retry(3, 100)
                ->get('https://api.themeparks.wiki/v1/destinations');

            Log::info('Resposta da API externa recebida', [
                'status' => $response->status(),
                'successful' => $response->successful(),
            ]);

            if (!$response->successful()) {
                Log::error('Erro ao buscar destinos da API externa', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'headers' => $response->headers(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao buscar destinos da API externa. Status: ' . $response->status(),
                    'data' => [],
                    'debug' => [
                        'status' => $response->status(),
                        'error' => $response->body(),
                    ],
                ], 500);
            }

            $data = $response->json();

            // A API retorna os dados dentro de uma chave 'destinations'
            $destinations = $data['destinations'] ?? [];

            if (!is_array($destinations)) {
                Log::warning('Formato de dados inválido da API externa', [
                    'data_keys' => is_array($data) ? array_keys($data) : 'not_array',
                    'destinations_type' => gettype($destinations),
                ]);
                $destinations = [];
            }

            Log::info('Destinos processados com sucesso', [
                'total' => count($destinations),
            ]);

            return response()->json([
                'success' => true,
                'data' => $destinations,
                'total' => count($destinations),
            ])->header('Access-Control-Allow-Origin', request()->header('Origin') ?: '*')
              ->header('Access-Control-Allow-Credentials', 'true');

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Erro de conexão ao buscar destinos da API externa', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro de conexão ao buscar destinos. Verifique sua conexão com a internet.',
                'data' => [],
                'debug' => [
                    'error_type' => 'ConnectionException',
                    'message' => $e->getMessage(),
                ],
            ], 500);

        } catch (\Exception $e) {
            Log::error('Exceção ao buscar destinos da API externa', [
                'message' => $e->getMessage(),
                'class' => get_class($e),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar destinos: ' . $e->getMessage(),
                'data' => [],
                'debug' => [
                    'error_type' => get_class($e),
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
