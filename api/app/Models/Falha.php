<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Falha extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'falhas';

    protected $fillable = [
        'monitoramento_id',
        'entity_id',
        'entity_name',
        'entity_type',
        'tipo',
        'titulo',
        'mensagem',
        'stack_trace',
        'contexto',
        'status_code',
        'resolvida',
        'resolvida_em',
    ];

    protected $casts = [
        'contexto' => 'array',
        'resolvida' => 'boolean',
        'resolvida_em' => 'datetime',
    ];

    public function monitoramento(): BelongsTo
    {
        return $this->belongsTo(Monitoramento::class);
    }

    /**
     * Marcar falha como resolvida
     */
    public function marcarComoResolvida(): void
    {
        if (!$this->resolvida) {
            $this->update([
                'resolvida' => true,
                'resolvida_em' => now(),
            ]);
        }
    }
}
