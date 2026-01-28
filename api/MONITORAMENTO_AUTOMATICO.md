# Execução Automática de Monitoramentos

O sistema de monitoramento agora executa automaticamente conforme o intervalo em segundos definido para cada monitoramento.

## Como Funciona

1. **Comando Artisan**: Foi criado o comando `monitoramentos:run` que verifica todos os monitoramentos ativos
2. **Agendamento**: O comando é executado automaticamente a cada minuto via Laravel Scheduler
3. **Lógica de Execução**: Para cada monitoramento, o sistema verifica:
   - Se está ativo
   - Se está dentro da janela de tempo (entre `inicio_em` e `fim_em`)
   - Se já passou o intervalo em segundos desde a última execução (`ultima_execucao_em`)

## Configuração do Cron Job

Para que a execução automática funcione, você precisa configurar o cron job do Laravel no servidor.

### No Windows (Laragon/WAMP/XAMPP)

#### Método 1: Script Automático (Recomendado)

Execute o script PowerShell como **Administrador**:

```powershell
# Abra o PowerShell como Administrador e execute:
cd C:\laragon\www\ParqueRadar\api
.\setup-cron-job.ps1
```

O script irá:
- Verificar se o PHP está no PATH
- Criar a tarefa agendada automaticamente
- Configurar para executar a cada minuto

#### Método 2: Manual via Agendador de Tarefas

1. Abra o **Agendador de Tarefas** do Windows (Task Scheduler)
2. Clique em **Criar Tarefa Básica** ou **Criar Tarefa**
3. Configure:
   - **Nome**: `Laravel Scheduler - ParqueRadar`
   - **Gatilho**: A cada 1 minuto
   - **Ação**: Iniciar um programa
   - **Programa/script**: Caminho completo do PHP (ex: `C:\laragon\bin\php\php-8.x.x\php.exe`)
   - **Adicionar argumentos**: `C:\laragon\www\ParqueRadar\api\artisan schedule:run`
   - **Iniciar em**: `C:\laragon\www\ParqueRadar\api`
   - **Executar como**: SYSTEM (ou sua conta de usuário)

#### Método 3: Comando PowerShell Manual

Execute como **Administrador**:

```powershell
$phpPath = (Get-Command php).Source
schtasks /create /tn "Laravel Scheduler - ParqueRadar" /tr "`"$phpPath`" `"C:\laragon\www\ParqueRadar\api\artisan`" schedule:run" /sc minute /mo 1 /ru SYSTEM /f
```

#### Verificar se a Tarefa Está Configurada

```powershell
schtasks /query /tn "Laravel Scheduler - ParqueRadar"
```

### No Linux/Unix

Adicione a seguinte linha ao crontab (`crontab -e`):

```bash
* * * * * cd /caminho/para/api && php artisan schedule:run >> /dev/null 2>&1
```

## Testando Manualmente

Você pode testar o comando manualmente executando:

```bash
php artisan monitoramentos:run
```

Isso mostrará quais monitoramentos foram executados, pulados ou tiveram erros.

## Verificação

Para verificar se está funcionando:

1. Crie um monitoramento com intervalo de 60 segundos (1 minuto)
2. Aguarde alguns minutos
3. Verifique a aba "Histórico" do monitoramento - você deve ver novos registros sendo criados automaticamente
4. Verifique o campo `ultima_execucao_em` na tabela `monitoramentos` - ele deve ser atualizado a cada execução

## Logs

Os erros são registrados no log do Laravel (`storage/logs/laravel.log`).

## Troubleshooting

### A tarefa não está executando automaticamente

1. **Verifique se a tarefa está criada no Windows:**
   ```powershell
   schtasks /query /tn "Laravel Scheduler - ParqueRadar"
   ```

2. **Verifique se o schedule está configurado:**
   ```bash
   php artisan schedule:list
   ```
   Deve mostrar: `* * * * *  php artisan monitoramentos:run`

3. **Teste o comando manualmente:**
   ```bash
   php artisan monitoramentos:run
   ```
   Se funcionar manualmente, o problema é apenas na tarefa agendada do Windows.

4. **Verifique os logs do Windows:**
   - Abra o **Visualizador de Eventos** (Event Viewer)
   - Navegue até: **Logs do Windows > Aplicativo**
   - Procure por erros relacionados à tarefa agendada

5. **Verifique se o PHP está no PATH:**
   ```powershell
   php -v
   ```
   Se não funcionar, adicione o PHP ao PATH ou use o caminho completo no comando da tarefa.

6. **Verifique permissões:**
   - A tarefa deve ser executada como SYSTEM ou com uma conta que tenha permissões
   - Verifique se o diretório do projeto tem permissões de leitura/escrita

### A tarefa executa mas não processa monitoramentos

1. **Verifique se há monitoramentos ativos:**
   ```bash
   php artisan tinker
   ```
   Depois execute:
   ```php
   \App\Models\Monitoramento::where('ativo', true)->count();
   ```

2. **Verifique se os monitoramentos estão dentro da janela de tempo:**
   - Verifique os campos `inicio_em` e `fim_em`
   - Verifique se `ultima_execucao_em` e `intervalo_segundos` estão corretos

3. **Verifique os logs do Laravel:**
   ```bash
   tail -f storage/logs/laravel.log
   ```
