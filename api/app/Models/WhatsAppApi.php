<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WhatsAppApi extends Model
{
    use SoftDeletes;

    protected $table = 'whatsapp_apis';

    protected $fillable = [
        'nome',
        'endpoint',
        'token',
        'email',
        'connection',
        'ativo',
        'celular_destino',
        'mensagem',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];
}
