<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AlertaController extends Controller
{
    /**
     * Lista todos os alertas do usuário autenticado
     */
    public function index(Request $request)
    {
        $alertas = Alerta::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $alertas,
        ]);
    }

    /**
     * Cria um novo alerta
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'entity_id' => 'required|string',
            'entity_name' => 'nullable|string|max:255',
            'tempo_maximo_minutos' => 'required|integer|min:1|max:300',
            'ativo' => 'boolean',
        ]);

        // Verificar se já existe um alerta para esta entidade e usuário
        $alertaExistente = Alerta::where('user_id', $request->user()->id)
            ->where('entity_id', $validated['entity_id'])
            ->first();

        if ($alertaExistente) {
            // Atualizar alerta existente
            $alertaExistente->update($validated);
            
            return response()->json([
                'success' => true,
                'message' => 'Alerta atualizado com sucesso',
                'data' => $alertaExistente->fresh(),
            ]);
        }

        $alerta = Alerta::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'ativo' => $validated['ativo'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alerta criado com sucesso',
            'data' => $alerta,
        ], 201);
    }

    /**
     * Atualiza um alerta
     */
    public function update(Request $request, string $id)
    {
        $alerta = Alerta::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'entity_name' => 'nullable|string|max:255',
            'tempo_maximo_minutos' => 'sometimes|integer|min:1|max:300',
            'ativo' => 'boolean',
        ]);

        $alerta->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alerta atualizado com sucesso',
            'data' => $alerta->fresh(),
        ]);
    }

    /**
     * Remove um alerta
     */
    public function destroy(Request $request, string $id)
    {
        $alerta = Alerta::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $alerta->delete();

        return response()->json([
            'success' => true,
            'message' => 'Alerta removido com sucesso',
        ]);
    }

    /**
     * Ativa/desativa um alerta
     */
    public function toggle(Request $request, string $id)
    {
        $alerta = Alerta::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $alerta->update([
            'ativo' => !$alerta->ativo,
        ]);

        return response()->json([
            'success' => true,
            'message' => $alerta->ativo ? 'Alerta ativado' : 'Alerta desativado',
            'data' => $alerta->fresh(),
        ]);
    }
}
