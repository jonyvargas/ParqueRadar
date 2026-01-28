# Script para criar tarefa agendada com elevação automática
# Este script pode ser chamado pelo sistema e solicitará elevação automaticamente

param(
    [switch]$Silent = $false
)

# Verificar se já está executando como administrador
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)

if (-not $isAdmin) {
    if (-not $Silent) {
        Write-Host "Solicitando privilégios de administrador..." -ForegroundColor Yellow
        
        # Re-executar o script com elevação
        $scriptPath = $MyInvocation.MyCommand.Path
        $arguments = "-ExecutionPolicy Bypass -NoProfile -File `"$scriptPath`" -Silent"
        
        try {
            $process = Start-Process powershell.exe -Verb RunAs -ArgumentList $arguments -Wait -PassThru
            exit $process.ExitCode
        } catch {
            Write-Host "ERRO: Não foi possível solicitar elevação: $_" -ForegroundColor Red
            exit 1
        }
    } else {
        Write-Host "ERRO: Privilégios de administrador são necessários" -ForegroundColor Red
        exit 1
    }
}

# Agora estamos executando como administrador
Write-Host "Criando tarefa agendada..." -ForegroundColor Green

# Encontrar o caminho do PHP
$phpPath = $null
try {
    $phpPath = (Get-Command php -ErrorAction SilentlyContinue).Source
} catch {
    # Tentar caminhos comuns do Laragon
    $commonPaths = @(
        "C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64\php.exe",
        "C:\laragon\bin\php\php-8.2.0-Win32-vs16-x64\php.exe",
        "C:\laragon\bin\php\php-8.1.0-Win32-vs16-x64\php.exe",
        "C:\laragon\bin\php\php-8.0.0-Win32-vs16-x64\php.exe"
    )
    
    foreach ($path in $commonPaths) {
        if (Test-Path $path) {
            $phpPath = $path
            break
        }
    }
}

if (-not $phpPath -or -not (Test-Path $phpPath)) {
    Write-Host "ERRO: PHP não encontrado" -ForegroundColor Red
    exit 1
}

Write-Host "PHP encontrado: $phpPath" -ForegroundColor Green

# Caminho do artisan
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$artisanPath = Join-Path $scriptDir "artisan"

if (-not (Test-Path $artisanPath)) {
    Write-Host "ERRO: Arquivo artisan não encontrado em: $artisanPath" -ForegroundColor Red
    exit 1
}

# Nome da tarefa
$taskName = "Laravel Scheduler - ParqueRadar"

# Verificar se a tarefa já existe
$existingTask = schtasks /query /tn $taskName 2>&1
if ($LASTEXITCODE -eq 0) {
    Write-Host "Tarefa já existe. Removendo..." -ForegroundColor Yellow
    schtasks /delete /tn $taskName /f | Out-Null
}

# Criar a tarefa agendada
Write-Host "Criando tarefa: $taskName" -ForegroundColor Yellow
$command = "schtasks /create /tn `"$taskName`" /tr `"`"$phpPath`" `"$artisanPath`" schedule:run`" /sc minute /mo 1 /ru SYSTEM /f"

$result = Invoke-Expression $command 2>&1

if ($LASTEXITCODE -eq 0) {
    Write-Host "Tarefa agendada criada com sucesso!" -ForegroundColor Green
    Write-Host "Nome: $taskName" -ForegroundColor Cyan
    Write-Host "Executa a cada: 1 minuto" -ForegroundColor Cyan
    exit 0
} else {
    Write-Host "ERRO ao criar tarefa agendada:" -ForegroundColor Red
    Write-Host $result -ForegroundColor Red
    exit 1
}
