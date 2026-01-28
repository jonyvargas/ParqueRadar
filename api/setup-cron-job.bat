@echo off
echo ========================================
echo Configurador de Tarefa Agendada Laravel
echo ========================================
echo.
echo Este script precisa ser executado como Administrador.
echo.
pause

echo.
echo Configurando tarefa agendada do Laravel Scheduler...
echo.

REM Encontrar o PHP
where php >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ERRO: PHP nao encontrado no PATH.
    echo Certifique-se de que o PHP esta instalado e no PATH.
    pause
    exit /b 1
)

REM Caminhos
set ARTISAN_PATH=C:\laragon\www\ParqueRadar\api\artisan
set WORKING_DIR=C:\laragon\www\ParqueRadar\api
set TASK_NAME=Laravel Scheduler - ParqueRadar

REM Verificar se o arquivo artisan existe
if not exist "%ARTISAN_PATH%" (
    echo ERRO: Arquivo artisan nao encontrado em: %ARTISAN_PATH%
    pause
    exit /b 1
)

REM Verificar se a tarefa ja existe e remover
schtasks /query /tn "%TASK_NAME%" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo Tarefa ja existe. Removendo...
    schtasks /delete /tn "%TASK_NAME%" /f >nul 2>&1
)

REM Criar a tarefa agendada
echo Criando tarefa agendada...
schtasks /create /tn "%TASK_NAME%" /tr "php \"%ARTISAN_PATH%\" schedule:run" /sc minute /mo 1 /ru SYSTEM /f

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo Tarefa agendada criada com sucesso!
    echo ========================================
    echo.
    echo Nome da tarefa: %TASK_NAME%
    echo Executa a cada: 1 minuto
    echo.
    echo Para verificar se esta funcionando, execute:
    echo   php artisan schedule:list
    echo.
    echo Para testar manualmente, execute:
    echo   php artisan monitoramentos:run
    echo.
) else (
    echo.
    echo ========================================
    echo ERRO ao criar tarefa agendada!
    echo ========================================
    echo.
    echo Certifique-se de executar este script como Administrador.
    echo Clique com o botao direito no arquivo e selecione
    echo "Executar como administrador".
    echo.
)

pause
