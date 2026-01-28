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
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('entity_id'); // ID da entidade da API ThemeParks
            $table->string('entity_type'); // DESTINATION, PARK, ATTRACTION, etc.
            $table->string('entity_name'); // Nome da entidade
            $table->string('entity_slug')->nullable(); // Slug da entidade
            $table->json('metadata')->nullable(); // Dados adicionais da entidade
            $table->timestamps();

            // Evitar duplicatas: um usuário só pode favoritar a mesma entidade uma vez
            $table->unique(['user_id', 'entity_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
