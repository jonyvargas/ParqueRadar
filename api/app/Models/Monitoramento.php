<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Monitoramento extends Model
{
    use SoftDeletes;

    protected $table = 'monitoramentos';

    protected $fillable = [
        'parque_id',
        'nome',
        'descricao',
        'entidades',
        'intervalo_segundos',
        'inicio_em',
        'fim_em',
        'ativo',
        'ultima_execucao_em',
    ];

    protected $casts = [
        'entidades' => 'array',
        'inicio_em' => 'datetime',
        'fim_em' => 'datetime',
        'ultima_execucao_em' => 'datetime',
        'ativo' => 'boolean',
    ];

    public function parque(): BelongsTo
    {
        return $this->belongsTo(Parque::class);
    }

    public function registros(): HasMany
    {
        return $this->hasMany(MonitoramentoRegistro::class);
    }
}
