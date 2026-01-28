<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\WebhookEvent;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WebhookController extends Controller
{
    protected MercadoPagoService $mercadoPagoService;

    public function __construct(MercadoPagoService $mercadoPagoService)
    {
        $this->mercadoPagoService = $mercadoPagoService;
    }

    /**
     * Processar webhook do Mercado Pago
     */
    public function handle(Request $request)
    {
        // Registrar webhook event
        $webhookEvent = WebhookEvent::create([
            'provider' => 'mercadopago',
            'event_type' => $request->get('type'),
            'external_id' => $request->get('data.id') ?? $request->get('resource'),
            'status' => 'RECEBIDO',
            'headers' => $request->headers->all(),
            'payload' => $request->all(),
            'signature' => $request->header('X-Signature'),
            'ip_address' => $request->ip(),
        ]);

        Log::channel('mercadopago')->info('Webhook recebido', [
            'event_id' => $webhookEvent->id,
            'type' => $request->get('type'),
            'data' => $request->get('data'),
        ]);

        try {
            // Processar webhook
            $result = $this->mercadoPagoService->processWebhook($request->all());

            $paymentId = $result['payment_id'];
            $orderId = $result['order_id'];
            $paymentData = $result['payment_data'];

            // Lock FOR UPDATE no order para evitar race conditions
            DB::transaction(function () use ($webhookEvent, $paymentId, $orderId, $paymentData) {
                $order = Order::lockForUpdate()->findOrFail($orderId);

                // Idempotência: se já está pago e subscription ativa, ignorar
                if ($order->status === 'PAGO' && $order->subscription && $order->subscription->isActive()) {
                    Log::channel('mercadopago')->info('Webhook ignorado - order já paga', [
                        'order_id' => $orderId,
                        'payment_id' => $paymentId,
                    ]);

                    $webhookEvent->markAsIgnored();
                    return;
                }

                // Encontrar ou criar payment
                $payment = Payment::firstOrNew([
                    'mp_payment_id' => $paymentId,
                ]);

                if (!$payment->exists) {
                    $payment->order_id = $order->id;
                    $payment->provider = 'mercadopago';
                }

                // Mapear status
                $mpStatus = $paymentData['status'] ?? 'pending';
                $internalStatus = $this->mercadoPagoService->mapPaymentStatus($mpStatus);

                $payment->status = $internalStatus;
                $payment->mp_payment_id = $paymentId;
                $payment->mp_merchant_order_id = $paymentData['order']['id'] ?? null;
                $payment->payment_method = $paymentData['payment_method_id'] ?? null;
                $payment->webhook_payload = $paymentData;
                $payment->raw_response = $paymentData;

                if ($internalStatus === 'APROVADO' && !$payment->paid_at) {
                    $payment->paid_at = now();
                }

                $payment->save();

                // Processar status aprovado
                if ($internalStatus === 'APROVADO') {
                    $this->processApprovedPayment($order, $payment);
                }

                // Processar estorno
                if ($internalStatus === 'ESTORNADO') {
                    $this->processRefundedPayment($order, $payment);
                }

                $webhookEvent->markAsProcessed();
            });

            return response()->json(['status' => 'ok'], 200);
        } catch (\Exception $e) {
            Log::channel('mercadopago')->error('Erro ao processar webhook', [
                'event_id' => $webhookEvent->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $webhookEvent->markAsProcessed($e->getMessage());

            // Retornar 200 mesmo com erro para evitar reenvio do webhook
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 200);
        }
    }

    /**
     * Processar pagamento aprovado
     */
    protected function processApprovedPayment(Order $order, Payment $payment): void
    {
        // Atualizar order
        $order->update([
            'status' => 'PAGO',
            'paid_at' => now(),
        ]);

        // Cancelar subscription anterior se existir
        $activeSubscription = Subscription::where('user_id', $order->user_id)
            ->where('status', 'ATIVA')
            ->first();

        if ($activeSubscription) {
            $activeSubscription->cancel();
        }

        // Criar nova subscription
        $plan = $order->plan;
        $endsAt = null;

        switch ($plan->tipo_cobranca) {
            case 'DIAS':
                $endsAt = Carbon::now()->addDays($plan->duracao_em_dias);
                break;
            case 'MENSAL':
                $endsAt = Carbon::now()->addMonth();
                break;
            case 'ANUAL':
                $endsAt = Carbon::now()->addYear();
                break;
            case 'VITALICIO':
                $endsAt = null;
                break;
        }

        Subscription::create([
            'user_id' => $order->user_id,
            'plan_id' => $plan->id,
            'status' => 'ATIVA',
            'started_at' => now(),
            'ends_at' => $endsAt,
        ]);

        Log::channel('mercadopago')->info('Pagamento aprovado e subscription ativada', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'plan_id' => $plan->id,
            'ends_at' => $endsAt?->toIso8601String(),
        ]);
    }

    /**
     * Processar pagamento estornado
     */
    protected function processRefundedPayment(Order $order, Payment $payment): void
    {
        // Atualizar order
        $order->update([
            'status' => 'ESTORNADO',
        ]);

        // Atualizar payment
        if (!$payment->refunded_at) {
            $payment->update([
                'refunded_at' => now(),
            ]);
        }

        // Cancelar subscription relacionada
        $subscription = Subscription::where('user_id', $order->user_id)
            ->where('plan_id', $order->plan_id)
            ->where('status', 'ATIVA')
            ->first();

        if ($subscription) {
            $subscription->cancel();
        }

        Log::channel('mercadopago')->info('Pagamento estornado e subscription cancelada', [
            'order_id' => $order->id,
            'payment_id' => $payment->id,
        ]);
    }
}
