<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQueue extends Model
{
    protected $table = 'user_queues';

    protected $fillable = [
        'user_id',
        'entity_id',
        'entity_name',
        'status',
        'started_at',
        'wait_time_at_start',
        'abandoned_at',
        'time_in_queue_before_abandon',
        'entered_at',
        'total_time_in_queue',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'abandoned_at' => 'datetime',
        'entered_at' => 'datetime',
        'wait_time_at_start' => 'integer',
        'time_in_queue_before_abandon' => 'integer',
        'total_time_in_queue' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
