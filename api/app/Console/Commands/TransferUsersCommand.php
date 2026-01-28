<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransferUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:transfer {old_database : Nome do banco de dados antigo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Transfere os dados da tabela users do banco antigo para o banco ParqueRadar';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $oldDatabase = $this->argument('old_database');
        
        $this->info("Iniciando transferência de dados do banco '{$oldDatabase}' para 'ParqueRadar'...");
        
        // Configurações do banco de origem (mesmas credenciais, banco diferente)
        $host = env('DB_HOST', '127.0.0.1');
        $port = env('DB_PORT', '5432');
        $username = env('DB_USERNAME', 'postgres');
        $password = env('DB_PASSWORD', '');
        
        try {
            // Conectar ao banco antigo
            $this->info("Conectando ao banco de origem '{$oldDatabase}'...");
            $oldConnection = DB::connection('pgsql');
            
            // Criar conexão temporária para o banco antigo
            config(['database.connections.old_db' => [
                'driver' => 'pgsql',
                'host' => $host,
                'port' => $port,
                'database' => $oldDatabase,
                'username' => $username,
                'password' => $password,
                'charset' => 'utf8',
                'prefix' => '',
                'prefix_indexes' => true,
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ]]);
            
            $oldDb = DB::connection('old_db');
            
            // Verificar se a tabela users existe no banco antigo
            if (!Schema::connection('old_db')->hasTable('users')) {
                $this->error("A tabela 'users' não existe no banco '{$oldDatabase}'!");
                return 1;
            }
            
            // Buscar todos os usuários do banco antigo
            $this->info("Buscando usuários do banco antigo...");
            $oldUsers = $oldDb->table('users')->get();
            
            if ($oldUsers->isEmpty()) {
                $this->warn("Nenhum usuário encontrado no banco antigo.");
                return 0;
            }
            
            $this->info("Encontrados {$oldUsers->count()} usuários para transferir.");
            
            // Transferir usuários
            $transferred = 0;
            $skipped = 0;
            
            DB::beginTransaction();
            
            try {
                foreach ($oldUsers as $oldUser) {
                    // Verificar se o email já existe no banco novo
                    $exists = DB::table('users')->where('email', $oldUser->email)->exists();
                    
                    if ($exists) {
                        $this->warn("Usuário com email '{$oldUser->email}' já existe. Pulando...");
                        $skipped++;
                        continue;
                    }
                    
                    // Inserir no banco novo
                    DB::table('users')->insert([
                        'id' => $oldUser->id,
                        'name' => $oldUser->name,
                        'email' => $oldUser->email,
                        'email_verified_at' => $oldUser->email_verified_at,
                        'password' => $oldUser->password,
                        'remember_token' => $oldUser->remember_token ?? null,
                        'created_at' => $oldUser->created_at,
                        'updated_at' => $oldUser->updated_at,
                    ]);
                    
                    $transferred++;
                    $this->line("✓ Transferido: {$oldUser->name} ({$oldUser->email})");
                }
                
                DB::commit();
                
                $this->newLine();
                $this->info("Transferência concluída!");
                $this->info("Usuários transferidos: {$transferred}");
                $this->info("Usuários pulados (já existentes): {$skipped}");
                
                // Resetar a sequência do ID se necessário
                if ($transferred > 0) {
                    $maxId = DB::table('users')->max('id');
                    DB::statement("SELECT setval('users_id_seq', {$maxId})");
                    $this->info("Sequência de IDs atualizada.");
                }
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Erro ao transferir dados: " . $e->getMessage());
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error("Erro ao conectar ao banco de origem: " . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}
