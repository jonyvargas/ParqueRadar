@echo off
REM Script para build do app Quasar a partir do diretório api (Windows)

cd /d "%~dp0..\app"
if errorlevel 1 exit /b 1

call npm install
if errorlevel 1 exit /b 1

call npm run build
if errorlevel 1 exit /b 1
