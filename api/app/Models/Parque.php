<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Parque extends Model
{
    use SoftDeletes;

    protected $table = 'parques';

    protected $fillable = [
        'park_id',
        'park_name',
        'park_slug',
        'timezone',
        'destino_id',
        'photo',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    /**
     * Relacionamento com Destino
     */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(Destino::class);
    }
}
