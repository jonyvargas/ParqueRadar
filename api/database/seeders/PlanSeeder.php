<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'nome' => 'Dados de Emoção+ Anual',
                'slug' => 'dados-emocao-anual',
                'titulo_exibicao' => 'Dados de Emoção+ Anual',
                'descricao' => 'Plano anual com acesso completo aos dados de emoção',
                'preco_centavos' => 6000, // 60 USD = 6000 centavos (assumindo 1 USD = 100 centavos)
                'moeda' => 'USD',
                'tipo_cobranca' => 'ANUAL',
                'duracao_em_dias' => null,
                'ativo' => true,
                'destaque' => false,
                'ordem' => 1,
            ],
            [
                'nome' => 'Dados de Emoção+ Diários',
                'slug' => 'dados-emocao-diarios',
                'titulo_exibicao' => 'Dados de Emoção+ Diários (2 dias)',
                'descricao' => 'Plano de 2 dias com acesso aos dados de emoção',
                'preco_centavos' => 1500, // 15 USD
                'moeda' => 'USD',
                'tipo_cobranca' => 'DIAS',
                'duracao_em_dias' => 2,
                'ativo' => true,
                'destaque' => false,
                'ordem' => 2,
            ],
            [
                'nome' => 'Dados de Emoção+ Semanais',
                'slug' => 'dados-emocao-semanais',
                'titulo_exibicao' => 'Dados de Emoção+ Semanais (7 dias)',
                'descricao' => 'Plano semanal com acesso aos dados de emoção',
                'preco_centavos' => 2500, // 25 USD
                'moeda' => 'USD',
                'tipo_cobranca' => 'DIAS',
                'duracao_em_dias' => 7,
                'ativo' => true,
                'destaque' => false,
                'ordem' => 3,
            ],
            [
                'nome' => 'Thrill Data+ 10 dias',
                'slug' => 'thrill-data-10-dias',
                'titulo_exibicao' => 'Thrill Data+ 10 dias',
                'descricao' => 'Plano de 10 dias com acesso aos dados Thrill',
                'preco_centavos' => 3000, // 30 USD
                'moeda' => 'USD',
                'tipo_cobranca' => 'DIAS',
                'duracao_em_dias' => 10,
                'ativo' => true,
                'destaque' => false,
                'ordem' => 4,
            ],
            [
                'nome' => 'Dados de Emoção+ Mensal',
                'slug' => 'dados-emocao-mensal',
                'titulo_exibicao' => 'Dados de Emoção+ Mensal',
                'descricao' => 'Plano mensal com acesso completo aos dados de emoção',
                'preco_centavos' => 4000, // 40 USD
                'moeda' => 'USD',
                'tipo_cobranca' => 'MENSAL',
                'duracao_em_dias' => 31,
                'ativo' => true,
                'destaque' => false,
                'ordem' => 5,
            ],
            [
                'nome' => 'Dados de emoção+ vitalícios',
                'slug' => 'dados-emocao-vitalicios',
                'titulo_exibicao' => 'Dados de emoção+ Vitalícios',
                'descricao' => 'Plano vitalício com acesso permanente aos dados de emoção',
                'preco_centavos' => 30000, // 300 USD
                'moeda' => 'USD',
                'tipo_cobranca' => 'VITALICIO',
                'duracao_em_dias' => null,
                'ativo' => true,
                'destaque' => true,
                'ordem' => 6,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
