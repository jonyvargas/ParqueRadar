<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Perfil extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nome',
        'descricao',
        'paginas_permitidas',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'paginas_permitidas' => 'array',
            'ativo' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Verificar se o perfil tem permissão para acessar uma rota
     */
    public function podeAcessar(string $rota): bool
    {
        if (!$this->ativo) {
            return false;
        }

        $paginas = $this->paginas_permitidas ?? [];
        
        // Se não há páginas definidas, negar acesso
        if (empty($paginas)) {
            return false;
        }

        // Verificar se a rota está na lista de páginas permitidas
        return in_array($rota, $paginas);
    }
}
