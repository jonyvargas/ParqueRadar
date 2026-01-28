<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaitMagicSession extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'waitmagic_sessions';

    protected $fillable = [
        'user_id',
        'park_name',
        'visit_date',
        'status',
        'mode',
        'max_attempts_per_hour',
        'run_interval_seconds',
        'started_at',
        'stopped_at',
        'last_run_at',
        'last_error',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'started_at' => 'datetime',
        'stopped_at' => 'datetime',
        'last_run_at' => 'datetime',
        'max_attempts_per_hour' => 'integer',
        'run_interval_seconds' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(WaitMagicRule::class, 'session_id');
    }

    public function activeRules(): HasMany
    {
        return $this->hasMany(WaitMagicRule::class, 'session_id')
            ->where('active', true)
            ->orderBy('priority', 'asc');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(WaitMagicAttempt::class, 'session_id');
    }

    public function isRunning(): bool
    {
        return $this->status === 'RUNNING';
    }

    public function isPaused(): bool
    {
        return $this->status === 'PAUSED';
    }

    public function isStopped(): bool
    {
        return $this->status === 'STOPPED';
    }

    public function isFinished(): bool
    {
        return $this->status === 'FINISHED';
    }

    public function canRun(): bool
    {
        if (!$this->isRunning()) {
            return false;
        }

        if (!$this->last_run_at) {
            return true;
        }

        $secondsSinceLastRun = now()->diffInSeconds($this->last_run_at);
        return $secondsSinceLastRun >= $this->run_interval_seconds;
    }
}
