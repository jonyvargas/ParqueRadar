<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitMagicAttempt extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'waitmagic_attempts';

    protected $fillable = [
        'session_id',
        'rule_id',
        'attempt_no',
        'status',
        'message',
        'request_payload',
        'response_payload',
        'executed_at',
    ];

    protected $casts = [
        'attempt_no' => 'integer',
        'request_payload' => 'array',
        'response_payload' => 'array',
        'executed_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(WaitMagicSession::class, 'session_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(WaitMagicRule::class, 'rule_id');
    }
}
