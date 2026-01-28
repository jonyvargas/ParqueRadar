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
        Schema::create('waitmagic_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('session_id')->constrained('waitmagic_sessions')->onDelete('cascade');
            $table->foreignUuid('rule_id')->constrained('waitmagic_rules')->onDelete('cascade');
            $table->integer('attempt_no');
            $table->enum('status', ['SUCCESS', 'NO_AVAILABILITY', 'ERROR', 'RATE_LIMITED'])->default('ERROR');
            $table->text('message')->nullable();
            $table->jsonb('request_payload')->nullable();
            $table->jsonb('response_payload')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();

            $table->index(['session_id', 'executed_at']);
            $table->index(['rule_id', 'executed_at']);
            $table->index(['status', 'executed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waitmagic_attempts');
    }
};
