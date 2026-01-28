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
        Schema::create('waitmagic_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('session_id')->constrained('waitmagic_sessions')->onDelete('cascade');
            $table->string('entity_id', 120);
            $table->string('entity_name', 160);
            $table->integer('priority')->default(1);
            $table->time('target_time_start')->nullable();
            $table->time('target_time_end')->nullable();
            $table->boolean('allow_earlier')->default(true);
            $table->boolean('allow_later')->default(true);
            $table->integer('min_improvement_minutes')->default(5);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['session_id', 'active']);
            $table->index(['session_id', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waitmagic_rules');
    }
};
