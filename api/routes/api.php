<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DestinoController;
use App\Http\Controllers\ParqueController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\EntityLiveController;
use App\Http\Controllers\MonitoramentoController;
use App\Http\Controllers\WhatsAppApiController;
use App\Http\Controllers\CronJobController;
use App\Http\Controllers\PlanejamentoController;
use App\Http\Controllers\ParceiroController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\FalhaController;

// Rota para obter o cookie CSRF (deve ser chamada antes do login)
// Esta rota é tratada automaticamente pelo Sanctum
// Não precisa definir manualmente, o Sanctum já cuida disso

// Rotas públicas de autenticação
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Rotas públicas de planos
Route::get('/planos', [\App\Http\Controllers\PlanController::class, 'index']);
Route::get('/planos/{id}', [\App\Http\Controllers\PlanController::class, 'show']);

// Rotas públicas de destinos
Route::get('/destinos-publicos', [\App\Http\Controllers\DestinoPublicController::class, 'index']);

// Rotas protegidas
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // Rotas de CRUD de usuários
    Route::apiResource('users', \App\Http\Controllers\UserController::class);
    Route::get('/users/{id}/subscription', [\App\Http\Controllers\UserController::class, 'subscription']);
    
    // Rotas de CRUD de destinos
    Route::apiResource('destinos', DestinoController::class);
    Route::post('/destinos/{id}/refresh', [DestinoController::class, 'refreshFromApi']);
    Route::post('/destinos/sync', [DestinoController::class, 'syncFromApi']);
    
    // Rotas de CRUD de parques
    Route::apiResource('parques', ParqueController::class);
    Route::get('/parques/destino/{destinoId}', [ParqueController::class, 'byDestino']);
    Route::post('/parques/destino/{destinoId}/sync', [ParqueController::class, 'syncFromDestino']);
    
    // Rotas de CRUD de parceiros
    Route::apiResource('parceiros', ParceiroController::class);
    
    // Rotas de informações da API
    Route::get('/parques/{id}/info', [ParqueController::class, 'getInfo']);
    Route::get('/parques/{id}/details', [ParqueController::class, 'getDetails']);
    Route::get('/parques/{id}/live', [ParqueController::class, 'getLive']);
    Route::get('/parques/{id}/schedule', [ParqueController::class, 'getSchedule']);
    Route::get('/parques/{id}/schedule/{year}/{month}', [ParqueController::class, 'getScheduleFiltered']);
    Route::get('/parques/{id}/schedule/upcoming', [ParqueController::class, 'getScheduleUpcoming']);
    
    // Rotas de CRUD de APIs
    Route::apiResource('apis', ApiController::class);

    // Rotas de API WhatsApp
    Route::get('/whatsapp-api', [WhatsAppApiController::class, 'index']);
    Route::post('/whatsapp-api', [WhatsAppApiController::class, 'store']);
    Route::put('/whatsapp-api/{id}', [WhatsAppApiController::class, 'update']);
    Route::delete('/whatsapp-api/{id}', [WhatsAppApiController::class, 'destroy']);
    Route::post('/whatsapp-api/test', [WhatsAppApiController::class, 'testMessage']);

    // Rotas para dados ao vivo de entidades (atrações, shows, etc.)
    Route::get('/entity/{entityId}/live', [EntityLiveController::class, 'show']);

    // Rotas de monitoramento
    Route::apiResource('monitoramentos', MonitoramentoController::class);
    Route::post('/monitoramentos/run-all', [MonitoramentoController::class, 'runAll']);
    Route::post('/monitoramentos/{monitoramento}/run', [MonitoramentoController::class, 'run']);
    Route::get('/monitoramentos/{monitoramento}/registros', [MonitoramentoController::class, 'registros']);
    Route::get('/monitoramentos/{monitoramento}/registros/count', [MonitoramentoController::class, 'countRegistros']);

    // Rotas de Alertas
    Route::apiResource('alertas', AlertaController::class);
    Route::post('/alertas/{id}/toggle', [AlertaController::class, 'toggle']);

    // Rotas de Falhas
    Route::get('/falhas', [FalhaController::class, 'index']);
    Route::get('/falhas/estatisticas', [FalhaController::class, 'estatisticas']);
    Route::get('/falhas/{id}', [FalhaController::class, 'show']);
    Route::put('/falhas/{id}/resolver', [FalhaController::class, 'marcarComoResolvida']);
    Route::delete('/falhas/{id}', [FalhaController::class, 'destroy']);

    // Rotas de Cron Job
    Route::prefix('cron-job')->group(function () {
        Route::get('/status', [CronJobController::class, 'status']);
        Route::get('/tasks', [CronJobController::class, 'listTasks']);
        Route::post('/start', [CronJobController::class, 'start']);
        Route::post('/stop', [CronJobController::class, 'stop']);
        Route::post('/enable', [CronJobController::class, 'enable']);
        Route::post('/force-run', [CronJobController::class, 'forceRun']);
        Route::get('/history', [CronJobController::class, 'history']);
    });

    // Rotas de Checkout e Assinaturas
    Route::post('/checkout/mercadopago', [\App\Http\Controllers\CheckoutController::class, 'checkout']);
    Route::get('/pedidos/{order}', [\App\Http\Controllers\CheckoutController::class, 'show']);
        Route::get('/minha-assinatura', [\App\Http\Controllers\SubscriptionController::class, 'show']);

        // Rotas de Notificações
        Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount']);
        Route::put('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
        Route::put('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy']);

        // Rotas de Favoritos
        Route::prefix('favorites')->group(function () {
            Route::get('/', [\App\Http\Controllers\FavoriteController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\FavoriteController::class, 'store']);
            Route::get('/check', [\App\Http\Controllers\FavoriteController::class, 'check']);
            Route::delete('/by-entity', [\App\Http\Controllers\FavoriteController::class, 'removeByEntityId']);
            Route::delete('/{id}', [\App\Http\Controllers\FavoriteController::class, 'destroy']);
        });

        // Rotas WaitMagic
        Route::prefix('waitmagic')->group(function () {
            Route::get('/sessions', [\App\Http\Controllers\WaitMagicController::class, 'sessions']);
            Route::post('/sessions', [\App\Http\Controllers\WaitMagicController::class, 'storeSession']);
            Route::get('/sessions/{id}', [\App\Http\Controllers\WaitMagicController::class, 'showSession']);
            Route::post('/sessions/{id}/start', [\App\Http\Controllers\WaitMagicController::class, 'startSession']);
            Route::post('/sessions/{id}/pause', [\App\Http\Controllers\WaitMagicController::class, 'pauseSession']);
            Route::post('/sessions/{id}/stop', [\App\Http\Controllers\WaitMagicController::class, 'stopSession']);
            Route::post('/sessions/{sessionId}/rules', [\App\Http\Controllers\WaitMagicController::class, 'storeRule']);
            Route::delete('/rules/{id}', [\App\Http\Controllers\WaitMagicController::class, 'destroyRule']);
            Route::get('/sessions/{sessionId}/attempts', [\App\Http\Controllers\WaitMagicController::class, 'attempts']);
            Route::get('/reservations', [\App\Http\Controllers\WaitMagicController::class, 'reservations']);
        });

        // Rotas de Filas do Usuário
        Route::prefix('queues')->group(function () {
            Route::get('/', [\App\Http\Controllers\UserQueueController::class, 'index']);
            Route::get('/check', [\App\Http\Controllers\UserQueueController::class, 'checkQueue']);
            Route::get('/active', [\App\Http\Controllers\UserQueueController::class, 'getAllActiveQueues']);
            Route::get('/count', [\App\Http\Controllers\UserQueueController::class, 'countUsersInQueue']);
            Route::post('/counts', [\App\Http\Controllers\UserQueueController::class, 'countUsersInQueues']);
            Route::post('/enter', [\App\Http\Controllers\UserQueueController::class, 'enterQueue']);
            Route::post('/{id}/abandon', [\App\Http\Controllers\UserQueueController::class, 'abandonQueue']);
            Route::post('/{id}/enter-attraction', [\App\Http\Controllers\UserQueueController::class, 'enterAttraction']);
        });

        // Rotas de Comentários
        Route::prefix('comments')->group(function () {
            Route::get('/', [\App\Http\Controllers\CommentController::class, 'index']);
            Route::post('/', [\App\Http\Controllers\CommentController::class, 'store']);
            Route::post('/{id}/like', [\App\Http\Controllers\CommentController::class, 'toggleLike']);
            Route::delete('/{id}', [\App\Http\Controllers\CommentController::class, 'destroy']);
        });

        // Rotas de Planejamento
        Route::apiResource('planejamentos', PlanejamentoController::class);

    // Rotas Admin - Planos
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::apiResource('planos', \App\Http\Controllers\Admin\PlanAdminController::class);
        Route::post('/pedidos/{order}/estornar', [\App\Http\Controllers\Admin\OrderAdminController::class, 'refund']);
        Route::get('/pedidos', [\App\Http\Controllers\Admin\OrderAdminController::class, 'index']);
        
        // Rotas Admin - Filas dos Usuários
        Route::get('/queues', [\App\Http\Controllers\Admin\UserQueueAdminController::class, 'index']);
        Route::get('/queues/{id}', [\App\Http\Controllers\Admin\UserQueueAdminController::class, 'show']);
        Route::delete('/queues/{id}', [\App\Http\Controllers\Admin\UserQueueAdminController::class, 'destroy']);
        
        // Rotas Admin - Perfis
        Route::apiResource('perfis', \App\Http\Controllers\PerfilController::class);
    });
});

// Webhook público (sem autenticação)
Route::post('/webhooks/mercadopago', [\App\Http\Controllers\WebhookController::class, 'handle']);
