@echo off
echo ========================================
echo Iniciando ParqueRadar - API e APP
echo ========================================
echo.

REM Verificar se o Laragon está rodando
echo Verificando servidor web...
timeout /t 2 /nobreak >nul

REM Iniciar API (Laravel)
echo.
echo [1/3] Iniciando API Laravel...
cd api
start "ParqueRadar API" cmd /k "php artisan serve --host=0.0.0.0 --port=8000"
cd ..

REM Aguardar um pouco para a API iniciar
timeout /t 3 /nobreak >nul

REM Iniciar APP (Quasar)
echo.
echo [2/3] Iniciando APP Quasar...
cd app
start "ParqueRadar APP" cmd /k "npm run dev"
cd ..

REM Aguardar um pouco
timeout /t 2 /nobreak >nul

REM Verificar e configurar Cron Job
echo.
echo [3/3] Verificando Cron Job...
cd api
php artisan schedule:list >nul 2>&1
if %errorlevel% equ 0 (
    echo Cron Job configurado e ativo!
) else (
    echo Aviso: Verifique se o Cron Job está configurado.
    echo Execute: cd api && setup-cron-job.ps1 (como Administrador)
)
cd ..

echo.
echo ========================================
echo Inicializacao concluida!
echo ========================================
echo.
echo API: http://localhost:8000
echo APP: http://localhost:9000
echo.
echo Pressione qualquer tecla para fechar esta janela...
pause >nul
