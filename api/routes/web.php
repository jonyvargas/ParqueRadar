<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Páginas públicas de planos
Route::get('/planos', function () {
    return view('planos');
})->name('planos');

// Páginas de checkout
Route::get('/checkout/{order_id}', function ($order_id) {
    return view('checkout', ['order_id' => $order_id]);
})->name('checkout');

// Páginas de resultado do pagamento
Route::get('/pagamento/sucesso', function () {
    return view('pagamento.sucesso');
})->name('pagamento.sucesso');

Route::get('/pagamento/pendente', function () {
    return view('pagamento.pendente');
})->name('pagamento.pendente');

Route::get('/pagamento/erro', function () {
    return view('pagamento.erro');
})->name('pagamento.erro');

// Páginas protegidas
Route::middleware('auth')->group(function () {
    Route::get('/minha-assinatura', function () {
        return view('minha-assinatura');
    })->name('minha-assinatura');

    // WaitMagic Pages
    Route::get('/waitmagic', [\App\Http\Controllers\WaitMagicSessionController::class, 'index'])->name('waitmagic.index');
    Route::get('/waitmagic/sessions/create', [\App\Http\Controllers\WaitMagicSessionController::class, 'create'])->name('waitmagic.sessions.create');
    Route::get('/waitmagic/sessions/{id}', [\App\Http\Controllers\WaitMagicSessionController::class, 'show'])->name('waitmagic.sessions.show');
});

// A rota /sanctum/csrf-cookie é fornecida automaticamente pelo Sanctum
// Não precisa definir manualmente

