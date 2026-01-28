<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CheckoutController extends Controller
{
    protected MercadoPagoService $mercadoPagoService;

    public function __construct(MercadoPagoService $mercadoPagoService)
    {
        $this->mercadoPagoService = $mercadoPagoService;
    }

    /**
     * Criar checkout no Mercado Pago
     */
    public function checkout(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|uuid|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $plan = Plan::findOrFail($request->plan_id);

            if (!$plan->ativo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Plano não está ativo',
                ], 400);
            }

            $user = Auth::user();

            // Criar order
            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'AGUARDANDO_PAGAMENTO',
                'valor_centavos' => $plan->preco_centavos,
                'moeda' => $plan->moeda,
                'expires_at' => Carbon::now()->addMinutes(30),
            ]);

            // Criar payment
            $payment = Payment::create([
                'order_id' => $order->id,
                'provider' => 'mercadopago',
                'status' => 'PENDENTE',
            ]);

            // Criar preferência no Mercado Pago
            $preference = $this->mercadoPagoService->createPreference($order);

            // Atualizar payment com dados da preferência
            $payment->update([
                'status' => 'CRIADO',
                'mp_preference_id' => $preference['id'],
                'raw_response' => $preference,
            ]);

            DB::commit();

            Log::channel('mercadopago')->info('Checkout criado com sucesso', [
                'order_id' => $order->id,
                'preference_id' => $preference['id'],
            ]);

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'status' => $order->status,
                'preference_id' => $preference['id'],
                'init_point' => $preference['init_point'] ?? null,
                'sandbox_init_point' => $preference['sandbox_init_point'] ?? null,
                'expires_at' => $order->expires_at->toIso8601String(),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::channel('mercadopago')->error('Erro ao criar checkout', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar checkout: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Visualizar order
     */
    public function show(string $orderId)
    {
        $order = Order::with(['plan', 'payment', 'user'])->findOrFail($orderId);

        // Verificar se o usuário pode ver esta order
        if (Auth::id() !== $order->user_id && !Auth::user()->is_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Não autorizado',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                'valor' => $order->valor,
                'moeda' => $order->moeda,
                'expires_at' => $order->expires_at?->toIso8601String(),
                'paid_at' => $order->paid_at?->toIso8601String(),
                'plan' => [
                    'id' => $order->plan->id,
                    'nome' => $order->plan->nome,
                    'titulo_exibicao' => $order->plan->titulo_exibicao,
                ],
                'payment' => $order->payment ? [
                    'id' => $order->payment->id,
                    'status' => $order->payment->status,
                    'payment_method' => $order->payment->payment_method,
                    'mp_preference_id' => $order->payment->mp_preference_id,
                    'mp_payment_id' => $order->payment->mp_payment_id,
                ] : null,
            ],
        ]);
    }
}
