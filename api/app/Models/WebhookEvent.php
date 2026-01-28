<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class WebhookEvent extends Model
{
    use HasUuids;

    protected $table = 'webhook_events';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'provider',
        'event_type',
        'external_id',
        'status',
        'headers',
        'payload',
        'signature',
        'ip_address',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'headers' => 'array',
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = now();
        });
    }

    public function markAsProcessed(?string $errorMessage = null): void
    {
        $this->update([
            'status' => $errorMessage ? 'ERRO' : 'PROCESSADO',
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ]);
    }

    public function markAsIgnored(): void
    {
        $this->update([
            'status' => 'IGNORADO',
            'processed_at' => now(),
        ]);
    }
}
