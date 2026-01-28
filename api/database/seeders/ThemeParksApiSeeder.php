<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Api;

class ThemeParksApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Cadastrar a API principal da ThemeParks Wiki V1
        Api::updateOrCreate(
            ['url_base' => 'https://api.themeparks.wiki/v1'],
            [
                'nome' => 'ThemeParks Wiki V1 API',
                'versao' => '1.0.4',
                'descricao' => 'API pública ThemeParks Wiki para dados de destinos, entidades, horários e dados ao vivo. Especificação em https://api.themeparks.wiki/docs/v1.yaml',
                'tipo_autenticacao' => 'none',
                'api_key' => null,
                'api_secret' => null,
                'headers' => null,
                'endpoints' => [
                    [
                        'path' => '/destinations',
                        'method' => 'GET',
                        'operationId' => 'getDestinations',
                        'descricao' => 'Lista de destinos suportados',
                        'tag' => 'Destinations',
                    ],
                    [
                        'path' => '/entity/{entityID}',
                        'method' => 'GET',
                        'operationId' => 'getEntity',
                        'descricao' => 'Documento completo de uma entidade (parque, atração, etc.)',
                        'tag' => 'Entities',
                    ],
                    [
                        'path' => '/entity/{entityID}/children',
                        'method' => 'GET',
                        'operationId' => 'getEntityChildren',
                        'descricao' => 'Filhos/entidades descendentes de uma entidade',
                        'tag' => 'Entities',
                    ],
                    [
                        'path' => '/entity/{entityID}/live',
                        'method' => 'GET',
                        'operationId' => 'getEntityLiveData',
                        'descricao' => 'Dados ao vivo (filas, showtimes, etc.)',
                        'tag' => 'Entities',
                    ],
                    [
                        'path' => '/entity/{entityID}/schedule',
                        'method' => 'GET',
                        'operationId' => 'getEntityScheduleUpcoming',
                        'descricao' => 'Agenda/próximos 30 dias da entidade',
                        'tag' => 'Entities',
                    ],
                    [
                        'path' => '/entity/{entityID}/schedule/{year}/{month}',
                        'method' => 'GET',
                        'operationId' => 'getEntityScheduleYearMonth',
                        'descricao' => 'Agenda para ano/mês específicos',
                        'tag' => 'Entities',
                    ],
                ],
                'ativo' => true,
            ]
        );
    }
}
