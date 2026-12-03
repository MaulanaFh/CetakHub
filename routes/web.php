<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignRevisionController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderMaterialController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureActiveUser;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/about', function () {
    return 'CetakHub adalah aplikasi manajemen operasional percetakan.';
});

Route::middleware('guest:web')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth:web', EnsureActiveUser::class, 'auth.session'])->group(function () {
    Route::get('/', fn () => to_route('dashboard'))->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
        Route::get('/orders', 'orders')->can('view-order-report')->name('orders');
        Route::get('/stock', 'stock')->can('view-stock-report')->name('stock');
        Route::get('/production', 'production')->can('view-production-report')->name('production');
    });

    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('password.update');

    Route::resource('users', UserController::class)->except('destroy')
        ->middlewareFor('index', 'can:viewAny,'.User::class)
        ->middlewareFor(['create', 'store'], 'can:create,'.User::class)
        ->middlewareFor('show', 'can:view,user')
        ->middlewareFor(['edit', 'update'], 'can:update,user');

    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
        ->middleware('can:update,user')->name('users.status');

    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('can:viewAny,'.Customer::class)->name('customers.index');

    Route::middleware('can:manage,'.Customer::class)->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{customer}/archive', [CustomerController::class, 'archive'])
            ->withTrashed()->name('customers.archive');
        Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])
            ->withTrashed()->name('customers.restore');
    });

    Route::get('/customers/{customer}', [CustomerController::class, 'show'])
        ->withTrashed()->middleware('can:view,customer')->name('customers.show');

    Route::prefix('materials')->name('materials.')->controller(MaterialController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:viewAny,'.Material::class)->name('index');

        Route::middleware('can:manage,'.Material::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{material}/edit', 'edit')->name('edit');
            Route::put('/{material}', 'update')->name('update');
            Route::patch('/{material}/archive', 'archive')->withTrashed()->name('archive');
            Route::patch('/{material}/restore', 'restore')->withTrashed()->name('restore');
        });

        Route::get('/{material}', 'show')->withTrashed()->middleware('can:view,material')->name('show');
    });

    Route::prefix('orders')->name('orders.')->controller(OrderController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:viewAny,'.Order::class)->name('index');

        Route::middleware('can:manage,'.Order::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{order}/edit', 'edit')->name('edit');
            Route::put('/{order}', 'update')->name('update');
            Route::patch('/{order}/cancel', 'cancel')->name('cancel');
            Route::patch('/{order}/archive', 'archive')->withTrashed()->name('archive');
            Route::patch('/{order}/restore', 'restore')->withTrashed()->name('restore');
        });

        Route::patch('/{order}/start-design', 'startDesign')->middleware('can:startDesign,order')->name('start-design');
        Route::get('/{order}', 'show')->withTrashed()->middleware('can:view,order')->name('show');
    });

    Route::prefix('orders/{order}/design-revisions')->name('orders.designs.')
        ->controller(DesignRevisionController::class)->scopeBindings()->group(function () {
            Route::post('/', 'store')->withTrashed()
                ->middleware('can:upload,'.DesignRevision::class.',order')->name('store');
            Route::patch('/{designRevision}/approve', 'approve')->withTrashed()
                ->middleware('can:review,designRevision')->name('approve');
            Route::patch('/{designRevision}/request-revision', 'requestRevision')->withTrashed()
                ->middleware('can:review,designRevision')->name('request-revision');
            Route::get('/{designRevision}/download', 'download')->withTrashed()
                ->middleware('can:download,designRevision')->name('download');
        });

    Route::prefix('orders/{order}/materials')->name('orders.materials.')
        ->controller(OrderMaterialController::class)->scopeBindings()
        ->middleware('can:manage,'.OrderMaterial::class.',order')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::post('/confirm', 'confirm')->name('confirm');
            Route::patch('/{orderMaterial}', 'update')->name('update');
            Route::delete('/{orderMaterial}', 'destroy')->name('destroy');
        });

    Route::prefix('stock-movements')->name('stock-movements.')->controller(StockMovementController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:viewAny,'.StockMovement::class)->name('index');
        Route::middleware('can:manage,'.StockMovement::class)->group(function () {
            Route::get('/create/{type}', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{stockMovement}/correction', 'correction')->name('correction');
            Route::post('/{stockMovement}/reverse', 'reverse')->name('reverse');
        });
    });

    Route::prefix('production')->name('production.')->controller(ProductionController::class)->group(function () {
        Route::get('/', 'index')->middleware('can:viewAny,'.ProductionHistory::class)->name('index');
        Route::get('/{order}', 'show')->withTrashed()->middleware('can:view,'.ProductionHistory::class.',order')->name('show');

        Route::middleware('can:advance,'.ProductionHistory::class.',order')->group(function () {
            Route::post('/{order}/start-printing', 'startPrinting')->withTrashed()->name('start-printing');
            Route::post('/{order}/start-finishing', 'startFinishing')->withTrashed()->name('start-finishing');
            Route::post('/{order}/complete', 'complete')->withTrashed()->name('complete');
        });
    });
});
