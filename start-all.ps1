# Script para iniciar API, APP e verificar Cron Job
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Iniciando ParqueRadar - API e APP" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Verificar se estamos no diretório correto
$rootPath = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $rootPath

# Função para verificar se uma porta está em uso
function Test-Port {
    param([int]$Port)
    $connection = Test-NetConnection -ComputerName localhost -Port $Port -WarningAction SilentlyContinue
    return $connection.TcpTestSucceeded
}

# 1. Iniciar API Laravel
Write-Host "[1/3] Iniciando API Laravel..." -ForegroundColor Yellow
$apiPath = Join-Path $rootPath "api"
if (Test-Path $apiPath) {
    Set-Location $apiPath
    
    # Verificar se a porta 8000 está em uso
    if (Test-Port -Port 8000) {
        Write-Host "  Porta 8000 já está em uso. A API pode já estar rodando." -ForegroundColor Yellow
    } else {
        Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$apiPath'; php artisan serve --host=0.0.0.0 --port=8000" -WindowStyle Normal
        Write-Host "  API iniciada em http://localhost:8000" -ForegroundColor Green
        Start-Sleep -Seconds 2
    }
} else {
    Write-Host "  ERRO: Pasta 'api' não encontrada!" -ForegroundColor Red
}

Set-Location $rootPath

# 2. Iniciar APP Quasar
Write-Host ""
Write-Host "[2/3] Iniciando APP Quasar..." -ForegroundColor Yellow
$appPath = Join-Path $rootPath "app"
if (Test-Path $appPath) {
    Set-Location $appPath
    
    # Verificar se a porta 9000 está em uso
    if (Test-Port -Port 9000) {
        Write-Host "  Porta 9000 já está em uso. O APP pode já estar rodando." -ForegroundColor Yellow
    } else {
        Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$appPath'; npm run dev" -WindowStyle Normal
        Write-Host "  APP iniciado em http://localhost:9000" -ForegroundColor Green
        Start-Sleep -Seconds 2
    }
} else {
    Write-Host "  ERRO: Pasta 'app' não encontrada!" -ForegroundColor Red
}

Set-Location $rootPath

# 3. Verificar Cron Job
Write-Host ""
Write-Host "[3/3] Verificando Cron Job..." -ForegroundColor Yellow
Set-Location $apiPath

$taskName = "Laravel Scheduler - ParqueRadar"
$taskExists = schtasks /query /tn $taskName 2>&1
if ($LASTEXITCODE -eq 0) {
    Write-Host "  Cron Job está configurado e ativo!" -ForegroundColor Green
} else {
    Write-Host "  Aviso: Cron Job não está configurado." -ForegroundColor Yellow
    Write-Host "  Execute como Administrador: .\setup-cron-job.ps1" -ForegroundColor Yellow
    
    # Tentar criar automaticamente (pode falhar se não for admin)
    Write-Host "  Tentando criar automaticamente..." -ForegroundColor Yellow
    $phpPath = (Get-Command php -ErrorAction SilentlyContinue).Source
    if ($phpPath) {
        $artisanPath = Join-Path $apiPath "artisan"
        $result = schtasks /create /tn $taskName /tr "`"$phpPath`" `"$artisanPath`" schedule:run" /sc minute /mo 1 /ru SYSTEM /f 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  Cron Job criado automaticamente com sucesso!" -ForegroundColor Green
        } else {
            Write-Host "  Não foi possível criar automaticamente (requer privilégios de Administrador)" -ForegroundColor Yellow
        }
    } else {
        Write-Host "  PHP não encontrado no PATH" -ForegroundColor Yellow
    }
}

Set-Location $rootPath

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Inicialização concluída!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "API: http://localhost:8000" -ForegroundColor Cyan
Write-Host "APP: http://localhost:9000" -ForegroundColor Cyan
Write-Host ""
Write-Host "Pressione qualquer tecla para fechar..." -ForegroundColor Yellow
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
