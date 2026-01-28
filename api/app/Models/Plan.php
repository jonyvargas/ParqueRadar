<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Plan extends Model
{
    use HasUuids;

    protected $table = 'plans';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nome',
        'slug',
        'titulo_exibicao',
        'descricao',
        'preco_centavos',
        'moeda',
        'tipo_cobranca',
        'duracao_em_dias',
        'ativo',
        'destaque',
        'ordem',
        'recursos',
        'limites',
        'metadata',
    ];

    protected $casts = [
        'preco_centavos' => 'integer',
        'duracao_em_dias' => 'integer',
        'ativo' => 'boolean',
        'destaque' => 'boolean',
        'ordem' => 'integer',
        'recursos' => 'array',
        'limites' => 'array',
        'metadata' => 'array',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getPrecoAttribute(): float
    {
        return $this->preco_centavos / 100;
    }
}
