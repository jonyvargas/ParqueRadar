<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PerfilController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Perfil::query();

        // Busca
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nome', 'like', "%{$search}%")
                  ->orWhere('descricao', 'like', "%{$search}%");
            });
        }

        // Filtro por ativo
        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo);
        }

        $perPage = $request->get('per_page', 15);
        $perfis = $query->orderBy('nome')->paginate($perPage);

        return response()->json($perfis);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'paginas_permitidas' => 'required|array',
            'paginas_permitidas.*' => 'string',
            'ativo' => 'sometimes|boolean',
        ]);

        $perfil = Perfil::create([
            'nome' => $validated['nome'],
            'descricao' => $validated['descricao'] ?? null,
            'paginas_permitidas' => $validated['paginas_permitidas'],
            'ativo' => $validated['ativo'] ?? true,
        ]);

        return response()->json([
            'message' => 'Perfil criado com sucesso',
            'perfil' => $perfil,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $perfil = Perfil::findOrFail($id);
        return response()->json($perfil);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $perfil = Perfil::findOrFail($id);

        $validated = $request->validate([
            'nome' => 'sometimes|required|string|max:255',
            'descricao' => 'nullable|string',
            'paginas_permitidas' => 'sometimes|required|array',
            'paginas_permitidas.*' => 'string',
            'ativo' => 'sometimes|boolean',
        ]);

        if (isset($validated['nome'])) {
            $perfil->nome = $validated['nome'];
        }
        if (isset($validated['descricao'])) {
            $perfil->descricao = $validated['descricao'];
        }
        if (isset($validated['paginas_permitidas'])) {
            $perfil->paginas_permitidas = $validated['paginas_permitidas'];
        }
        if (isset($validated['ativo'])) {
            $perfil->ativo = (bool) $validated['ativo'];
        }

        $perfil->save();

        return response()->json([
            'message' => 'Perfil atualizado com sucesso',
            'perfil' => $perfil,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $perfil = Perfil::findOrFail($id);
        
        // Verificar se há usuários usando este perfil
        if ($perfil->users()->count() > 0) {
            return response()->json([
                'message' => 'Não é possível excluir o perfil. Existem usuários associados a ele.',
            ], 422);
        }

        $perfil->delete();

        return response()->json([
            'message' => 'Perfil deletado com sucesso',
        ]);
    }
}
