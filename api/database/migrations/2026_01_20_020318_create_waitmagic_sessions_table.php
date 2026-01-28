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
        Schema::create('waitmagic_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('park_name', 120);
            $table->date('visit_date');
            $table->enum('status', ['RUNNING', 'PAUSED', 'STOPPED', 'FINISHED', 'ERROR'])->default('STOPPED');
            $table->enum('mode', ['BOOK_ONCE', 'MODIFY_UNTIL_STOPPED'])->default('MODIFY_UNTIL_STOPPED');
            $table->integer('max_attempts_per_hour')->default(20);
            $table->integer('run_interval_seconds')->default(60);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'last_run_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waitmagic_sessions');
    }
};
