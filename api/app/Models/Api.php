<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Api extends Model
{
    use SoftDeletes;

    protected $table = 'apis';

    protected $fillable = [
        'nome',
        'url_base',
        'versao',
        'descricao',
        'tipo_autenticacao',
        'api_key',
        'api_secret',
        'headers',
        'endpoints',
        'ativo',
    ];

    protected $casts = [
        'headers' => 'array',
        'endpoints' => 'array',
        'ativo' => 'boolean',
    ];
}
