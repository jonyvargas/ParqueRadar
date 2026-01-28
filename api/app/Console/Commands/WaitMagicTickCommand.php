<?php

namespace App\Console\Commands;

use App\Jobs\WaitMagicRunSessionJob;
use App\Models\WaitMagicSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class WaitMagicTickCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'waitmagic:tick';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Executa o tick do WaitMagic Engine para processar sessões ativas';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Iniciando WaitMagic Tick...');

        // Buscar sessões RUNNING
        $sessions = WaitMagicSession::where('status', 'RUNNING')
            ->get();

        $this->info("Encontradas {$sessions->count()} sessões RUNNING");

        $processed = 0;
        $skipped = 0;

        foreach ($sessions as $session) {
            // Verificar se pode rodar (intervalo)
            if (!$session->canRun()) {
                $skipped++;
                $this->line("Sessão {$session->id} ainda não pode rodar (intervalo: {$session->run_interval_seconds}s)");
                continue;
            }

            // Enviar job para processar
            WaitMagicRunSessionJob::dispatch($session->id);
            $processed++;

            $this->info("Job enviado para sessão {$session->id}");
            Log::channel('waitmagic')->info("Job enviado para sessão {$session->id}", [
                'session_id' => $session->id,
                'user_id' => $session->user_id,
            ]);
        }

        $this->info("Processadas: {$processed}, Ignoradas: {$skipped}");

        return Command::SUCCESS;
    }
}
