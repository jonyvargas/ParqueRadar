<?php

namespace App\Http\Controllers;

use App\Models\Planejamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlanejamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $planejamentos = Planejamento::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($planejamentos);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'periodo' => 'nullable|array',
            'periodo.data_inicio' => 'nullable|date',
            'periodo.data_fim' => 'nullable|date',
            'destinos' => 'nullable|array',
            'parques' => 'required|array',
            'parques.*.id' => 'required|exists:parques,id',
            'parques.*.nome' => 'required|string',
            'diasParques' => 'nullable|array',
            'diasParques.*.parque_id' => 'required|exists:parques,id',
            'diasParques.*.datas' => 'required|array',
            'diasParques.*.datas.*' => 'required|date',
            'datas' => 'nullable|array',
            'datas.*.parque_id' => 'required|exists:parques,id',
            'datas.*.atracao_id' => 'required|string',
            'datas.*.data' => 'required|date',
            'datas.*.periodos' => 'nullable|array',
            'atracoes' => 'nullable|array',
            'atracoes.*.parque_id' => 'required|exists:parques,id',
            'atracoes.*.entity_ids' => 'nullable|array',
            'observacoes' => 'nullable|string',
        ]);

        $planejamento = Planejamento::create([
            'user_id' => Auth::id(),
            'nome' => $validated['nome'],
            'parques' => $validated['parques'],
            'datas' => $validated['datas'] ?? [],
            'atracoes' => $validated['atracoes'] ?? [],
            'observacoes' => $validated['observacoes'] ?? null,
        ]);

        // Incluir diasParques no JSON de parques ou criar campo separado se necessário
        // Por enquanto, vamos incluir no JSON de parques
        if (isset($validated['diasParques'])) {
            $parquesComDias = $validated['parques'];
            foreach ($parquesComDias as &$parque) {
                $diasParque = collect($validated['diasParques'])->firstWhere('parque_id', $parque['id']);
                if ($diasParque) {
                    $parque['dias'] = $diasParque['datas'];
                }
            }
            $planejamento->parques = $parquesComDias;
            $planejamento->save();
        }

        return response()->json([
            'message' => 'Planejamento criado com sucesso',
            'planejamento' => $planejamento,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $planejamento = Planejamento::where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json($planejamento);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $planejamento = Planejamento::where('user_id', Auth::id())
            ->findOrFail($id);

        $validated = $request->validate([
            'nome' => 'sometimes|string|max:255',
            'parques' => 'sometimes|array',
            'parques.*.id' => 'required_with:parques|exists:parques,id',
            'parques.*.nome' => 'required_with:parques|string',
            'diasParques' => 'nullable|array',
            'diasParques.*.parque_id' => 'required|exists:parques,id',
            'diasParques.*.datas' => 'required|array',
            'diasParques.*.datas.*' => 'required|date',
            'datas' => 'sometimes|array',
            'datas.*.parque_id' => 'required_with:datas|exists:parques,id',
            'datas.*.atracao_id' => 'required_with:datas|string',
            'datas.*.data' => 'required_with:datas|date',
            'datas.*.periodos' => 'nullable|array',
            'atracoes' => 'nullable|array',
            'atracoes.*.parque_id' => 'required|exists:parques,id',
            'atracoes.*.entity_ids' => 'nullable|array',
            'observacoes' => 'nullable|string',
        ]);

        $planejamento->update($validated);

        return response()->json([
            'message' => 'Planejamento atualizado com sucesso',
            'planejamento' => $planejamento->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $planejamento = Planejamento::where('user_id', Auth::id())
            ->findOrFail($id);

        $planejamento->delete();

        return response()->json([
            'message' => 'Planejamento removido com sucesso',
        ]);
    }
}
