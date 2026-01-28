<?php

namespace App\Http\Controllers;

use App\Models\Monitoramento;
use App\Models\MonitoramentoRegistro;
use App\Services\MonitoramentoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MonitoramentoController extends Controller
{
    /**
     * Lista de monitoramentos com filtros e paginação.
     */
    public function index(Request $request)
    {
        $query = Monitoramento::with('parque');

        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nome', 'ILIKE', "%{$search}%")
                  ->orWhere('descricao', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->has('ativo')) {
            $query->where('ativo', $request->boolean('ativo'));
        }

        $perPage = $request->get('per_page', 15);

        $monitoramentos = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($monitoramentos);
    }

    /**
     * Cria um novo monitoramento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'parque_id' => 'required|exists:parques,id',
            'nome' => 'required|string|max:255',
            'descricao' => 'nullable|string',
            'entidades' => 'required|array|min:1',
            'entidades.*.id' => 'required|string',
            'entidades.*.name' => 'nullable|string',
            'entidades.*.entityType' => 'nullable|string',
            'entidades.*.ativo' => 'nullable|boolean',
            'intervalo_segundos' => 'required|integer|min:10',
            'inicio_em' => 'required|date',
            'fim_em' => 'nullable|date|after_or_equal:inicio_em',
            'ativo' => 'boolean',
        ]);

        $monitoramento = Monitoramento::create([
            'parque_id' => $validated['parque_id'],
            'nome' => $validated['nome'],
            'descricao' => $validated['descricao'] ?? null,
            'entidades' => $validated['entidades'],
            'intervalo_segundos' => $validated['intervalo_segundos'],
            'inicio_em' => $validated['inicio_em'],
            'fim_em' => $validated['fim_em'] ?? null,
            'ativo' => $validated['ativo'] ?? true,
        ]);

        return response()->json([
            'message' => 'Monitoramento criado com sucesso',
            'monitoramento' => $monitoramento,
        ], 201);
    }

    /**
     * Exibe um monitoramento.
     */
    public function show(string $id)
    {
        $monitoramento = Monitoramento::with('parque')->findOrFail($id);

        return response()->json($monitoramento);
    }

    /**
     */
    public function update(Request $request, string $id)
    {
        $monitoramento = Monitoramento::findOrFail($id);

        $validated = $request->validate([
            'parque_id' => 'sometimes|required|exists:parques,id',
            'nome' => 'sometimes|required|string|max:255',
            'descricao' => 'nullable|string',
            'entidades' => 'nullable|array|min:1',
            'entidades.*.id' => 'required_with:entidades|string',
            'entidades.*.name' => 'nullable|string',
            'entidades.*.entityType' => 'nullable|string',
            'entidades.*.ativo' => 'nullable|boolean',
            'intervalo_segundos' => 'nullable|integer|min:10',
            'inicio_em' => 'nullable|date',
            'fim_em' => 'nullable|date|after_or_equal:inicio_em',
            'ativo' => 'boolean',
        ]);

        $monitoramento->update($validated);

        return response()->json([
            'message' => 'Monitoramento atualizado com sucesso',
            'monitoramento' => $monitoramento->fresh(),
        ]);
    }

    /**
     */
    public function destroy(string $id)
    {
        $monitoramento = Monitoramento::findOrFail($id);
        $monitoramento->delete();

        return response()->json([
            'message' => 'Monitoramento removido com sucesso',
        ]);
    }

    /**
     * Executa todos os monitoramentos ativos manualmente.
     */
    public function runAll()
    {
        try {
            $service = new MonitoramentoService();
            $monitoramentos = Monitoramento::where('ativo', true)->get();
            
            if ($monitoramentos->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum monitoramento ativo encontrado',
                ], 404);
            }
            
            $resultados = [];
            $sucessos = 0;
            $falhas = 0;
            $totalEntidades = 0;
            
            foreach ($monitoramentos as $monitoramento) {
                try {
                    $resultado = $service->executarColeta($monitoramento);
                    $entidadesSucesso = count(array_filter($resultado, fn($r) => $r['success'] ?? false));
                    $entidadesFalha = count($resultado) - $entidadesSucesso;
                    
                    $resultados[] = [
                        'monitoramento_id' => $monitoramento->id,
                        'monitoramento_nome' => $monitoramento->nome,
                        'resultado' => $resultado,
                        'sucessos' => $entidadesSucesso,
                        'falhas' => $entidadesFalha,
                    ];
                    
                    $sucessos += $entidadesSucesso;
                    $falhas += $entidadesFalha;
                    $totalEntidades += count($resultado);
                } catch (\Exception $e) {
                    $falhas++;
                    $resultados[] = [
                        'monitoramento_id' => $monitoramento->id,
                        'monitoramento_nome' => $monitoramento->nome,
                        'erro' => $e->getMessage(),
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => "Executados {$sucessos} monitoramentos com sucesso, {$falhas} falhas",
                'total_monitoramentos' => $monitoramentos->count(),
                'total_entidades' => $totalEntidades,
                'sucessos' => $sucessos,
                'falhas' => $falhas,
                'resultados' => $resultados,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao executar monitoramentos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Executa manualmente uma coleta imediata para um monitoramento.
     */
    public function run(string $id)
    {
        $monitoramento = Monitoramento::findOrFail($id);

        if (! $monitoramento->ativo) {
            return response()->json([
                'message' => 'Monitoramento está desativado',
            ], 400);
        }

        $now = now();
        if ($monitoramento->inicio_em && $now->lt($monitoramento->inicio_em)) {
            return response()->json([
                'message' => 'Monitoramento ainda não está dentro da janela de execução',
            ], 400);
        }

        if ($monitoramento->fim_em && $now->gt($monitoramento->fim_em)) {
            return response()->json([
                'message' => 'Monitoramento já expirou',
            ], 400);
        }

        $service = new MonitoramentoService();
        $resultados = $service->executarColeta($monitoramento);

        return response()->json([
            'message' => 'Coleta executada',
            'resultados' => $resultados,
        ]);
    }

    /**
     * Lista os registros de um monitoramento.
     */
    public function registros(Request $request, string $id)
    {
        $monitoramento = Monitoramento::findOrFail($id);

        $query = MonitoramentoRegistro::where('monitoramento_id', $monitoramento->id);

        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('entity_name', 'ILIKE', "%{$search}%")
                  ->orWhere('entity_id', 'ILIKE', "%{$search}%")
                  ->orWhere('status', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->has('entity_id') && ! empty($request->entity_id)) {
            $query->where('entity_id', $request->entity_id);
        }

        if ($request->has('status') && ! empty($request->status)) {
            $query->where('status', $request->status);
        }

        $perPage = $request->get('per_page', 15);

        $registros = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json($registros);
    }

    /**
     * Retorna a contagem total de registros de um monitoramento.
     */
    public function countRegistros(string $id)
    {
        $monitoramento = Monitoramento::findOrFail($id);

        $total = MonitoramentoRegistro::where('monitoramento_id', $monitoramento->id)->count();

        return response()->json([
            'total' => $total,
        ]);
    }
}
