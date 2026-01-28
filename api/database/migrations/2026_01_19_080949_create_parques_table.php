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
        Schema::create('parques', function (Blueprint $table) {
            $table->id();
            $table->string('park_id')->unique()->nullable(); // ID da API
            $table->string('park_name');
            $table->string('park_slug')->nullable();
            $table->string('timezone')->nullable();
            $table->foreignId('destino_id')->constrained('destinos')->onDelete('cascade');
            $table->string('photo')->nullable(); // Caminho da foto
            $table->boolean('ativo')->default(true); // Situação Ativo/Inativo
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parques');
    }
};
