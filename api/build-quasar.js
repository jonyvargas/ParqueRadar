#!/usr/bin/env node
/**
 * Script para build do app Quasar a partir do diretório api
 * Este script é executado quando npm run build é chamado no diretório api
 */

import { execSync } from 'child_process';
import path from 'path';
import fs from 'fs';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Caminho para o diretório app (um nível acima de api)
const appDir = path.join(__dirname, '..', 'app');

console.log('🚀 Iniciando build do app Quasar...');
console.log('📁 Diretório app:', appDir);

// Verificar se o diretório app existe
if (!fs.existsSync(appDir)) {
  console.error('❌ Erro: Diretório app não encontrado em:', appDir);
  process.exit(1);
}

// Verificar se package.json existe no app
const appPackageJson = path.join(appDir, 'package.json');
if (!fs.existsSync(appPackageJson)) {
  console.error('❌ Erro: package.json não encontrado em:', appPackageJson);
  process.exit(1);
}

try {
  // Mudar para o diretório app
  process.chdir(appDir);
  console.log('✅ Mudou para o diretório:', process.cwd());

  // Instalar dependências
  console.log('📦 Instalando dependências...');
  execSync('npm install', { stdio: 'inherit' });

  // Executar build
  console.log('🔨 Executando build do Quasar...');
  execSync('npm run build', { stdio: 'inherit' });

  console.log('✅ Build concluído com sucesso!');
  console.log('📂 Arquivos gerados em: app/dist/spa');
} catch (error) {
  console.error('❌ Erro durante o build:', error.message);
  process.exit(1);
}
