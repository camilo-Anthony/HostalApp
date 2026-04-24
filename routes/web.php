<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\StayController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

// --- Auth (público) ---
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware(['guest', 'throttle:5,15']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// --- Rutas protegidas ---
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Document Search (DNI/RUC Proxy) - Limitado a 30 por minuto
    Route::get('/search-document/{type}/{number}', [\App\Http\Controllers\DocumentSearchController::class, 'search'])->name('document.search')->middleware('throttle:30,1');

    // Habitaciones
    Route::get('/api/rooms/availability', [RoomController::class, 'availability'])->name('api.rooms.availability');
    Route::resource('rooms', RoomController::class)->except(['show']);
    Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.status');
    Route::post('/rooms/{room}/maintenance', [RoomController::class, 'storeMaintenance'])->name('rooms.maintenance.store');
    Route::delete('/rooms/{room}/maintenance/{maintenance}', [RoomController::class, 'destroyMaintenance'])->name('rooms.maintenance.destroy');

    // Estadías
    Route::get('/stays', [StayController::class, 'index'])->name('stays.index');
    Route::get('/stays/create', [StayController::class, 'create'])->name('stays.create');
    Route::post('/stays', [StayController::class, 'store'])->name('stays.store');
    Route::get('/stays/history', [StayController::class, 'history'])->name('stays.history');
    Route::get('/stays/{stay}', [StayController::class, 'show'])->name('stays.show');
    Route::post('/stays/{stay}/extend', [StayController::class, 'extend'])->name('stays.extend');
    Route::post('/stays/{stay}/payment', [StayController::class, 'addPayment'])->name('stays.payment');
    Route::post('/stays/{stay}/checkout', [StayController::class, 'checkout'])->name('stays.checkout');
    Route::get('/stays/group/{group}', [StayController::class, 'showGroup'])->name('stays.group-show');
    Route::post('/stays/group/{group}/payment', [StayController::class, 'groupPayment'])->name('stays.group-payment');
    Route::post('/stays/group/{group}/extend', [StayController::class, 'groupExtend'])->name('stays.group-extend');
    Route::post('/stays/group/{group}/checkout', [StayController::class, 'groupCheckout'])->name('stays.group-checkout');

    // API: Lógica de Día Operativo (SSOT) — el frontend solo consume, nunca calcula
    Route::get('/api/stays/calculate-nights', [StayController::class, 'apiCalculateNights'])->name('api.stays.calculate-nights');
    Route::get('/api/stays/suggest-checkout', [StayController::class, 'apiSuggestCheckout'])->name('api.stays.suggest-checkout');

    // Reservas
    Route::get('/reservations/calendar', [ReservationController::class, 'calendar'])->name('reservations.calendar');
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservations/group/{group}', [ReservationController::class, 'showGroup'])->name('reservations.group-show');
    Route::prefix('reservations')->group(function () {
        Route::post('group/{group}/shift-dates', [ReservationController::class, 'groupShiftDates'])->name('reservations.group-shift-dates');
        Route::post('group/{group}/add-room', [ReservationController::class, 'groupAddRoom'])->name('reservations.group-add-room');
        Route::post('group/{group}/payment', [ReservationController::class, 'groupPayment'])->name('reservations.group-payment');
        Route::post('group/{group}/convert', [ReservationController::class, 'groupConvert'])->name('reservations.group-convert');
        Route::post('group/{group}/cancel', [ReservationController::class, 'groupCancel'])->name('reservations.group-cancel');
    });
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::put('/reservations/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');
    Route::post('/reservations/{reservation}/payment', [ReservationController::class, 'addPayment'])->name('reservations.payment');
    Route::delete('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{reservation}/convert', [ReservationController::class, 'convertToStay'])->name('reservations.convert');

    // API: Sugerencia de checkout para reservas (SSOT)
    Route::get('/api/reservations/suggest-checkout', [\App\Http\Controllers\ReservationController::class, 'apiSuggestCheckout'])->name('api.reservations.suggest-checkout');

    // Caja Diaria
    Route::get('/cash-register', [\App\Http\Controllers\CashRegisterController::class, 'index'])->name('cash-register.index');
    Route::post('/cash-register/open', [\App\Http\Controllers\CashRegisterController::class, 'open'])->name('cash-register.open');
    Route::post('/cash-register/close', [\App\Http\Controllers\CashRegisterController::class, 'close'])->name('cash-register.close');
    Route::get('/cash-register/history', [\App\Http\Controllers\CashRegisterController::class, 'history'])->name('cash-register.history');
    Route::get('/cash-register/{cashRegister}/report', [\App\Http\Controllers\CashRegisterController::class, 'report'])->name('cash-register.report');
    Route::get('/cash-register/{cashRegister}', [\App\Http\Controllers\CashRegisterController::class, 'show'])->name('cash-register.show');


    // Tienda: Productos
    Route::get('/products', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [\App\Http\Controllers\ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [\App\Http\Controllers\ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{product}/toggle', [\App\Http\Controllers\ProductController::class, 'toggleActive'])->name('products.toggle');

    // Tienda: Ventas
    Route::get('/sales', [\App\Http\Controllers\SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [\App\Http\Controllers\SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [\App\Http\Controllers\SaleController::class, 'store'])->name('sales.store');

    // Comprobantes
    Route::get('/receipts', [\App\Http\Controllers\ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/receipts/create', [\App\Http\Controllers\ReceiptController::class, 'create'])->name('receipts.create');
    Route::post('/receipts', [\App\Http\Controllers\ReceiptController::class, 'store'])->name('receipts.store');
    Route::get('/receipts/{receipt}', [\App\Http\Controllers\ReceiptController::class, 'show'])->name('receipts.show');

    // Alertas
    Route::get('/alerts', [\App\Http\Controllers\AlertController::class, 'index'])->name('alerts.index');
    Route::patch('/alerts/{alert}/attend', [\App\Http\Controllers\AlertController::class, 'attend'])->name('alerts.attend');
    Route::patch('/alerts/{alert}/dismiss', [\App\Http\Controllers\AlertController::class, 'dismiss'])->name('alerts.dismiss');

    // Solo admin
    Route::middleware('role:admin')->group(function () {
        // Usuarios
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        // Configuración
        Route::get('/settings/business', [SettingController::class, 'business'])->name('settings.business');
        Route::get('/settings/operations', [SettingController::class, 'operations'])->name('settings.operations');
        Route::get('/settings/integrations', [SettingController::class, 'integrations'])->name('settings.integrations');
        Route::patch('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
        Route::delete('/settings/logo', [\App\Http\Controllers\SettingController::class, 'removeLogo'])->name('settings.remove-logo');
        Route::post('/settings/room-types', [SettingController::class, 'addRoomType'])->name('settings.room-types.add');
        Route::delete('/settings/room-types', [SettingController::class, 'removeRoomType'])->name('settings.room-types.remove');
        Route::patch('/settings/api-token', [\App\Http\Controllers\SettingController::class, 'generateApiToken'])->name('settings.regenerate-token');

        // Auditoría
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        

        // Anular Comprobantes (Solo Admin)
        Route::patch('/receipts/{receipt}/annul', [\App\Http\Controllers\ReceiptController::class, 'annul'])->name('receipts.annul');
    });
});
