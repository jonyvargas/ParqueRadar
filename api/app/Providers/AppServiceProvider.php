<?php

namespace App\Providers;

use App\Contracts\LightningLaneProviderInterface;
use App\Services\Providers\FakeLightningLaneProvider;
use App\Services\WaitMagic\WaitMagicEngine;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registrar Provider FAKE como implementação padrão
        $this->app->bind(LightningLaneProviderInterface::class, FakeLightningLaneProvider::class);

        // Registrar WaitMagicEngine
        $this->app->singleton(WaitMagicEngine::class, function ($app) {
            return new WaitMagicEngine($app->make(LightningLaneProviderInterface::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Verificar e criar tarefa agendada do Windows automaticamente
        if (PHP_OS_FAMILY === 'Windows') {
            $this->ensureScheduledTaskExists();
        }
    }

    /**
     * Verifica se a tarefa agendada do Windows existe e cria se necessário
     */
    protected function ensureScheduledTaskExists(): void
    {
        $taskName = 'Laravel Scheduler - ParqueRadar';
        
        // Verificar se a tarefa já existe
        $output = [];
        $returnVar = 0;
        exec("schtasks /query /tn \"{$taskName}\" 2>&1", $output, $returnVar);
        
        if ($returnVar === 0) {
            // Tarefa já existe
            Log::info("Tarefa agendada '{$taskName}' já está configurada");
            return;
        }

        // Tentar criar a tarefa agendada
        try {
            $phpPath = $this->findPhpPath();
            if (!$phpPath) {
                Log::warning('PHP não encontrado no PATH. Tarefa agendada não pode ser criada automaticamente.');
                return;
            }

            $artisanPath = base_path('artisan');
            $command = sprintf(
                'schtasks /create /tn "%s" /tr "\"%s\" \"%s\" schedule:run" /sc minute /mo 1 /ru SYSTEM /f',
                $taskName,
                $phpPath,
                $artisanPath
            );

            exec($command . ' 2>&1', $output, $returnVar);

            if ($returnVar === 0) {
                Log::info("Tarefa agendada '{$taskName}' criada automaticamente com sucesso");
            } else {
                // Não falha silenciosamente, mas registra o erro
                $errorMessage = implode("\n", $output);
                if (str_contains($errorMessage, 'Acesso negado') || str_contains($errorMessage, 'Access is denied')) {
                    Log::warning("Não foi possível criar a tarefa agendada automaticamente. Execute como Administrador ou configure manualmente usando: setup-cron-job.ps1");
                } else {
                    Log::warning("Erro ao criar tarefa agendada: " . $errorMessage);
                }
            }
        } catch (\Exception $e) {
            Log::warning("Exceção ao tentar criar tarefa agendada: " . $e->getMessage());
        }
    }

    /**
     * Encontra o caminho do executável PHP
     */
    protected function findPhpPath(): ?string
    {
        // Tentar encontrar PHP no PATH
        $output = [];
        exec('where php 2>&1', $output, $returnVar);
        
        if ($returnVar === 0 && !empty($output)) {
            $phpPath = trim($output[0]);
            if (file_exists($phpPath)) {
                return $phpPath;
            }
        }

        // Tentar caminhos comuns do Laragon
        $commonPaths = [
            'C:\\laragon\\bin\\php\\php-8.3.26-Win32-vs16-x64\\php.exe',
            'C:\\laragon\\bin\\php\\php-8.2.0-Win32-vs16-x64\\php.exe',
            'C:\\laragon\\bin\\php\\php-8.1.0-Win32-vs16-x64\\php.exe',
            'C:\\laragon\\bin\\php\\php-8.0.0-Win32-vs16-x64\\php.exe',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
