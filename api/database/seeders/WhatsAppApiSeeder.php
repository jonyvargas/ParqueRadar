<?php

namespace Database\Seeders;

use App\Models\WhatsAppApi;
use Illuminate\Database\Seeder;

class WhatsAppApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Verificar se já existe
        $existing = WhatsAppApi::where('ativo', true)->first();
        
        if (!$existing) {
            WhatsAppApi::create([
                'nome' => 'EDialoga',
                'endpoint' => 'https://edi058-8034.edialoga.com.br/api/messages/send',
                'token' => '65302b98fe4f3d6e0dd67a7e4e0d2539d2bf0710c2089340213aa61b15bccf87',
                'email' => 'admin@proges.com.br',
                'ativo' => true,
            ]);
        }
    }
}
