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
        Schema::create('destinos', function (Blueprint $table) {
            $table->id();
            $table->string('destination_id')->unique()->nullable(); // ID da API
            $table->string('destination_name');
            $table->string('destination_slug')->nullable();
            $table->string('timezone')->nullable();
            $table->text('parks')->nullable(); // JSON com parques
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
        Schema::dropIfExists('destinos');
    }
};
