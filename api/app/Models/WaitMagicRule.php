<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaitMagicRule extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'waitmagic_rules';

    protected $fillable = [
        'session_id',
        'entity_id',
        'entity_name',
        'priority',
        'target_time_start',
        'target_time_end',
        'allow_earlier',
        'allow_later',
        'min_improvement_minutes',
        'active',
    ];

    protected $casts = [
        'target_time_start' => 'datetime:H:i:s',
        'target_time_end' => 'datetime:H:i:s',
        'allow_earlier' => 'boolean',
        'allow_later' => 'boolean',
        'min_improvement_minutes' => 'integer',
        'priority' => 'integer',
        'active' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(WaitMagicSession::class, 'session_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(WaitMagicAttempt::class, 'rule_id');
    }
}
