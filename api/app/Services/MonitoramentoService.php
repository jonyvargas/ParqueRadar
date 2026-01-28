<?php

namespace App\Services;

use App\Models\Falha;
use App\Models\Monitoramento;
use App\Models\MonitoramentoRegistro;
use App\Models\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MonitoramentoService
{
    /**
     * Executa a coleta de dados para um monitoramento.
     * 
     * @param Monitoramento $monitoramento
     * @return array
     */
    public function executarColeta(Monitoramento $monitoramento): array
    {
        $resultados = [];

        foreach ($monitoramento->entidades as $entidade) {
            $entityId = $entidade['id'] ?? null;

            if (! $entityId) {
                continue;
            }

            // Verificar se a entidade está ativa (padrão: true se não especificado)
            $ativo = $entidade['ativo'] ?? true;
            if (! $ativo) {
                continue; // Pular entidades inativas
            }

            try {
                $response = Http::withoutVerifying()->get("https://api.themeparks.wiki/v1/entity/{$entityId}/live");

                if (! $response->successful()) {
                    // Registrar falha
                    $falha = Falha::create([
                        'monitoramento_id' => $monitoramento->id,
                        'entity_id' => $entityId,
                        'entity_name' => $entidade['name'] ?? null,
                        'entity_type' => $entidade['entityType'] ?? null,
                        'tipo' => 'api',
                        'titulo' => 'Falha ao chamar API externa',
                        'mensagem' => "Falha ao chamar API para entidade {$entityId}. Status: {$response->status()}",
                        'status_code' => $response->status(),
                        'contexto' => [
                            'entity_id' => $entityId,
                            'monitoramento_id' => $monitoramento->id,
                            'monitoramento_nome' => $monitoramento->nome,
                            'response_status' => $response->status(),
                            'response_body' => $response->body(),
                        ],
                    ]);

                    // Criar notificação para o usuário (se houver usuário associado ao monitoramento)
                    $this->criarNotificacaoFalha($falha);

                    $resultados[] = [
                        'entityId' => $entityId,
                        'success' => false,
                        'message' => 'Falha ao chamar API externa',
                    ];
                    continue;
                }

                $payload = $response->json();
                $liveDataItems = $payload['liveData'] ?? [];

                // Se não houver dados, registrar como falha
                if (empty($liveDataItems)) {
                    $falha = Falha::create([
                        'monitoramento_id' => $monitoramento->id,
                        'entity_id' => $entityId,
                        'entity_name' => $entidade['name'] ?? null,
                        'entity_type' => $entidade['entityType'] ?? null,
                        'tipo' => 'api',
                        'titulo' => 'API retornou sem dados',
                        'mensagem' => "API retornou sucesso mas sem dados para entidade {$entityId}",
                        'status_code' => $response->status(),
                        'contexto' => [
                            'entity_id' => $entityId,
                            'monitoramento_id' => $monitoramento->id,
                            'monitoramento_nome' => $monitoramento->nome,
                            'response_status' => $response->status(),
                            'payload' => $payload,
                        ],
                    ]);

                    $this->criarNotificacaoFalha($falha);

                    $resultados[] = [
                        'entityId' => $entityId,
                        'success' => false,
                        'message' => 'API retornou sem dados',
                    ];
                    continue;
                }

                foreach ($liveDataItems as $item) {
                    // Extrair tempo de espera do payload
                    $tempoEspera = null;
                    if (isset($item['queue'])) {
                        // Tentar extrair de queue.STANDBY.waitTime (mais comum)
                        if (isset($item['queue']['STANDBY']['waitTime'])) {
                            $tempoEspera = (int) $item['queue']['STANDBY']['waitTime'];
                        }
                        // Se não encontrar, tentar SINGLE_RIDER
                        elseif (isset($item['queue']['SINGLE_RIDER']['waitTime'])) {
                            $tempoEspera = (int) $item['queue']['SINGLE_RIDER']['waitTime'];
                        }
                        // Se não encontrar, tentar qualquer tipo de fila que tenha waitTime
                        elseif (is_array($item['queue'])) {
                            foreach ($item['queue'] as $queueType => $queueData) {
                                if (is_array($queueData) && isset($queueData['waitTime'])) {
                                    $tempoEspera = (int) $queueData['waitTime'];
                                    break;
                                }
                            }
                        }
                    }

                    MonitoramentoRegistro::create([
                        'monitoramento_id' => $monitoramento->id,
                        'entity_id' => $item['id'] ?? $entityId,
                        'entity_name' => $item['name'] ?? ($entidade['name'] ?? null),
                        'entity_type' => $item['entityType'] ?? ($entidade['entityType'] ?? null),
                        'status' => $item['status'] ?? null,
                        'tempo_espera' => $tempoEspera,
                        'coletado_em' => $item['lastUpdated'] ?? now(),
                        'payload' => $item,
                    ]);
                }

                $resultados[] = [
                    'entityId' => $entityId,
                    'success' => true,
                    'count' => count($liveDataItems),
                ];
            } catch (\Exception $e) {
                Log::error("Erro ao coletar dados da entidade {$entityId}: " . $e->getMessage());

                // Registrar falha
                $falha = Falha::create([
                    'monitoramento_id' => $monitoramento->id,
                    'entity_id' => $entityId,
                    'entity_name' => $entidade['name'] ?? null,
                    'entity_type' => $entidade['entityType'] ?? null,
                    'tipo' => 'exception',
                    'titulo' => 'Exceção ao coletar dados',
                    'mensagem' => $e->getMessage(),
                    'stack_trace' => $e->getTraceAsString(),
                    'contexto' => [
                        'entity_id' => $entityId,
                        'monitoramento_id' => $monitoramento->id,
                        'monitoramento_nome' => $monitoramento->nome,
                        'exception_class' => get_class($e),
                    ],
                ]);

                // Criar notificação para o usuário
                $this->criarNotificacaoFalha($falha);

                $resultados[] = [
                    'entityId' => $entityId,
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        $monitoramento->ultima_execucao_em = now();
        $monitoramento->save();

        return $resultados;
    }

    /**
     * Criar notificação quando houver falha
     */
    private function criarNotificacaoFalha(Falha $falha): void
    {
        // Buscar usuários que devem receber notificações
        // Por enquanto, vamos criar notificações para todos os usuários admin
        // Você pode ajustar isso conforme sua lógica de negócio
        $users = \App\Models\User::where('is_admin', true)->get();

        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'error',
                'title' => $falha->titulo,
                'message' => $falha->mensagem . ($falha->entity_name ? " - {$falha->entity_name}" : ''),
                'icon' => 'error',
                'action_url' => "/dashboard/falhas/{$falha->id}",
                'data' => [
                    'falha_id' => $falha->id,
                    'monitoramento_id' => $falha->monitoramento_id,
                    'entity_id' => $falha->entity_id,
                ],
            ]);
        }
    }
}
