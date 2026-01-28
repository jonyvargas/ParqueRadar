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
        Schema::table('monitoramento_registros', function (Blueprint $table) {
            $table->integer('tempo_espera')->nullable()->after('status')->comment('Tempo de espera em minutos (extraído de queue.STANDBY.waitTime)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitoramento_registros', function (Blueprint $table) {
            $table->dropColumn('tempo_espera');
        });
    }
};
