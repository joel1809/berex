<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/recherche', SearchController::class)->name('search');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /*
    |--------------------------------------------------------------------------
    | Back office: staff only, customers have no access to the application
    |--------------------------------------------------------------------------
    */
    Route::prefix('gestion')->name('admin.')->group(function (): void {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::resource('produits', Admin\ProductController::class)
            ->parameters(['produits' => 'product'])->names('products');
        Route::resource('categories', Admin\CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])->names('categories');
        Route::resource('fournisseurs', Admin\SupplierController::class)
            ->except('show')->parameters(['fournisseurs' => 'supplier'])->names('suppliers');

        Route::prefix('stock')->name('stock.')->controller(Admin\StockController::class)->group(function (): void {
            Route::get('/lots', 'batches')->name('batches');
            Route::get('/mouvements', 'movements')->name('movements');
            Route::get('/reception', 'createEntry')->name('entries.create');
            Route::post('/reception', 'storeEntry')->name('entries.store');
            Route::post('/lots/{batch}/ajustement', 'adjust')->name('batches.adjust');
            Route::post('/lots/{batch}/retrait', 'writeOff')->name('batches.write-off');
            Route::put('/lots/{batch}/cout', 'updateCost')->name('batches.cost');
        });

        Route::resource('arrivages', Admin\ArrivalController::class)
            ->parameters(['arrivages' => 'arrival'])->names('arrivals');
        Route::post('arrivages/{arrival}/depenses', [Admin\ArrivalController::class, 'storeExpense'])->name('arrivals.expenses.store');
        Route::delete('arrivages/{arrival}/depenses/{expense}', [Admin\ArrivalController::class, 'destroyExpense'])->name('arrivals.expenses.destroy')->scopeBindings();

        Route::resource('clients', Admin\CustomerController::class)
            ->parameters(['clients' => 'customer'])->names('customers');
        Route::post('clients/{customer}/demandeurs', [Admin\CustomerContactController::class, 'store'])->name('customers.contacts.store');
        Route::put('clients/{customer}/demandeurs/{contact}', [Admin\CustomerContactController::class, 'update'])->name('customers.contacts.update')->scopeBindings();
        Route::delete('clients/{customer}/demandeurs/{contact}', [Admin\CustomerContactController::class, 'destroy'])->name('customers.contacts.destroy')->scopeBindings();

        Route::get('commandes', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('commandes/nouvelle', [Admin\OrderController::class, 'create'])->name('orders.create');
        Route::post('commandes', [Admin\OrderController::class, 'store'])->name('orders.store');
        Route::get('commandes/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('commandes/{order}/modifier', [Admin\OrderController::class, 'edit'])->name('orders.edit');
        Route::put('commandes/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::delete('commandes/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('commandes/{order}/valider', [Admin\OrderController::class, 'validateOrder'])->name('orders.validate');
        Route::post('commandes/{order}/livrer', [Admin\OrderController::class, 'deliver'])->name('orders.deliver');
        Route::post('commandes/{order}/annuler', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('commandes/{order}/facture', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('commandes/{order}/paiements', [Admin\PaymentController::class, 'store'])->name('orders.payments.store');
        Route::delete('commandes/{order}/paiements/{payment}', [Admin\PaymentController::class, 'destroy'])
            ->name('orders.payments.destroy')->scopeBindings()->middleware('role:admin');

        Route::get('paiements', [Admin\PaymentController::class, 'index'])->name('payments.index');

        Route::prefix('comptabilite')->name('accounting.')->middleware('role:admin')->group(function (): void {
            Route::get('/', Admin\TreasuryController::class)->name('treasury');
            Route::resource('operations', Admin\CashEntryController::class)
                ->except('show')->parameters(['operations' => 'entry'])->names('entries');
            Route::post('virements', [Admin\CashTransferController::class, 'store'])->name('transfers.store');
            Route::delete('virements/{transfer}', [Admin\CashTransferController::class, 'destroy'])->name('transfers.destroy');
            Route::get('fournisseurs', [Admin\SupplierPaymentController::class, 'index'])->name('suppliers');
            Route::post('fournisseurs/paiements', [Admin\SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
            Route::delete('fournisseurs/paiements/{payment}', [Admin\SupplierPaymentController::class, 'destroy'])->name('supplier-payments.destroy');
            Route::get('resultat', Admin\IncomeStatementController::class)->name('income-statement');
        });

        Route::prefix('parametrage')->middleware('role:admin')->group(function (): void {
            Route::resource('types-de-charges', Admin\ExpenseTypeController::class)
                ->only(['index', 'store', 'update', 'destroy'])->parameters(['types-de-charges' => 'expenseType'])->names('expense-types');
            Route::resource('beneficiaires', Admin\BeneficiaryController::class)
                ->only(['index', 'store', 'update', 'destroy'])->parameters(['beneficiaires' => 'beneficiary'])->names('beneficiaries');
        });

        Route::get('reglages', [Admin\SettingController::class, 'edit'])->name('settings.edit')->middleware('role:admin');
        Route::put('reglages', [Admin\SettingController::class, 'update'])->name('settings.update')->middleware('role:admin');

        Route::resource('utilisateurs', Admin\UserController::class)
            ->except('show')->parameters(['utilisateurs' => 'user'])->names('users')
            ->middleware('role:admin');
    });

});
