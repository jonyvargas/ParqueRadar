<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ExpireOrdersCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Expirar pedidos que excederam o tempo de expiração';

    public function handle()
    {
        $this->info('Iniciando expiração de pedidos...');

        try {
            DB::transaction(function () {
                $expiredOrders = Order::where('status', 'AGUARDANDO_PAGAMENTO')
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<', Carbon::now())
                    ->lockForUpdate()
                    ->get();

                $count = 0;

                foreach ($expiredOrders as $order) {
                    $order->update([
                        'status' => 'EXPIRADO',
                    ]);

                    $payment = Payment::where('order_id', $order->id)->first();
                    if ($payment && $payment->status !== 'APROVADO') {
                        $payment->update([
                            'status' => 'CANCELADO',
                        ]);
                    }

                    $count++;

                    Log::channel('mercadopago')->info('Pedido expirado', [
                        'order_id' => $order->id,
                        'expires_at' => $order->expires_at,
                    ]);
                }

                $this->info("Pedidos expirados: {$count}");
            });

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Erro ao expirar pedidos: ' . $e->getMessage());
            Log::channel('mercadopago')->error('Erro ao expirar pedidos', [
                'error' => $e->getMessage(),
            ]);

            return Command::FAILURE;
        }
    }
}
