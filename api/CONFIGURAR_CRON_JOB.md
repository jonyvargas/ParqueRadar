# Como Configurar o Cron Job no Windows

## ⚠️ IMPORTANTE: Execute como Administrador

Para configurar a tarefa agendada, você precisa executar um dos scripts abaixo **como Administrador**.

## Método 1: Script Batch (Mais Fácil) ⭐ RECOMENDADO

1. **Navegue até a pasta do projeto:**
   ```
   C:\laragon\www\ParqueRadar\api
   ```

2. **Clique com o botão direito** no arquivo `setup-cron-job.bat`

3. **Selecione "Executar como administrador"**

4. Siga as instruções na tela

## Método 2: Script PowerShell

1. **Abra o PowerShell como Administrador:**
   - Pressione `Win + X`
   - Selecione "Windows PowerShell (Admin)" ou "Terminal (Admin)"

2. **Navegue até a pasta:**
   ```powershell
   cd C:\laragon\www\ParqueRadar\api
   ```

3. **Execute o script:**
   ```powershell
   .\setup-cron-job.ps1
   ```

## Método 3: Comando Manual

Se os scripts não funcionarem, execute este comando no PowerShell **como Administrador**:

```powershell
schtasks /create /tn "Laravel Scheduler - ParqueRadar" /tr "\"C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64\php.exe\" \"C:\laragon\www\ParqueRadar\api\artisan\" schedule:run" /sc minute /mo 1 /ru SYSTEM /f
```

**Nota:** Ajuste o caminho do PHP se necessário. Para encontrar o caminho:
```powershell
(Get-Command php).Source
```

## Verificar se Funcionou

Após configurar, verifique se a tarefa foi criada:

```powershell
schtasks /query /tn "Laravel Scheduler - ParqueRadar"
```

Você deve ver informações sobre a tarefa agendada.

## Testar

1. **Verificar o schedule do Laravel:**
   ```bash
   cd C:\laragon\www\ParqueRadar\api
   php artisan schedule:list
   ```

2. **Testar manualmente:**
   ```bash
   php artisan monitoramentos:run
   ```

3. **Aguardar alguns minutos** e verificar se novos registros estão sendo criados automaticamente no monitoramento.

## Remover a Tarefa (se necessário)

Se precisar remover a tarefa agendada:

```powershell
schtasks /delete /tn "Laravel Scheduler - ParqueRadar" /f
```

## Problemas Comuns

### "Acesso negado"
- Certifique-se de executar como **Administrador**

### "PHP não encontrado"
- Verifique se o PHP está no PATH do sistema
- Ou use o caminho completo do PHP no comando

### Tarefa criada mas não executa
- Verifique os logs: `storage\logs\laravel.log`
- Verifique se o monitoramento está ativo e dentro do período configurado
- Teste manualmente: `php artisan monitoramentos:run`
