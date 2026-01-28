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
        Schema::create('falhas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('monitoramento_id')->nullable()->constrained('monitoramentos')->onDelete('set null');
            $table->string('entity_id')->nullable();
            $table->string('entity_name')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('tipo')->default('api'); // api, timeout, exception, etc
            $table->string('titulo', 255);
            $table->text('mensagem');
            $table->text('stack_trace')->nullable();
            $table->jsonb('contexto')->nullable(); // Dados adicionais sobre a falha
            $table->integer('status_code')->nullable(); // HTTP status code se aplicável
            $table->boolean('resolvida')->default(false);
            $table->timestamp('resolvida_em')->nullable();
            $table->timestamps();

            $table->index('monitoramento_id');
            $table->index('entity_id');
            $table->index('tipo');
            $table->index('resolvida');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('falhas');
    }
};
