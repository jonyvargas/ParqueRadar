<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->uuid('order_id');
            $table->string('provider', 50)->default('mercadopago');
            $table->enum('status', [
                'PENDENTE',
                'CRIADO',
                'EM_PROCESSAMENTO',
                'APROVADO',
                'REJEITADO',
                'CANCELADO',
                'ESTORNADO'
            ])->default('PENDENTE');
            $table->string('payment_method', 60)->nullable();
            $table->string('mp_preference_id', 120)->unique()->nullable();
            $table->string('mp_payment_id', 120)->unique()->nullable();
            $table->string('mp_merchant_order_id', 120)->nullable();
            $table->text('qr_code_base64')->nullable();
            $table->text('pix_copia_cola')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->jsonb('raw_response')->nullable();
            $table->jsonb('webhook_payload')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');

            $table->index('order_id');
            $table->index('status');
            $table->index('mp_payment_id');
            $table->index('mp_preference_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
