# Sistema de Planos, Checkout e Assinaturas - Mercado Pago

## 📋 Arquivos Criados

### Migrations
- ✅ `database/migrations/2026_01_19_202438_create_plans_table.php`
- ✅ `database/migrations/2026_01_19_202445_create_orders_table.php`
- ✅ `database/migrations/2026_01_19_202451_create_payments_table.php`
- ✅ `database/migrations/2026_01_19_202458_create_subscriptions_table.php`
- ✅ `database/migrations/2026_01_19_202506_create_webhook_events_table.php`
- ✅ `database/migrations/2026_01_19_202513_add_is_admin_to_users_table.php`

### Models
- ✅ `app/Models/Plan.php`
- ✅ `app/Models/Order.php`
- ✅ `app/Models/Payment.php`
- ✅ `app/Models/Subscription.php`
- ✅ `app/Models/WebhookEvent.php`
- ✅ `app/Models/User.php` (atualizado)

### Services
- ✅ `app/Services/MercadoPagoService.php`

### Controllers
- ✅ `app/Http/Controllers/CheckoutController.php`
- ✅ `app/Http/Controllers/WebhookController.php`
- ✅ `app/Http/Controllers/PlanController.php`
- ✅ `app/Http/Controllers/SubscriptionController.php`
- ✅ `app/Http/Controllers/Admin/PlanAdminController.php`
- ✅ `app/Http/Controllers/Admin/OrderAdminController.php`

### Form Requests
- ✅ `app/Http/Requests/Admin/StorePlanRequest.php`
- ✅ `app/Http/Requests/Admin/UpdatePlanRequest.php`

### Policies
- ✅ `app/Policies/PlanPolicy.php`

### Middleware
- ✅ `app/Http/Middleware/EnsureUserIsAdmin.php`

### Commands
- ✅ `app/Console/Commands/ExpireOrdersCommand.php`

### Seeders
- ✅ `database/seeders/PlanSeeder.php`

### Views
- ✅ `resources/views/planos.blade.php`
- ✅ `resources/views/pagamento/sucesso.blade.php`
- ✅ `resources/views/pagamento/pendente.blade.php`
- ✅ `resources/views/pagamento/erro.blade.php`
- ✅ `resources/views/minha-assinatura.blade.php`

### Configurações
- ✅ `config/logging.php` (canal mercadopago adicionado)
- ✅ `config/services.php` (mercadopago config adicionado)
- ✅ `bootstrap/app.php` (middleware admin registrado)
- ✅ `routes/api.php` (rotas API adicionadas)
- ✅ `routes/web.php` (rotas web adicionadas)
- ✅ `routes/console.php` (agendamento command adicionado)

## 🚀 Instruções de Instalação

### 1. Adicionar Variáveis de Ambiente

Adicione ao `.env`:

```env
# Mercado Pago
MP_ACCESS_TOKEN=SEU_ACCESS_TOKEN_AQUI
MP_WEBHOOK_SECRET=SEU_WEBHOOK_SECRET_AQUI
MP_WEBHOOK_URL=${APP_URL}/api/webhooks/mercadopago
MP_SUCCESS_URL=${APP_URL}/pagamento/sucesso
MP_FAILURE_URL=${APP_URL}/pagamento/erro
MP_PENDING_URL=${APP_URL}/pagamento/pendente
MP_PROVIDER=mercadopago
APP_TIMEZONE=America/Sao_Paulo
```

### 2. Executar Migrations

```bash
php artisan migrate
```

### 3. Popular Planos

```bash
php artisan db:seed --class=PlanSeeder
```

### 4. Criar Usuário Admin

```bash
php artisan tinker
```

```php
$user = \App\Models\User::find(1); // ou criar novo
$user->is_admin = true;
$user->save();
```

### 5. Configurar Agendamento

O comando `orders:expire` já está agendado em `routes/console.php` para executar a cada 5 minutos.

Execute o scheduler:

```bash
php artisan schedule:run
```

Ou configure no cron/scheduler do sistema.

## 📚 Rotas

### Públicas (API)
- `GET /api/planos` - Listar planos ativos
- `GET /api/planos/{id}` - Detalhes do plano
- `POST /api/webhooks/mercadopago` - Webhook do Mercado Pago

### Protegidas (API) - Auth Required
- `POST /api/checkout/mercadopago` - Criar checkout
- `GET /api/pedidos/{order}` - Visualizar pedido
- `GET /api/minha-assinatura` - Minha assinatura ativa

### Admin (API) - Auth + Admin Required
- `GET /api/admin/planos` - Listar todos os planos
- `POST /api/admin/planos` - Criar plano
- `GET /api/admin/planos/{id}` - Ver plano
- `PUT /api/admin/planos/{id}` - Atualizar plano
- `DELETE /api/admin/planos/{id}` - Deletar plano
- `GET /api/admin/pedidos` - Listar pedidos
- `POST /api/admin/pedidos/{order}/estornar` - Estornar pedido

### Web (Páginas)
- `GET /planos` - Página de planos
- `GET /checkout/{order_id}` - Página de checkout
- `GET /pagamento/sucesso` - Página de sucesso
- `GET /pagamento/pendente` - Página pendente
- `GET /pagamento/erro` - Página de erro
- `GET /minha-assinatura` - Minha assinatura (protegida)

## 🔧 Funcionalidades Implementadas

✅ Sistema completo de planos com UUID nativo PostgreSQL  
✅ Checkout Mercado Pago (PIX + Cartão + outras opções)  
✅ Webhook para confirmação automática  
✅ Auditoria completa em `webhook_events`  
✅ Sistema de assinaturas com expiração automática  
✅ Expiração automática de pedidos não pagos (30 min)  
✅ Estorno de pedidos (admin)  
✅ Logs dedicados em `storage/logs/mercadopago.log`  
✅ DB::transaction com lock FOR UPDATE  
✅ Form Requests e Policies  
✅ Seeders com planos pré-configurados  
✅ Views Blade simples e funcionais  
✅ Middleware de admin  
✅ Agendamento de comandos  

## 📝 Notas Importantes

1. **UUID**: Todas as tabelas usam UUID nativo do PostgreSQL. A extensão `uuid-ossp` é criada automaticamente nas migrations.

2. **Webhook**: O webhook sempre retorna 200 para evitar reenvio do Mercado Pago, mas erros são registrados em `webhook_events`.

3. **Idempotência**: O sistema verifica se um pedido já está pago antes de processar novamente o webhook.

4. **Expiração**: Pedidos expiram em 30 minutos se não forem pagos. O comando `orders:expire` roda a cada 5 minutos.

5. **Moeda**: Os valores são armazenados em centavos (inteiro) para precisão.

6. **Logs**: Todos os eventos do Mercado Pago são logados em `storage/logs/mercadopago.log`.

## ✅ Próximos Passos

1. Executar migrations e seeders
2. Configurar credenciais do Mercado Pago no `.env`
3. Testar checkout em sandbox
4. Configurar webhook URL no painel do Mercado Pago
5. Testar webhook em produção

Sistema pronto para uso! 🎉
