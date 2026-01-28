# Diagnóstico do Cron Job - Monitoramentos Automáticos

## Problemas Identificados e Soluções

### ✅ Problema 1: Cálculo de Diferença de Tempo (RESOLVIDO)

**Problema:**
O método `diffInSeconds()` estava retornando valores negativos, causando falha na verificação do intervalo de execução.

**Causa:**
Problema com timezone ao usar `diffInSeconds()` do Carbon.

**Solução:**
Alterado para usar cálculo direto de timestamp:
```php
$segundosDesdeUltimaExecucao = $now->timestamp - $ultimaExecucao->timestamp;
```

**Arquivo corrigido:**
- `api/app/Console/Commands/RunMonitoramentosCommand.php`

### ⚠️ Problema 2: Tarefa Agendada do Windows Não Configurada

**Status:** NÃO RESOLVIDO - Requer ação do usuário

**Problema:**
A tarefa agendada do Windows não existe, então o `schedule:run` nunca é executado automaticamente.

**Verificação:**
```powershell
schtasks /query /tn "Laravel Scheduler - ParqueRadar"
# Resultado: ERRO: O sistema não pode encontrar o arquivo especificado.
```

**Solução:**
Execute o script de configuração como **Administrador**:

```powershell
# Abra PowerShell como Administrador
cd C:\laragon\www\ParqueRadar\api
.\setup-cron-job.ps1
```

Ou configure manualmente via Agendador de Tarefas do Windows.

## Como Funciona Agora

1. **Comando `monitoramentos:run`**: Verifica todos os monitoramentos ativos
2. **Verificações realizadas:**
   - Monitoramento está ativo (`ativo = true`)
   - Está dentro da janela de tempo (`inicio_em` <= agora <= `fim_em`)
   - Já passou o intervalo necessário desde a última execução
3. **Execução**: Se todas as condições forem atendidas, executa a coleta

## Teste Manual

Para testar manualmente:
```bash
cd C:\laragon\www\ParqueRadar\api
php artisan monitoramentos:run
```

## Próximos Passos

1. ✅ Corrigir cálculo de diferença de tempo
2. ⚠️ **Configurar tarefa agendada do Windows** (execute `setup-cron-job.ps1` como Administrador)
3. Verificar se a tarefa está executando após configuração
4. Monitorar logs para garantir execução automática

## Verificação Pós-Configuração

Após configurar a tarefa agendada:

```powershell
# Verificar se a tarefa foi criada
schtasks /query /tn "Laravel Scheduler - ParqueRadar"

# Verificar o schedule do Laravel
cd C:\laragon\www\ParqueRadar\api
php artisan schedule:list

# Verificar execuções recentes nos logs
Get-Content storage\logs\laravel.log -Tail 100 | Select-String "monitoramento"
```
