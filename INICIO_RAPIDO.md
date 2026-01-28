# 🚀 Início Rápido - ParqueRadar

## Iniciar Tudo Automaticamente

### Opção 1: Script PowerShell (Recomendado) ⭐

Execute no PowerShell:

```powershell
.\start-all.ps1
```

### Opção 2: Script Batch

Execute o arquivo:

```
start-all.bat
```

### Opção 3: Manual

1. **Iniciar API:**
   ```bash
   cd api
   php artisan serve
   ```

2. **Iniciar APP (em outro terminal):**
   ```bash
   cd app
   npm run dev
   ```

## O que acontece automaticamente?

### ✅ Ao iniciar a API (Laravel)

O `AppServiceProvider` verifica automaticamente se a tarefa agendada do Windows existe e tenta criá-la se necessário.

- ✅ Se a tarefa já existe: apenas registra no log
- ✅ Se a tarefa não existe: tenta criar automaticamente
- ⚠️ Se não tiver privilégios de Administrador: registra aviso no log

### ✅ Scripts de Inicialização

Os scripts `start-all.bat` e `start-all.ps1` fazem:

1. **Iniciam a API Laravel** na porta 8000
2. **Iniciam o APP Quasar** na porta 9000
3. **Verificam o Cron Job** e tentam criar se não existir

## Verificar se está funcionando

### Verificar Cron Job

```powershell
# Verificar se a tarefa existe
schtasks /query /tn "Laravel Scheduler - ParqueRadar"

# Verificar schedule do Laravel
cd api
php artisan schedule:list

# Testar manualmente
php artisan monitoramentos:run
```

### Verificar Serviços

- **API:** http://localhost:8000
- **APP:** http://localhost:9000

## Logs

Os logs da inicialização automática do cron job ficam em:
```
api/storage/logs/laravel.log
```

Procure por mensagens como:
- `"Tarefa agendada 'Laravel Scheduler - ParqueRadar' criada automaticamente com sucesso"`
- `"Tarefa agendada 'Laravel Scheduler - ParqueRadar' já está configurada"`

## Notas Importantes

⚠️ **Privilégios de Administrador:**
- Se a criação automática falhar por falta de privilégios, você verá um aviso no log
- Nesse caso, execute manualmente como Administrador:
  ```powershell
  cd api
  .\setup-cron-job.ps1
  ```

✅ **Funcionamento:**
- A verificação acontece toda vez que a API inicia
- Se a tarefa já existir, não tenta criar novamente
- O cron job executa `monitoramentos:run` a cada minuto automaticamente
