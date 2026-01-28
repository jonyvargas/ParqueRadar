<?php

namespace App\Jobs;

use App\Models\WaitMagicSession;
use App\Services\WaitMagic\WaitMagicEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class WaitMagicRunSessionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $sessionId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $sessionId)
    {
        $this->sessionId = $sessionId;
    }

    /**
     * Execute the job.
     */
    public function handle(WaitMagicEngine $engine): void
    {
        $session = WaitMagicSession::find($this->sessionId);

        if (!$session) {
            Log::channel('waitmagic')->warning("Sessão {$this->sessionId} não encontrada no job");
            return;
        }

        try {
            $engine->runSession($session);
        } catch (\Exception $e) {
            Log::channel('waitmagic')->error("Erro ao executar sessão {$this->sessionId} no job", [
                'session_id' => $this->sessionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Atualizar sessão com erro
            $session->update([
                'status' => 'ERROR',
                'last_error' => $e->getMessage(),
            ]);
        }
    }
}
