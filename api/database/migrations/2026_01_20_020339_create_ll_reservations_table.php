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
        Schema::create('ll_reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('entity_id', 120);
            $table->string('entity_name', 160);
            $table->timestampTz('reservation_time');
            $table->string('external_reservation_id', 120)->nullable();
            $table->enum('source', ['FAKE', 'MANUAL', 'REAL'])->default('FAKE');
            $table->timestamps();

            $table->index(['user_id', 'reservation_time']);
            $table->index(['entity_id', 'reservation_time']);
            $table->index('external_reservation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ll_reservations');
    }
};
