<?php

namespace App\Console\Commands;

use App\Models\Alerta;
use App\Models\WhatsAppApi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EnviarAlertasCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alertas:enviar';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica e envia alertas de atrações via WhatsApp automaticamente';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Verificando alertas ativos...');

        // Buscar alertas ativos
        $alertas = Alerta::where('ativo', true)
            ->with('user')
            ->get();

        if ($alertas->isEmpty()) {
            $this->info('Nenhum alerta ativo encontrado.');
            return 0;
        }

        $this->info("Encontrados {$alertas->count()} alerta(s) ativo(s).");

        // Buscar API de WhatsApp ativa
        $whatsappApi = WhatsAppApi::where('ativo', true)->first();

        if (!$whatsappApi) {
            $this->error('Nenhuma API de WhatsApp ativa encontrada.');
            Log::warning('Tentativa de enviar alertas sem API de WhatsApp configurada');
            return 1;
        }

        $enviados = 0;
        $erros = 0;
        $pulados = 0;

        foreach ($alertas as $alerta) {
            // Verificar se o usuário tem telefone cadastrado
            if (!$alerta->user || !$alerta->user->telefone) {
                $this->warn("Alerta #{$alerta->id}: Usuário sem telefone cadastrado. Pulando...");
                $pulados++;
                continue;
            }

            // Verificar se já foi enviado recentemente (evitar spam - mínimo 5 minutos entre envios)
            if ($alerta->ultimo_envio_em) {
                $ultimoEnvio = \Carbon\Carbon::parse($alerta->ultimo_envio_em);
                $minutosDesdeUltimoEnvio = now()->diffInMinutes($ultimoEnvio);
                
                if ($minutosDesdeUltimoEnvio < 5) {
                    $this->info("Alerta #{$alerta->id}: Enviado recentemente. Pulando...");
                    $pulados++;
                    continue;
                }
            }

            try {
                // Buscar dados ao vivo da entidade
                $response = Http::withoutVerifying()
                    ->timeout(10)
                    ->get("https://api.themeparks.wiki/v1/entity/{$alerta->entity_id}/live");

                if (!$response->successful()) {
                    $this->warn("Alerta #{$alerta->id}: Erro ao buscar dados da API ThemeParks");
                    $erros++;
                    continue;
                }

                $data = $response->json();
                $liveData = $data['liveData'] ?? [];

                if (empty($liveData)) {
                    $this->info("Alerta #{$alerta->id}: Nenhum dado ao vivo disponível.");
                    $pulados++;
                    continue;
                }

                // Filtrar atrações abertas com tempo menor ou igual ao configurado
                $atracoesEncontradas = [];
                foreach ($liveData as $item) {
                    $status = strtoupper($item['status'] ?? '');
                    $isOpen = in_array($status, ['OPEN', 'OPERATING']);
                    
                    if ($isOpen) {
                        $waitTime = $item['queue']['STANDBY']['waitTime'] ?? null;
                        
                        if ($waitTime && is_numeric($waitTime) && $waitTime <= $alerta->tempo_maximo_minutos) {
                            $atracoesEncontradas[] = [
                                'name' => $item['name'] ?? 'Atração',
                                'waitTime' => $waitTime,
                                'status' => $status,
                            ];
                        }
                    }
                }

                // Se encontrou atrações que atendem ao critério, enviar alerta
                if (!empty($atracoesEncontradas)) {
                    // Ordenar por menor tempo
                    usort($atracoesEncontradas, fn($a, $b) => $a['waitTime'] <=> $b['waitTime']);

                    // Formatar mensagem
                    $entityName = $alerta->entity_name ?: $data['name'] ?? 'Parque';
                    $dataAtual = now()->format('d/m/Y H:i');
                    
                    $mensagem = "🔔 *Alerta de Atrações - {$entityName}*\n";
                    $mensagem .= "📅 {$dataAtual}\n\n";
                    $mensagem .= "⏱️ Tempo máximo: {$alerta->tempo_maximo_minutos} minutos\n\n";
                    $mensagem .= "*Atrações com tempo menor ou igual:*\n\n";
                    
                    foreach ($atracoesEncontradas as $index => $atracao) {
                        $mensagem .= ($index + 1) . ". {$atracao['name']}\n";
                        $mensagem .= "   ⏱️ Tempo de espera: {$atracao['waitTime']} min\n";
                        $mensagem .= "\n";
                    }
                    
                    $mensagem .= "\n_Enviado pelo Parque Radar_";

                    // Formatar telefone
                    $telefone = $alerta->user->telefone;
                    $telefone = preg_replace('/\D/', '', $telefone);
                    if (!str_starts_with($telefone, '55')) {
                        $telefone = '55' . $telefone;
                    }

                    // Enviar via WhatsApp API
                    $whatsappResponse = Http::withoutVerifying()
                        ->timeout(30)
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $whatsappApi->token,
                        ])
                        ->asMultipart()
                        ->attach('body', $mensagem)
                        ->attach('number', $telefone)
                        ->attach('email', $whatsappApi->email)
                        ->post($whatsappApi->endpoint);

                    if ($whatsappResponse->successful()) {
                        // Atualizar último envio
                        $alerta->update(['ultimo_envio_em' => now()]);
                        
                        $this->info("Alerta #{$alerta->id}: Enviado com sucesso para {$alerta->user->name}");
                        $enviados++;
                        
                        Log::info("Alerta enviado com sucesso", [
                            'alerta_id' => $alerta->id,
                            'user_id' => $alerta->user_id,
                            'entity_id' => $alerta->entity_id,
                            'atracoes_count' => count($atracoesEncontradas),
                        ]);
                    } else {
                        $this->error("Alerta #{$alerta->id}: Erro ao enviar via WhatsApp API");
                        $erros++;
                        
                        Log::error("Erro ao enviar alerta via WhatsApp", [
                            'alerta_id' => $alerta->id,
                            'status' => $whatsappResponse->status(),
                            'response' => $whatsappResponse->body(),
                        ]);
                    }
                } else {
                    $this->info("Alerta #{$alerta->id}: Nenhuma atração encontrada que atenda ao critério.");
                    $pulados++;
                }
            } catch (\Exception $e) {
                $this->error("Alerta #{$alerta->id}: Exceção: " . $e->getMessage());
                $erros++;
                
                Log::error("Exceção ao processar alerta", [
                    'alerta_id' => $alerta->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $this->info("Concluído: {$enviados} enviados, {$pulados} pulados, {$erros} erros");
        return 0;
    }
}
