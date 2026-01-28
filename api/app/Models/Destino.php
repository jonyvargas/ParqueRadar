<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destino extends Model
{
    use SoftDeletes;

    protected $table = 'destinos';

    protected $fillable = [
        'destination_id',
        'destination_name',
        'destination_slug',
        'timezone',
        'parks',
        'photo',
        'ativo',
    ];

    protected $casts = [
        'parks' => 'array',
        'ativo' => 'boolean',
    ];

    /**
     * Relacionamento com Parques
     */
    public function parques(): HasMany
    {
        return $this->hasMany(Parque::class);
    }
}
