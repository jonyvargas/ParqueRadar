# Script de build para Hostinger (PowerShell)
# Este script é executado a partir da raiz do repositório

Write-Host "🚀 Iniciando build para Hostinger..." -ForegroundColor Cyan
Write-Host "📁 Diretório atual: $(Get-Location)" -ForegroundColor Yellow

# Entrar no diretório app
Set-Location app

if (-not (Test-Path .)) {
    Write-Host "❌ Erro: Diretório 'app' não encontrado!" -ForegroundColor Red
    exit 1
}

Write-Host "📦 Instalando dependências..." -ForegroundColor Yellow
npm install

Write-Host "🔨 Executando build..." -ForegroundColor Yellow
npm run build

Write-Host "✅ Build concluído!" -ForegroundColor Green
Write-Host "📂 Arquivos gerados em: app/dist/spa" -ForegroundColor Cyan
