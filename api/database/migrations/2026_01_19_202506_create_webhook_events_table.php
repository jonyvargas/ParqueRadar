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

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('uuid_generate_v4()'));
            $table->string('provider', 50);
            $table->string('event_type', 120)->nullable();
            $table->string('external_id', 120)->nullable();
            $table->enum('status', [
                'RECEBIDO',
                'PROCESSADO',
                'IGNORADO',
                'ERRO'
            ])->default('RECEBIDO');
            $table->jsonb('headers');
            $table->jsonb('payload');
            $table->string('signature', 255)->nullable();
            $table->string('ip_address', 60)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('provider');
            $table->index('status');
            $table->index('external_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
