#!/bin/bash
# Script de build para Hostinger
# Este script é executado a partir da raiz do repositório

echo "🚀 Iniciando build para Hostinger..."
echo "📁 Diretório atual: $(pwd)"

# Entrar no diretório app
cd app || exit 1

echo "📦 Instalando dependências..."
npm install

echo "🔨 Executando build..."
npm run build

echo "✅ Build concluído!"
echo "📂 Arquivos gerados em: app/dist/spa"
