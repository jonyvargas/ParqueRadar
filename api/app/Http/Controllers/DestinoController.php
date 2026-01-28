<?php

namespace App\Http\Controllers;

use App\Models\Destino;
use App\Models\Parque;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DestinoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Destino::query();

        // Busca avançada
        if ($request->has('filters') && is_array($request->filters)) {
            foreach ($request->filters as $filter) {
                if (!isset($filter['field']) || !isset($filter['value']) || empty($filter['value'])) {
                    continue;
                }

                $field = $filter['field'];
                $value = $filter['value'];
                $operation = $filter['operation'] ?? 'containing';

                $allowedFields = ['destination_name', 'destination_slug', 'destination_id'];
                if (!in_array($field, $allowedFields)) {
                    continue;
                }

                switch ($operation) {
                    case 'starts_with':
                        $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["{$value}%"]);
                        break;
                    case 'containing':
                    default:
                        $query->whereRaw('LOWER(' . $field . ') LIKE LOWER(?)', ["%{$value}%"]);
                        break;
                }
            }
        } elseif ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('destination_name', 'ILIKE', "%{$search}%")
                  ->orWhere('destination_slug', 'ILIKE', "%{$search}%");
            });
        }

        // Filtro por situação
        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo === 'true' || $request->ativo === true);
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $destinos = $query->orderBy('destination_name')->paginate($perPage);

        return response()->json($destinos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Converter ativo para booleano se for string
        if ($request->has('ativo')) {
            $ativoValue = $request->ativo;
            // Se for string "1", "0", "true", "false", converter para booleano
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
            'destination_name' => 'required|string|max:255',
            'destination_slug' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:100',
            'parks' => 'nullable|array',
            'photo' => 'nullable|image|max:2048',
            'ativo' => 'boolean',
        ]);

        // Upload da foto
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $photoName = time() . '_' . Str::slug($validated['destination_name']) . '.' . $photo->getClientOriginalExtension();
            $photoPath = $photo->storeAs('destinos', $photoName, 'public');
            $validated['photo'] = $photoPath;
        }

        $destino = Destino::create($validated);

        return response()->json([
            'message' => 'Destino criado com sucesso',
            'destino' => $destino,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $destino = Destino::findOrFail($id);
        return response()->json($destino);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $destino = Destino::findOrFail($id);

        // Converter ativo para booleano se for string
        if ($request->has('ativo')) {
            $ativoValue = $request->ativo;
            // Se for string "1", "0", "true", "false", converter para booleano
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
            'destination_name' => 'sometimes|required|string|max:255',
            'destination_slug' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:100',
            'parks' => 'nullable|array',
            'photo' => 'nullable|image|max:2048',
            'ativo' => 'boolean',
        ]);

        // Upload da foto se fornecida
        if ($request->hasFile('photo')) {
            // Deletar foto antiga se existir
            if ($destino->photo) {
                Storage::disk('public')->delete($destino->photo);
            }
            
            $photo = $request->file('photo');
            $photoName = time() . '_' . Str::slug($validated['destination_name'] ?? $destino->destination_name) . '.' . $photo->getClientOriginalExtension();
            $photoPath = $photo->storeAs('destinos', $photoName, 'public');
            $validated['photo'] = $photoPath;
        }

        $destino->update($validated);

        return response()->json([
            'message' => 'Destino atualizado com sucesso',
            'destino' => $destino->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $destino = Destino::findOrFail($id);
        
        // Deletar foto se existir
        if ($destino->photo) {
            Storage::disk('public')->delete($destino->photo);
        }
        
        $destino->delete();

        return response()->json([
            'message' => 'Destino deletado com sucesso',
        ]);
    }

    /**
     * Atualizar dados do destino a partir da API externa
     */
    public function refreshFromApi(string $id)
    {
        $destino = Destino::findOrFail($id);

        if (!$destino->destination_id) {
            return response()->json([
                'message' => 'Este destino não possui destination_id para atualizar da API',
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

            if (!$apiDestino) {
                return response()->json([
                    'message' => 'Destino não encontrado na API',
                ], 404);
            }

            // Atualizar dados
            $destino->update([
                'destination_name' => $apiDestino['name'] ?? $destino->destination_name,
                'destination_slug' => $apiDestino['slug'] ?? $destino->destination_slug,
                'timezone' => $apiDestino['timezone'] ?? $destino->timezone,
                'parks' => $apiDestino['parks'] ?? $destino->parks,
            ]);

            return response()->json([
                'message' => 'Destino atualizado com sucesso da API',
                'destino' => $destino->fresh(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao atualizar da API: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sincronizar todos os destinos da API
     */
    public function syncFromApi()
    {
        try {
            // Desabilitar verificação SSL para contornar problema com certificado no Windows/Laragon
            $response = Http::withoutVerifying()->get('https://api.themeparks.wiki/v1/destinations');
            
            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Erro ao buscar dados da API',
                ], 500);
            }

            $data = $response->json();
            $created = 0;
            $updated = 0;
            $skipped = 0;
            $processed = [];

            // A API retorna os dados dentro de uma chave 'destinations'
            $destinations = $data['destinations'] ?? [];
            
            if (!is_array($destinations) || empty($destinations)) {
                return response()->json([
                    'message' => 'Nenhum destino encontrado na API ou formato inválido',
                    'created' => 0,
                    'updated' => 0,
                    'skipped' => 0,
                    'total' => 0,
                    'processed' => [],
                ], 200);
            }

            foreach ($destinations as $apiDest) {
                // Verificar se tem ID válido
                $destinationId = $apiDest['id'] ?? null;
                
                if (!$destinationId) {
                    $skipped++;
                    $processed[] = [
                        'destination_id' => null,
                        'name' => $apiDest['name'] ?? 'Sem nome',
                        'action' => 'skipped',
                        'reason' => 'ID inválido',
                    ];
                    continue;
                }

                try {
                    // Verificar se já existe
                    $existingDestino = Destino::where('destination_id', $destinationId)->first();
                    $oldName = $existingDestino ? $existingDestino->destination_name : null;
                    $wasExisting = (bool) $existingDestino;
                    
                    if ($existingDestino) {
                        // Atualizar destino existente
                        $existingDestino->update([
                            'destination_name' => $apiDest['name'] ?? $existingDestino->destination_name,
                            'destination_slug' => $apiDest['slug'] ?? $existingDestino->destination_slug,
                            'timezone' => $apiDest['timezone'] ?? $existingDestino->timezone,
                            'parks' => $apiDest['parks'] ?? $existingDestino->parks,
                            // Não altera 'ativo' e 'photo' para preservar dados manuais
                        ]);
                        $destino = $existingDestino->fresh();
                        $updated++;
                        $action = 'updated';
                    } else {
                        // Criar novo destino usando updateOrCreate (método atômico)
                        $destino = Destino::updateOrCreate(
                            ['destination_id' => $destinationId],
                            [
                                'destination_name' => $apiDest['name'] ?? 'Sem nome',
                                'destination_slug' => $apiDest['slug'] ?? null,
                                'timezone' => $apiDest['timezone'] ?? null,
                                'parks' => $apiDest['parks'] ?? null,
                                'ativo' => true, // Novos destinos começam como ativos
                            ]
                        );
                        $created++;
                        $action = 'created';
                    }
                } catch (\Illuminate\Database\QueryException $e) {
                    // Se houver erro de duplicata, tentar buscar o registro existente
                    if ($e->getCode() == '23505' || str_contains($e->getMessage(), 'duplicate key')) {
                        $destino = Destino::where('destination_id', $destinationId)->first();
                        if ($destino) {
                            $oldName = $destino->destination_name;
                            $destino->update([
                                'destination_name' => $apiDest['name'] ?? $destino->destination_name,
                                'destination_slug' => $apiDest['slug'] ?? $destino->destination_slug,
                                'timezone' => $apiDest['timezone'] ?? $destino->timezone,
                                'parks' => $apiDest['parks'] ?? $destino->parks,
                            ]);
                            $updated++;
                            $action = 'updated';
                        } else {
                            $skipped++;
                            $processed[] = [
                                'destination_id' => $destinationId,
                                'name' => $apiDest['name'] ?? 'Sem nome',
                                'action' => 'skipped',
                                'reason' => 'Erro ao processar',
                            ];
                            continue;
                        }
                    } else {
                        throw $e;
                    }
                }
                
                // Atualizar/criar parques do destino se existirem
                if (isset($apiDest['parks']) && is_array($apiDest['parks'])) {
                    foreach ($apiDest['parks'] as $apiPark) {
                        $parkId = $apiPark['id'] ?? null;
                        if ($parkId) {
                            Parque::updateOrCreate(
                                ['park_id' => $parkId],
                                [
                                    'park_name' => $apiPark['name'] ?? 'Sem nome',
                                    'park_slug' => $apiPark['slug'] ?? null,
                                    'timezone' => $apiPark['timezone'] ?? null,
                                    'destino_id' => $destino->id,
                                    'ativo' => true,
                                ]
                            );
                        }
                    }
                }
                
                $processed[] = [
                    'destination_id' => $destinationId,
                    'name' => $apiDest['name'] ?? 'Sem nome',
                    'old_name' => $oldName,
                    'action' => $action,
                    'slug' => $apiDest['slug'] ?? null,
                    'timezone' => $apiDest['timezone'] ?? null,
                ];
            }

            return response()->json([
                'message' => 'Sincronização concluída',
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'total' => count($destinations),
                'processed' => $processed,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro ao sincronizar da API: ' . $e->getMessage(),
            ], 500);
        }
    }
}
