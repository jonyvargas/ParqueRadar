<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\MercadoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderAdminController extends Controller
{
    protected MercadoPagoService $mercadoPagoService;

    public function __construct(MercadoPagoService $mercadoPagoService)
    {
        $this->mercadoPagoService = $mercadoPagoService;
    }

    /**
     * Listar todos os pedidos (admin)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['user', 'plan', 'payment']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Estornar pedido
     */
    public function refund(Request $request, string $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $order = Order::lockForUpdate()->with(['payment'])->findOrFail($id);

            if ($order->status !== 'PAGO') {
                return response()->json([
                    'success' => false,
                    'message' => 'Apenas pedidos pagos podem ser estornados',
                ], 400);
            }

            $payment = $order->payment;

            if (!$payment || !$payment->mp_payment_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pagamento não encontrado ou não possui ID do Mercado Pago',
                ], 400);
            }

            if ($payment->isRefunded()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pagamento já foi estornado',
                ], 400);
            }

            // Chamar API de estorno do Mercado Pago
            $refundData = $this->mercadoPagoService->refundPayment(
                $payment->mp_payment_id
            );

            // Atualizar payment
            $payment->update([
                'status' => 'ESTORNADO',
                'refunded_at' => now(),
            ]);

            // Atualizar order
            $order->update([
                'status' => 'ESTORNADO',
            ]);

            // Cancelar subscription relacionada
            $subscription = Subscription::where('user_id', $order->user_id)
                ->where('plan_id', $order->plan_id)
                ->where('status', 'ATIVA')
                ->first();

            if ($subscription) {
                $subscription->cancel();
            }

            DB::commit();

            Log::channel('mercadopago')->info('Estorno realizado com sucesso', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'refund_id' => $refundData['id'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pedido estornado com sucesso',
                'data' => [
                    'order' => $order->fresh(),
                    'payment' => $payment->fresh(),
                    'refund' => $refundData,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::channel('mercadopago')->error('Erro ao estornar pedido', [
                'order_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao estornar pedido: ' . $e->getMessage(),
            ], 500);
        }
    }
}
