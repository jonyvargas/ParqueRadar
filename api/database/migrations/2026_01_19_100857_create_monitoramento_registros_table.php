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
        Schema::create('monitoramento_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoramento_id')->constrained('monitoramentos')->onDelete('cascade');
            $table->string('entity_id');
            $table->string('entity_name')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('status')->nullable();
            $table->timestampTz('coletado_em');
            // JSON completo retornado pela API ThemeParks (/entity/{entityID}/live)
            $table->json('payload');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoramento_registros');
    }
};
