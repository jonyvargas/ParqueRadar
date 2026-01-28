<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class CronJobController extends Controller
{
    /**
     * Obtém o status do cron job
     */
    public function status()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return response()->json([
                'success' => false,
                'message' => 'Cron job monitoring is only available on Windows',
            ], 400);
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';
        $exists = $this->taskExists($taskName);
        $isRunning = false;
        $lastRunTime = null;
        $nextRunTime = null;

        if ($exists) {
            $taskInfo = $this->getTaskInfo($taskName);
            $isRunning = $taskInfo['isRunning'] ?? false;
            $lastRunTime = $taskInfo['lastRunTime'] ?? null;
            $nextRunTime = $taskInfo['nextRunTime'] ?? null;
        }

        return response()->json([
            'success' => true,
            'exists' => $exists,
            'isRunning' => $isRunning,
            'lastRunTime' => $lastRunTime,
            'nextRunTime' => $nextRunTime,
            'taskName' => $taskName,
        ]);
    }

    /**
     * Lista todas as tarefas agendadas relacionadas
     */
    public function listTasks()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return response()->json([
                'success' => false,
                'message' => 'Task listing is only available on Windows',
            ], 400);
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';
        $tasks = [];

        if ($this->taskExists($taskName)) {
            $taskInfo = $this->getTaskInfo($taskName);
            $tasks[] = [
                'name' => $taskName,
                'status' => $taskInfo['status'] ?? 'Unknown',
                'lastRunTime' => $taskInfo['lastRunTime'] ?? null,
                'nextRunTime' => $taskInfo['nextRunTime'] ?? null,
                'isRunning' => $taskInfo['isRunning'] ?? false,
            ];
        }

        return response()->json([
            'success' => true,
            'tasks' => $tasks,
        ]);
    }

    /**
     * Inicia a tarefa agendada
     */
    public function start()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return response()->json([
                'success' => false,
                'message' => 'Task management is only available on Windows',
            ], 400);
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';

        if (!$this->taskExists($taskName)) {
            // Tentar criar a tarefa (pode solicitar elevação automaticamente)
            $created = $this->createTask();
            if (!$created) {
                // Verificar novamente após tentativa com elevação (dar mais tempo)
                sleep(2);
                if (!$this->taskExists($taskName)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tarefa não existe e não foi possível criá-la automaticamente. Um prompt UAC (elevação) pode ter aparecido - verifique se você aprovou. Se não apareceu, execute manualmente como Administrador: cd api && .\\setup-cron-job.ps1',
                        'elevation_attempted' => true,
                        'manual_command' => 'cd api && .\\setup-cron-job.ps1',
                    ], 400);
                }
            }
        }

        // Executar a tarefa imediatamente
        exec("schtasks /run /tn \"{$taskName}\" 2>&1", $output, $returnVar);

        if ($returnVar === 0) {
            Log::info("Tarefa agendada '{$taskName}' executada manualmente");
            return response()->json([
                'success' => true,
                'message' => 'Tarefa iniciada com sucesso',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao iniciar tarefa: ' . implode("\n", $output),
            ], 500);
        }
    }

    /**
     * Para a tarefa agendada (desabilita)
     */
    public function stop()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return response()->json([
                'success' => false,
                'message' => 'Task management is only available on Windows',
            ], 400);
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';

        if (!$this->taskExists($taskName)) {
            return response()->json([
                'success' => false,
                'message' => 'Tarefa não existe',
            ], 404);
        }

        // Desabilitar a tarefa
        exec("schtasks /change /tn \"{$taskName}\" /disable 2>&1", $output, $returnVar);

        if ($returnVar === 0) {
            Log::info("Tarefa agendada '{$taskName}' desabilitada");
            return response()->json([
                'success' => true,
                'message' => 'Tarefa desabilitada com sucesso',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao desabilitar tarefa: ' . implode("\n", $output),
            ], 500);
        }
    }

    /**
     * Habilita a tarefa agendada
     */
    public function enable()
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return response()->json([
                'success' => false,
                'message' => 'Task management is only available on Windows',
            ], 400);
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';

        if (!$this->taskExists($taskName)) {
            // Tentar criar a tarefa (pode solicitar elevação automaticamente)
            $created = $this->createTask();
            if (!$created) {
                // Verificar novamente após tentativa com elevação (dar mais tempo)
                sleep(2);
                if (!$this->taskExists($taskName)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tarefa não existe e não foi possível criá-la automaticamente. Um prompt UAC (elevação) pode ter aparecido - verifique se você aprovou. Se não apareceu, execute manualmente como Administrador: cd api && .\\setup-cron-job.ps1',
                        'elevation_attempted' => true,
                        'manual_command' => 'cd api && .\\setup-cron-job.ps1',
                    ], 400);
                }
            }
        } else {
            // Habilitar a tarefa
            exec("schtasks /change /tn \"{$taskName}\" /enable 2>&1", $output, $returnVar);

            if ($returnVar !== 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erro ao habilitar tarefa: ' . implode("\n", $output),
                ], 500);
            }
        }

        Log::info("Tarefa agendada '{$taskName}' habilitada");
        return response()->json([
            'success' => true,
            'message' => 'Tarefa habilitada com sucesso',
        ]);
    }

    /**
     * Força a execução do schedule:run
     */
    public function forceRun()
    {
        try {
            Artisan::call('schedule:run');
            $output = Artisan::output();

            Log::info('Schedule executado manualmente', [
                'output' => $output,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Schedule executado com sucesso',
                'output' => $output,
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao executar schedule manualmente', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao executar schedule: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtém o histórico de execuções (logs)
     */
    public function history(Request $request)
    {
        $limit = $request->input('limit', 50);
        $logFile = storage_path('logs/laravel.log');

        if (!File::exists($logFile)) {
            return response()->json([
                'success' => true,
                'history' => [],
                'message' => 'Arquivo de log não encontrado',
            ]);
        }

        $history = [];
        $lines = File::lines($logFile);
        $cronEntries = [];

        foreach ($lines as $line) {
            // Procurar por entradas relacionadas ao schedule/cron
            if (
                str_contains($line, 'schedule:run') ||
                str_contains($line, 'monitoramentos:run') ||
                str_contains($line, 'Tarefa agendada') ||
                str_contains($line, 'Verificando monitoramentos')
            ) {
                $cronEntries[] = $line;
            }
        }

        // Pegar as últimas N entradas
        $cronEntries = array_slice($cronEntries, -$limit);

        // Processar entradas
        foreach ($cronEntries as $entry) {
            // Extrair timestamp
            if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $entry, $matches)) {
                $timestamp = $matches[1];
                $history[] = [
                    'timestamp' => $timestamp,
                    'message' => $entry,
                    'type' => $this->getLogType($entry),
                ];
            }
        }

        // Reverter para mostrar as mais recentes primeiro
        $history = array_reverse($history);

        return response()->json([
            'success' => true,
            'history' => $history,
            'total' => count($history),
        ]);
    }

    /**
     * Verifica se a tarefa existe
     */
    private function taskExists(string $taskName): bool
    {
        exec("schtasks /query /tn \"{$taskName}\" 2>&1", $output, $returnVar);
        return $returnVar === 0;
    }

    /**
     * Obtém informações da tarefa
     */
    private function getTaskInfo(string $taskName): array
    {
        $info = [
            'status' => 'Unknown',
            'isRunning' => false,
            'lastRunTime' => null,
            'nextRunTime' => null,
        ];

        exec("schtasks /query /tn \"{$taskName}\" /fo LIST /v 2>&1", $output, $returnVar);

        if ($returnVar === 0) {
            $outputStr = implode("\n", $output);

            // Extrair status
            if (preg_match('/Status:\s*(.+)/i', $outputStr, $matches)) {
                $info['status'] = trim($matches[1]);
                $info['isRunning'] = stripos($info['status'], 'Running') !== false;
            }

            // Extrair última execução
            if (preg_match('/Last Run Time:\s*(.+)/i', $outputStr, $matches)) {
                $info['lastRunTime'] = trim($matches[1]);
            }

            // Extrair próxima execução
            if (preg_match('/Next Run Time:\s*(.+)/i', $outputStr, $matches)) {
                $info['nextRunTime'] = trim($matches[1]);
            }
        }

        return $info;
    }

    /**
     * Cria a tarefa agendada
     * Tenta primeiro criar diretamente, se falhar, tenta usar script com elevação
     */
    private function createTask(): bool
    {
        $phpPath = $this->findPhpPath();
        if (!$phpPath) {
            return false;
        }

        $taskName = 'Laravel Scheduler - ParqueRadar';
        $artisanPath = base_path('artisan');
        
        // Tentar criar diretamente primeiro
        $command = sprintf(
            'schtasks /create /tn "%s" /tr "\"%s\" \"%s\" schedule:run" /sc minute /mo 1 /ru SYSTEM /f',
            $taskName,
            $phpPath,
            $artisanPath
        );

        exec($command . ' 2>&1', $output, $returnVar);
        
        if ($returnVar === 0) {
            return true;
        }

        // Se falhou por falta de privilégios, tentar usar script PowerShell com elevação
        $errorMessage = implode("\n", $output);
        if (str_contains($errorMessage, 'Acesso negado') || str_contains($errorMessage, 'Access is denied')) {
            return $this->createTaskWithElevation();
        }

        return false;
    }

    /**
     * Tenta criar a tarefa usando script PowerShell com elevação automática
     */
    private function createTaskWithElevation(): bool
    {
        $scriptPath = base_path('create-scheduled-task.ps1');
        
        if (!file_exists($scriptPath)) {
            Log::warning('Script de elevação não encontrado: ' . $scriptPath);
            return false;
        }

        Log::info('Tentando criar tarefa com elevação automática', [
            'script' => $scriptPath,
        ]);

        // Executar script PowerShell que solicitará elevação automaticamente
        // O script se re-executa com elevação se necessário
        $command = sprintf(
            'powershell.exe -ExecutionPolicy Bypass -NoProfile -File "%s"',
            $scriptPath
        );

        // Executar e capturar output
        exec($command . ' 2>&1', $output, $returnVar);
        
        $outputStr = implode("\n", $output);
        Log::info('Resultado da execução do script de elevação', [
            'return_code' => $returnVar,
            'output' => $outputStr,
        ]);

        // Aguardar um pouco para a tarefa ser criada (o script pode ter solicitado UAC)
        sleep(3);
        
        // Verificar se a tarefa foi criada
        $exists = $this->taskExists('Laravel Scheduler - ParqueRadar');
        
        if ($exists) {
            Log::info('Tarefa criada com sucesso usando script de elevação');
        } else {
            Log::warning('Tarefa não foi criada após execução do script de elevação', [
                'output' => $outputStr,
            ]);
        }
        
        return $exists;
    }

    /**
     * Encontra o caminho do PHP
     */
    private function findPhpPath(): ?string
    {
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

    /**
     * Determina o tipo de log
     */
    private function getLogType(string $entry): string
    {
        if (str_contains($entry, 'ERROR') || str_contains($entry, 'Erro')) {
            return 'error';
        }
        if (str_contains($entry, 'WARNING') || str_contains($entry, 'Aviso')) {
            return 'warning';
        }
        if (str_contains($entry, 'INFO') || str_contains($entry, 'sucesso')) {
            return 'info';
        }
        return 'default';
    }
}
