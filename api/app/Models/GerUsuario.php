<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GerUsuario extends Model
{
    protected $table = 'gerusuari';

    public $timestamps = false;

    protected $fillable = [
        'nome_completo',
        'data_nascimento',
        'sexo',
        'email',
        'celular',
        'perfil',
        'aceitou_termos',
    ];
}

