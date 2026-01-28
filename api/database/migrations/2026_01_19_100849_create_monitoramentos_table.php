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
        Schema::create('monitoramentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parque_id')->constrained('parques')->onDelete('cascade');
            $table->string('nome');
            $table->text('descricao')->nullable();
            // IDs das entidades (atrações/shows) da ThemeParks a serem monitoradas
            $table->json('entidades')->comment('Lista de entidades (IDs e metadados) monitoradas');
            $table->unsignedInteger('intervalo_segundos')->default(60);
            $table->timestamp('inicio_em');
            $table->timestamp('fim_em')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamp('ultima_execucao_em')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoramentos');
    }
};
