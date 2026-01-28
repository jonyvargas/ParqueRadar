<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LlReservation extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'll_reservations';

    protected $fillable = [
        'user_id',
        'entity_id',
        'entity_name',
        'reservation_time',
        'external_reservation_id',
        'source',
    ];

    protected $casts = [
        'reservation_time' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
