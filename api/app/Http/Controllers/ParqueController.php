<?php

namespace App\Http\Controllers;

use App\Models\Parque;
use App\Models\Destino;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ParqueController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Parque::with('destino');

        // Filtro por destino
        if ($request->has('destino_id')) {
            $query->where('destino_id', $request->destino_id);
        }

        // Busca por nome
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('park_name', 'ILIKE', "%{$search}%")
                  ->orWhere('park_slug', 'ILIKE', "%{$search}%");
            });
        }

        // Filtro por situação
        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo === 'true' || $request->ativo === true);
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $parques = $query->orderBy('park_name')->paginate($perPage);

        return response()->json($parques);
    }

    /**
     * Listar parques de um destino específico
     */
    public function byDestino($destinoId)
    {
        $destino = Destino::findOrFail($destinoId);
        $parques = Parque::where('destino_id', $destinoId)
            ->orderBy('park_name')
            ->get();

        return response()->json([
            'destino' => $destino,
            'parques' => $parques,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Converter ativo para booleano se for string
        if ($request->has('ativo')) {
            $ativoValue = $request->ativo;
            if (is_string($ativoValue)) {
                $ativoValue = in_array(strtolower($ativoValue), ['1', 'true', 'on', 'yes'], true);
            } elseif (is_numeric($ativoValue)) {
                $ativoValue = (bool) $ativoValue;
            }
            $request->merge([
                'ativo' => (bool) $ativoValue,
            ]);
        }

        $validated = $request->validate([
            'park_id' => 'nullable|string|max:255|unique:parques,park_id',
            'park_name' => 'required|string|max:255',
            'park_slug' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:100',
            'destino_id' => 'required|exists:destinos,id',
            'photo' => 'nullable|string|max:255',
            'ativo' => 'boolean',
        ]);

        $parque = Parque::create($validated);

        return response()->json([
            'message' => 'Parque criado com sucesso',
            'parque' => $parque->load('destino'),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $parque = Parque::with('destino')->findOrFail($id);
        return response()->json($parque);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $parque = Parque::findOrFail($id);

        // Converter ativo para booleano se for string
        if ($request->has('ativo')) {
            $ativoValue = $request->ativo;
            if (is_string($ativoValue)) {
                $ativoValue = in_array(strtolower($ativoValue), ['1', 'true', 'on', 'yes'], true);
            } elseif (is_numeric($ativoValue)) {
                $ativoValue = (bool) $ativoValue;
            }
            $request->merge([
                'ativo' => (bool) $ativoValue,
            ]);
        }

        $validated = $request->validate([
            'park_name' => 'sometimes|required|string|max:255',
            'park_slug' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:100',
            'destino_id' => 'sometimes|exists:destinos,id',
            'photo' => 'nullable|string|max:255',
            'ativo' => 'boolean',
        ]);

        $parque->update($validated);

        return response()->json([
            'message' => 'Parque atualizado com sucesso',
            'parque' => $parque->fresh()->load('destino'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $parque = Parque::findOrFail($id);
        $parque->delete();

        return response()->json([
            'message' => 'Parque deletado com sucesso',
        ]);
    }

    /**
     * Sincronizar parques de um destino a partir da API
     */
    public function syncFromDestino($destinoId)
    {
        $destino = Destino::findOrFail($destinoId);

        if (!$destino->destination_id) {
            return response()->json([
                'message' => 'Este destino não possui destination_id para sincronizar parques da API',
            ], 400);
        }

        try {
            // Buscar dados da API
            $response = Http::withoutVerifying()->get('https://api.themeparks.wiki/v1/destinations');
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar dados da API',
                ], 500);
            }

            $destinations = $response->json();
            
            // Encontrar o destino específico
            $apiDestino = null;
            if (isset($destinations['destinations'])) {
                foreach ($destinations['destinations'] as $dest) {
                    if (isset($dest['id']) && $dest['id'] === $destino->destination_id) {
                        $apiDestino = $dest;
                        break;
                    }
                }
            }

            if (!$apiDestino || !isset($apiDestino['parks']) || !is_array($apiDestino['parks'])) {
                return response()->json([
                    'message' => 'Destino não encontrado na API ou não possui parques',
                ], 404);
            }

            $created = 0;
            $updated = 0;
            $processed = [];

            // Processar cada parque
            foreach ($apiDestino['parks'] as $apiPark) {
                $parkId = $apiPark['id'] ?? null;
                
                if (!$parkId) {
                    continue;
                }

                $parque = Parque::where('park_id', $parkId)->first();

                if ($parque) {
                    // Atualizar parque existente
                    $parque->update([
                        'park_name' => $apiPark['name'] ?? $parque->park_name,
                        'park_slug' => $apiPark['slug'] ?? $parque->park_slug,
                        'timezone' => $apiPark['timezone'] ?? $parque->timezone,
                        'destino_id' => $destino->id, // Garantir que está vinculado ao destino correto
                    ]);
                    $updated++;
                    $processed[] = [
                        'park_id' => $parkId,
                        'name' => $apiPark['name'] ?? 'Sem nome',
                        'action' => 'updated',
                    ];
                } else {
                    // Criar novo parque
                    Parque::create([
                        'park_id' => $parkId,
                        'park_name' => $apiPark['name'] ?? 'Sem nome',
                        'park_slug' => $apiPark['slug'] ?? null,
                        'timezone' => $apiPark['timezone'] ?? null,
                        'destino_id' => $destino->id,
                        'ativo' => true,
                    ]);
                    $created++;
                    $processed[] = [
                        'park_id' => $parkId,
                        'name' => $apiPark['name'] ?? 'Sem nome',
                        'action' => 'created',
                    ];
                }
            }

            return response()->json([
                'message' => 'Parques sincronizados com sucesso',
                'created' => $created,
                'updated' => $updated,
                'total' => count($apiDestino['parks']),
                'processed' => $processed,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao sincronizar parques: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar informações do parque da API (entity/{id})
     */
    public function getInfo(string $id)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar informações da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar informações da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar informações: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar detalhes do parque da API (entity/{id}/children)
     */
    public function getDetails(string $id)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar detalhes da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}/children");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar detalhes da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar detalhes: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar tempos ao vivo do parque da API (entity/{id}/live)
     */
    public function getLive(string $id)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar tempos da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}/live");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar tempos da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar tempos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar agendamentos do parque da API (entity/{id}/schedule)
     */
    public function getSchedule(string $id)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar agendamentos da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}/schedule");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar agendamentos da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar agendamentos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar agendamentos filtrados do parque da API (entity/{id}/schedule/{year}/{month})
     */
    public function getScheduleFiltered(string $id, string $year, string $month)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar agendamentos da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}/schedule/{$year}/{$month}");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar agendamentos filtrados da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar agendamentos filtrados: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Buscar próximos agendamentos do parque da API (entity/{id}/schedule/upcoming)
     * Retorna apenas os próximos agendamentos futuros
     */
    public function getScheduleUpcoming(string $id)
    {
        $parque = Parque::findOrFail($id);
        
        if (!$parque->park_id) {
            return response()->json([
                'message' => 'Este parque não possui park_id para buscar próximos agendamentos da API',
            ], 400);
        }

        try {
            $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$parque->park_id}/schedule/upcoming");
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar próximos agendamentos da API',
                ], 500);
            }

            return response()->json($response->json());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao buscar próximos agendamentos: ' . $e->getMessage(),
            ], 500);
        }
    }
}
