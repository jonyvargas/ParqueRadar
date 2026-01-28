# Script para configurar o cron job do Laravel no Windows
# Execute este script como Administrador

Write-Host "Configurando tarefa agendada do Laravel Scheduler..." -ForegroundColor Yellow

# Encontrar o caminho do PHP
$phpPath = (Get-Command php).Source
if (-not $phpPath) {
    Write-Host "ERRO: PHP não encontrado no PATH. Certifique-se de que o PHP está instalado e no PATH." -ForegroundColor Red
    exit 1
}

Write-Host "PHP encontrado em: $phpPath" -ForegroundColor Green

# Caminho do projeto
$artisanPath = "C:\laragon\www\ParqueRadar\api\artisan"
$workingDir = "C:\laragon\www\ParqueRadar\api"

# Verificar se o arquivo artisan existe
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
Write-Host "Criando tarefa agendada..." -ForegroundColor Yellow
$result = schtasks /create /tn $taskName /tr "`"$phpPath`" `"$artisanPath`" schedule:run" /sc minute /mo 1 /ru SYSTEM /f

if ($LASTEXITCODE -eq 0) {
    Write-Host "`nTarefa agendada criada com sucesso!" -ForegroundColor Green
    Write-Host "Nome da tarefa: $taskName" -ForegroundColor Cyan
    Write-Host "Executa a cada: 1 minuto" -ForegroundColor Cyan
    Write-Host "`nPara verificar se está funcionando, execute:" -ForegroundColor Yellow
    Write-Host "  php artisan schedule:list" -ForegroundColor White
    Write-Host "`nPara testar manualmente, execute:" -ForegroundColor Yellow
    Write-Host "  php artisan monitoramentos:run" -ForegroundColor White
} else {
    Write-Host "`nERRO ao criar tarefa agendada. Certifique-se de executar como Administrador." -ForegroundColor Red
    Write-Host "`nVocê pode criar manualmente usando:" -ForegroundColor Yellow
    Write-Host "  schtasks /create /tn `"$taskName`" /tr `"`"$phpPath`" `"$artisanPath`" schedule:run`" /sc minute /mo 1 /ru SYSTEM /f" -ForegroundColor White
    exit 1
}
