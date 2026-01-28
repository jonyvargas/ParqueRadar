<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoramentoRegistro extends Model
{
    protected $table = 'monitoramento_registros';

    protected $fillable = [
        'monitoramento_id',
        'entity_id',
        'entity_name',
        'entity_type',
        'status',
        'tempo_espera',
        'coletado_em',
        'payload',
    ];

    protected $casts = [
        'coletado_em' => 'datetime',
        'payload' => 'array',
    ];

    public function monitoramento(): BelongsTo
    {
        return $this->belongsTo(Monitoramento::class);
    }
}
