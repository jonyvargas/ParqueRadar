<?php

namespace App\Console\Commands;

use App\Models\Monitoramento;
use App\Services\MonitoramentoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RunMonitoramentosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monitoramentos:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Executa monitoramentos que estão dentro da janela de tempo e precisam ser executados';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Verificando monitoramentos pendentes...');

        $now = now();
        $executados = 0;
        $pulados = 0;
        $erros = 0;

        // Buscar monitoramentos ativos
        $monitoramentos = Monitoramento::where('ativo', true)->get();

        foreach ($monitoramentos as $monitoramento) {
            // Verificar se está dentro da janela de tempo
            if ($monitoramento->inicio_em && $now->lt($monitoramento->inicio_em)) {
                $pulados++;
                continue;
            }

            if ($monitoramento->fim_em && $now->gt($monitoramento->fim_em)) {
                $pulados++;
                continue;
            }

            // Verificar se já passou o intervalo desde a última execução
            if ($monitoramento->ultima_execucao_em) {
                $ultimaExecucao = \Carbon\Carbon::parse($monitoramento->ultima_execucao_em);
                
                // Usar timestamp para garantir comparação correta (evita problemas de timezone)
                $segundosDesdeUltimaExecucao = $now->timestamp - $ultimaExecucao->timestamp;

                if ($segundosDesdeUltimaExecucao < $monitoramento->intervalo_segundos) {
                    $pulados++;
                    continue;
                }
            }

            // Executar coleta
            try {
                $service = new MonitoramentoService();
                $resultados = $service->executarColeta($monitoramento);

                $sucessos = count(array_filter($resultados, fn($r) => $r['success'] ?? false));
                $falhas = count($resultados) - $sucessos;

                $this->info("Monitoramento '{$monitoramento->nome}' executado: {$sucessos} sucessos, {$falhas} falhas");
                $executados++;
            } catch (\Exception $e) {
                $this->error("Erro ao executar monitoramento '{$monitoramento->nome}': " . $e->getMessage());
                Log::error("Erro ao executar monitoramento {$monitoramento->id}: " . $e->getMessage());
                $erros++;
            }
        }

        $this->info("Concluído: {$executados} executados, {$pulados} pulados, {$erros} erros");
    }
}
