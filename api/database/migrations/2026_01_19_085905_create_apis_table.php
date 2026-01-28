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
        Schema::create('apis', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('url_base');
            $table->text('descricao')->nullable();
            $table->enum('tipo_autenticacao', ['none', 'api_key', 'bearer', 'basic'])->default('none');
            $table->string('api_key')->nullable();
            $table->string('api_secret')->nullable();
            $table->json('headers')->nullable();
            $table->json('endpoints')->nullable(); // Endpoints disponíveis
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apis');
    }
};
