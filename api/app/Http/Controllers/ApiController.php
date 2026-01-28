<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Api::query();

        // Busca por nome
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nome', 'ILIKE', "%{$search}%")
                  ->orWhere('url_base', 'ILIKE', "%{$search}%")
                  ->orWhere('descricao', 'ILIKE', "%{$search}%");
            });
        }

        // Filtro por situação
        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo === 'true' || $request->ativo === true);
        }

        // Filtro por tipo de autenticação
        if ($request->has('tipo_autenticacao')) {
            $query->where('tipo_autenticacao', $request->tipo_autenticacao);
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $apis = $query->orderBy('nome')->paginate($perPage);

        return response()->json($apis);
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
            $request->merge(['ativo' => (bool) $ativoValue]);
        }

        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'url_base' => 'required|url|max:500',
            'versao' => 'nullable|string|max:50',
            'descricao' => 'nullable|string',
            'tipo_autenticacao' => 'required|in:none,api_key,bearer,basic',
            'api_key' => 'nullable|string|max:500',
            'api_secret' => 'nullable|string|max:500',
            'headers' => 'nullable|array',
            'endpoints' => 'nullable|array',
            'ativo' => 'boolean',
        ]);

        $api = Api::create($validated);

        return response()->json([
            'message' => 'API criada com sucesso',
            'api' => $api,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $api = Api::findOrFail($id);
        return response()->json($api);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $api = Api::findOrFail($id);

        // Converter ativo para booleano se for string
        if ($request->has('ativo')) {
            $ativoValue = $request->ativo;
            if (is_string($ativoValue)) {
                $ativoValue = in_array(strtolower($ativoValue), ['1', 'true', 'on', 'yes'], true);
            } elseif (is_numeric($ativoValue)) {
                $ativoValue = (bool) $ativoValue;
            }
            $request->merge(['ativo' => (bool) $ativoValue]);
        }

        $validated = $request->validate([
            'nome' => 'sometimes|required|string|max:255',
            'url_base' => 'sometimes|required|url|max:500',
            'versao' => 'nullable|string|max:50',
            'descricao' => 'nullable|string',
            'tipo_autenticacao' => 'sometimes|required|in:none,api_key,bearer,basic',
            'api_key' => 'nullable|string|max:500',
            'api_secret' => 'nullable|string|max:500',
            'headers' => 'nullable|array',
            'endpoints' => 'nullable|array',
            'ativo' => 'boolean',
        ]);

        $api->update($validated);

        return response()->json([
            'message' => 'API atualizada com sucesso',
            'api' => $api->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $api = Api::findOrFail($id);
        $api->delete();

        return response()->json([
            'message' => 'API deletada com sucesso',
        ]);
    }
}
