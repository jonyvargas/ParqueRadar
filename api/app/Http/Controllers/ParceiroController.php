<?php

namespace App\Http\Controllers;

use App\Models\Parceiro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ParceiroController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Parceiro::query();

        // Busca por nome ou descrição
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nome', 'ILIKE', "%{$search}%")
                  ->orWhere('descricao', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%");
            });
        }

        // Filtro por situação
        if ($request->has('ativo')) {
            $query->where('ativo', $request->ativo === 'true' || $request->ativo === true);
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $parceiros = $query->orderBy('nome')->paginate($perPage);

        return response()->json($parceiros);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Verificar se é um cadastro de solicitação de parceiro (formulário público)
        if ($request->has('nome_completo')) {
            return $this->storeSolicitacao($request);
        }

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
            'nome' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
            'site' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'telefone' => 'nullable|string|max:20',
            'ativo' => 'boolean',
        ]);

        // Upload do logo
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $logoName = time() . '_' . Str::slug($validated['nome']) . '.' . $logo->getClientOriginalExtension();
            $logoPath = $logo->storeAs('parceiros', $logoName, 'public');
            $validated['logo'] = $logoPath;
        }

        $parceiro = Parceiro::create($validated);

        return response()->json([
            'message' => 'Parceiro criado com sucesso',
            'parceiro' => $parceiro,
        ], 201);
    }

    /**
     * Armazena uma solicitação de cadastro de parceiro (formulário público)
     */
    private function storeSolicitacao(Request $request)
    {
        $validated = $request->validate([
            'nome_completo' => 'required|string|max:255',
            'sexo' => 'required|string|in:M,F,Outro',
            'email' => 'required|email|max:255',
            'telefone' => 'required|string|max:20',
            'cpf' => 'required|string|max:20',
            'cnpj' => 'nullable|string|max:20',
            'endereco' => 'required|string',
            'tipos_servicos' => 'required|array|min:1',
            'tipos_servicos.*' => 'required',
            'detalhamento' => 'nullable|string',
        ]);

        // Criar parceiro com os dados da solicitação
        // Usar nome_completo como nome e detalhamento como descricao
        $parceiro = Parceiro::create([
            'nome' => $validated['nome_completo'],
            'descricao' => $validated['detalhamento'] ?? null,
            'email' => $validated['email'],
            'telefone' => $validated['telefone'],
            'ativo' => false, // Inativo até ser aprovado
        ]);

        // Armazenar dados adicionais em um campo JSON ou criar uma tabela separada
        // Por enquanto, vamos armazenar no campo descricao formatado
        $detalhes = [
            'sexo' => $validated['sexo'],
            'cpf' => $validated['cpf'],
            'cnpj' => $validated['cnpj'] ?? null,
            'endereco' => $validated['endereco'],
            'tipos_servicos' => $validated['tipos_servicos'],
        ];

        $parceiro->update([
            'descricao' => ($validated['detalhamento'] ?? '') . "\n\n" . json_encode($detalhes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ]);

        return response()->json([
            'message' => 'Cadastro enviado com sucesso! Entraremos em contato em breve.',
            'parceiro' => $parceiro,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $parceiro = Parceiro::findOrFail($id);
        return response()->json($parceiro);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $parceiro = Parceiro::findOrFail($id);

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
            'nome' => 'sometimes|required|string|max:255',
            'descricao' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
            'site' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'telefone' => 'nullable|string|max:20',
            'ativo' => 'boolean',
        ]);

        // Upload do logo se fornecido
        if ($request->hasFile('logo')) {
            // Deletar logo antigo se existir
            if ($parceiro->logo) {
                Storage::disk('public')->delete($parceiro->logo);
            }
            
            $logo = $request->file('logo');
            $logoName = time() . '_' . Str::slug($validated['nome'] ?? $parceiro->nome) . '.' . $logo->getClientOriginalExtension();
            $logoPath = $logo->storeAs('parceiros', $logoName, 'public');
            $validated['logo'] = $logoPath;
        }

        $parceiro->update($validated);

        return response()->json([
            'message' => 'Parceiro atualizado com sucesso',
            'parceiro' => $parceiro->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $parceiro = Parceiro::findOrFail($id);

        // Deletar logo se existir
        if ($parceiro->logo) {
            Storage::disk('public')->delete($parceiro->logo);
        }

        $parceiro->delete();

        return response()->json([
            'message' => 'Parceiro removido com sucesso',
        ]);
    }
}