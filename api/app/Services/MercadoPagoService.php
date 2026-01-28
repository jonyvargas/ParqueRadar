<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MercadoPagoService
{
    protected string $accessToken;
    protected string $baseUrl;
    protected string $webhookUrl;
    protected string $successUrl;
    protected string $pendingUrl;
    protected string $failureUrl;

    public function __construct()
    {
        $this->accessToken = config('services.mercadopago.access_token', env('MP_ACCESS_TOKEN'));
        $this->baseUrl = config('services.mercadopago.base_url', 'https://api.mercadopago.com');
        $this->webhookUrl = env('MP_WEBHOOK_URL', config('app.url') . '/api/webhooks/mercadopago');
        $this->successUrl = env('MP_SUCCESS_URL', config('app.url') . '/pagamento/sucesso');
        $this->pendingUrl = env('MP_PENDING_URL', config('app.url') . '/pagamento/pendente');
        $this->failureUrl = env('MP_FAILURE_URL', config('app.url') . '/pagamento/erro');
    }

    /**
     * Criar preferência de pagamento no Mercado Pago
     */
    public function createPreference(Order $order): array
    {
        $plan = $order->plan;
        $user = $order->user;

        $preferenceData = [
            'items' => [
                [
                    'title' => $plan->titulo_exibicao,
                    'description' => $plan->descricao ?? $plan->nome,
                    'quantity' => 1,
                    'unit_price' => $order->valor_centavos / 100,
                    'currency_id' => $order->moeda,
                ],
            ],
            'payer' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'back_urls' => [
                'success' => $this->successUrl . '?order_id=' . $order->id,
                'pending' => $this->pendingUrl . '?order_id=' . $order->id,
                'failure' => $this->failureUrl . '?order_id=' . $order->id,
            ],
            'auto_return' => 'approved',
            'external_reference' => $order->id,
            'notification_url' => $this->webhookUrl,
            'metadata' => [
                'order_id' => $order->id,
                'user_id' => $user->id,
                'plan_id' => $plan->id,
            ],
            'statement_descriptor' => 'PARQUE RADAR',
        ];

        Log::channel('mercadopago')->info('Criando preferência Mercado Pago', [
            'order_id' => $order->id,
            'plan' => $plan->nome,
            'valor' => $order->valor,
        ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/checkout/preferences", $preferenceData);

            if (!$response->successful()) {
                Log::channel('mercadopago')->error('Erro ao criar preferência', [
                    'order_id' => $order->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \Exception('Erro ao criar preferência no Mercado Pago: ' . $response->body());
            }

            $preference = $response->json();

            Log::channel('mercadopago')->info('Preferência criada com sucesso', [
                'order_id' => $order->id,
                'preference_id' => $preference['id'],
                'init_point' => $preference['init_point'] ?? null,
            ]);

            return $preference;
        } catch (\Exception $e) {
            Log::channel('mercadopago')->error('Exceção ao criar preferência', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Consultar detalhes de um pagamento
     */
    public function getPayment(string $paymentId): array
    {
        Log::channel('mercadopago')->info('Consultando pagamento', [
            'payment_id' => $paymentId,
        ]);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
            ])->get("{$this->baseUrl}/v1/payments/{$paymentId}");

            if (!$response->successful()) {
                Log::channel('mercadopago')->error('Erro ao consultar pagamento', [
                    'payment_id' => $paymentId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \Exception('Erro ao consultar pagamento no Mercado Pago: ' . $response->body());
            }

            $payment = $response->json();

            Log::channel('mercadopago')->info('Pagamento consultado', [
                'payment_id' => $paymentId,
                'status' => $payment['status'] ?? null,
            ]);

            return $payment;
        } catch (\Exception $e) {
            Log::channel('mercadopago')->error('Exceção ao consultar pagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Estornar um pagamento
     */
    public function refundPayment(string $paymentId, ?float $amount = null): array
    {
        Log::channel('mercadopago')->info('Iniciando estorno', [
            'payment_id' => $paymentId,
            'amount' => $amount,
        ]);

        try {
            $url = "{$this->baseUrl}/v1/payments/{$paymentId}/refunds";

            $data = [];
            if ($amount !== null) {
                $data['amount'] = $amount;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json',
            ])->post($url, $data);

            if (!$response->successful()) {
                Log::channel('mercadopago')->error('Erro ao estornar pagamento', [
                    'payment_id' => $paymentId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \Exception('Erro ao estornar pagamento no Mercado Pago: ' . $response->body());
            }

            $refund = $response->json();

            Log::channel('mercadopago')->info('Estorno realizado com sucesso', [
                'payment_id' => $paymentId,
                'refund_id' => $refund['id'] ?? null,
            ]);

            return $refund;
        } catch (\Exception $e) {
            Log::channel('mercadopago')->error('Exceção ao estornar pagamento', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Mapear status do Mercado Pago para status interno
     */
    public function mapPaymentStatus(string $mpStatus): string
    {
        return match ($mpStatus) {
            'approved' => 'APROVADO',
            'in_process', 'pending' => 'EM_PROCESSAMENTO',
            'rejected' => 'REJEITADO',
            'cancelled' => 'CANCELADO',
            'refunded', 'charged_back' => 'ESTORNADO',
            default => 'PENDENTE',
        };
    }

    /**
     * Processar webhook do Mercado Pago
     */
    public function processWebhook(array $payload): array
    {
        $paymentId = null;

        // Tentar extrair payment_id de diferentes formatos de webhook
        if (isset($payload['data']['id'])) {
            $paymentId = $payload['data']['id'];
        } elseif (isset($payload['resource']) && str_contains($payload['resource'], '/payments/')) {
            $paymentId = str_replace('/v1/payments/', '', $payload['resource']);
        } elseif (isset($payload['id'])) {
            $paymentId = $payload['id'];
        }

        if (!$paymentId) {
            throw new \Exception('Payment ID não encontrado no webhook');
        }

        // Consultar detalhes do pagamento
        $paymentData = $this->getPayment($paymentId);

        // Encontrar order pelo external_reference ou metadata
        $orderId = $paymentData['external_reference'] ?? null;
        
        if (!$orderId && isset($paymentData['metadata']['order_id'])) {
            $orderId = $paymentData['metadata']['order_id'];
        }

        if (!$orderId) {
            throw new \Exception('Order ID não encontrado no pagamento');
        }

        return [
            'payment_id' => $paymentId,
            'order_id' => $orderId,
            'payment_data' => $paymentData,
        ];
    }
}
