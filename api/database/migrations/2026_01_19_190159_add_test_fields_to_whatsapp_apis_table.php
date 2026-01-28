<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whatsapp_apis', function (Blueprint $table) {
            $table->string('celular_destino')->nullable()->after('ativo');
            $table->text('mensagem')->nullable()->after('celular_destino');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_apis', function (Blueprint $table) {
            $table->dropColumn(['celular_destino', 'mensagem']);
        });
    }
};
