<?php

namespace Database\Seeders;

use App\Models\Perfil;
use Illuminate\Database\Seeder;

class PerfilSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Perfil padrão para usuários comuns (acesso às páginas públicas)
        Perfil::firstOrCreate(
            ['nome' => 'Usuário Padrão'],
            [
                'descricao' => 'Perfil padrão para usuários com acesso às páginas públicas',
                'paginas_permitidas' => [
                    '/',
                    '/destinos',
                    '/atracoes',
                    '/tempos',
                    '/favoritos',
                ],
                'ativo' => true,
            ]
        );

        // Perfil para administradores (acesso completo)
        Perfil::firstOrCreate(
            ['nome' => 'Administrador'],
            [
                'descricao' => 'Perfil para administradores com acesso completo',
                'paginas_permitidas' => [
                    '/',
                    '/destinos',
                    '/atracoes',
                    '/tempos',
                    '/favoritos',
                ],
                'ativo' => true,
            ]
        );
    }
}
