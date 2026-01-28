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
        Schema::create('user_queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('entity_id'); // ID da atração na API
            $table->string('entity_name')->nullable(); // Nome da atração
            $table->enum('status', ['em_fila', 'abandonada', 'concluida'])->default('em_fila');
            $table->timestamp('started_at'); // Hora que entrou na fila
            $table->integer('wait_time_at_start')->nullable(); // Tempo de espera quando entrou (em minutos)
            $table->timestamp('abandoned_at')->nullable(); // Quando abandonou a fila
            $table->integer('time_in_queue_before_abandon')->nullable(); // Tempo que ficou antes de abandonar (em minutos)
            $table->timestamp('entered_at')->nullable(); // Quando entrou na atração
            $table->integer('total_time_in_queue')->nullable(); // Tempo total desde entrada na fila até entrada na atração (em minutos)
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('entity_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_queues');
    }
};
