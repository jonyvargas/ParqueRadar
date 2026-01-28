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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('type', 100); // info, success, warning, error
            $table->string('title', 255);
            $table->text('message');
            $table->string('icon', 50)->nullable();
            $table->string('action_url', 500)->nullable(); // URL para redirecionar ao clicar
            $table->boolean('read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->jsonb('data')->nullable(); // Dados adicionais (metadata)
            $table->timestamps();

            $table->index('user_id');
            $table->index('read');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
