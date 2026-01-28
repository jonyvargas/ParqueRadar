<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');

        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('nome', 120);
            $table->string('slug', 120)->unique();
            $table->string('titulo_exibicao', 180);
            $table->text('descricao')->nullable();
            $table->integer('preco_centavos');
            $table->string('moeda', 3)->default('BRL');
            $table->enum('tipo_cobranca', ['DIAS', 'MENSAL', 'ANUAL', 'VITALICIO']);
            $table->integer('duracao_em_dias')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('destaque')->default(false);
            $table->integer('ordem')->default(0);
            $table->jsonb('recursos')->nullable();
            $table->jsonb('limites')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
