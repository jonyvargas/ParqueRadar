<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Planejamento extends Model
{
    protected $fillable = [
        'user_id',
        'nome',
        'parques',
        'datas',
        'atracoes',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'parques' => 'array',
            'datas' => 'array',
            'atracoes' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
