#!/bin/bash
# Script para build do app Quasar a partir do diretório api

cd "$(dirname "$0")/../app" || exit 1
npm install
npm run build
