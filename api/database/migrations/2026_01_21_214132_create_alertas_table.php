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
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('entity_id')->comment('ID da entidade (parque/atração) da ThemeParks API');
            $table->string('entity_name')->nullable()->comment('Nome da entidade para referência');
            $table->unsignedInteger('tempo_maximo_minutos')->comment('Tempo máximo de espera em minutos para enviar alerta');
            $table->boolean('ativo')->default(true);
            $table->timestamp('ultimo_envio_em')->nullable()->comment('Última vez que um alerta foi enviado para evitar spam');
            $table->timestamps();
            
            // Índice para busca rápida de alertas ativos
            $table->index(['user_id', 'ativo']);
            $table->index(['entity_id', 'ativo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
