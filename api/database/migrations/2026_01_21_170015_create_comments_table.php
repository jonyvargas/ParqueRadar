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
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('entity_id'); // ID da atração/restaurante na API
            $table->string('entity_name')->nullable(); // Nome da atração/restaurante
            $table->foreignId('parent_id')->nullable()->constrained('comments')->onDelete('cascade'); // Para respostas
            $table->text('content'); // Conteúdo do comentário
            $table->integer('likes_count')->default(0); // Contador de curtidas
            $table->timestamps();
            
            $table->index('entity_id');
            $table->index('parent_id');
            $table->index(['entity_id', 'parent_id']); // Para buscar comentários e respostas
        });
        
        // Tabela para rastrear curtidas (evitar curtidas duplicadas)
        Schema::create('comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained('comments')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['comment_id', 'user_id']); // Um usuário só pode curtir uma vez
            $table->index('comment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comment_likes');
        Schema::dropIfExists('comments');
    }
};
