<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\Admin\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BudgetController;
use App\Http\Controllers\Web\CronController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DebtController;
use App\Http\Controllers\Web\ExportController;
use App\Http\Controllers\Web\GoalController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\RecurringController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

// Scheduled work for platforms that keep no worker process. Token-guarded,
// 404 unless CRON_TOKEN is set. See docs/DEPLOY-WASMER.md.
Route::match(['get', 'post'], '/internal/tick', [CronController::class, 'tick'])->name('internal.tick');

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{id}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{id}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('/accounts/{id}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('/accounts/transfer', [AccountController::class, 'transfer'])->name('accounts.transfer');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::put('/budgets/{id}', [BudgetController::class, 'update'])->name('budgets.update');
    Route::delete('/budgets/{id}', [BudgetController::class, 'destroy'])->name('budgets.destroy');
    Route::post('/budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');

    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::post('/goals/{id}/contribute', [GoalController::class, 'contribute'])->name('goals.contribute');
    Route::delete('/goals/{id}', [GoalController::class, 'destroy'])->name('goals.destroy');

    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/debts', [DebtController::class, 'store'])->name('debts.store');
    Route::get('/debts/{id}', [DebtController::class, 'show'])->name('debts.show');
    Route::delete('/debts/{id}', [DebtController::class, 'destroy'])->name('debts.destroy');
    Route::post('/debts/installments/{installment}/pay', [DebtController::class, 'pay'])->name('debts.pay');
    Route::post('/debts/installments/{installment}/unpay', [DebtController::class, 'unpay'])->name('debts.unpay');

    Route::get('/bills', [RecurringController::class, 'index'])->name('bills.index');
    Route::post('/bills', [RecurringController::class, 'store'])->name('bills.store');
    Route::put('/bills/{id}', [RecurringController::class, 'update'])->name('bills.update');
    Route::delete('/bills/{id}', [RecurringController::class, 'destroy'])->name('bills.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/export/csv', [ExportController::class, 'csv'])->name('export.csv');
    Route::get('/export/xlsx', [ExportController::class, 'xlsx'])->name('export.xlsx');
    Route::get('/export/backup', [ExportController::class, 'json'])->name('export.backup');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::post('/settings/rates', [SettingsController::class, 'storeRate'])->name('settings.rates.store');
    Route::delete('/settings/rates/{id}', [SettingsController::class, 'destroyRate'])->name('settings.rates.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users/{id}', [AdminController::class, 'show'])->name('user');
        Route::put('/users/{id}', [AdminController::class, 'update'])->name('user.update');
    });
});
