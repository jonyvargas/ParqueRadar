<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'entity_id',
        'entity_name',
        'tempo_maximo_minutos',
        'ativo',
        'ultimo_envio_em',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'ultimo_envio_em' => 'datetime',
        'tempo_maximo_minutos' => 'integer',
    ];

    /**
     * Relacionamento com User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
