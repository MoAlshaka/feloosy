<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\BudgetController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CurrencyController;
use App\Http\Controllers\Api\V1\DebtController;
use App\Http\Controllers\Api\V1\GoalController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\RecurringController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me', [AuthController::class, 'updateMe']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/bootstrap', [BootstrapController::class, 'index']);

        Route::get('/accounts', [AccountController::class, 'index']);
        Route::post('/accounts', [AccountController::class, 'store']);
        Route::patch('/accounts/{account}', [AccountController::class, 'update']);
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy']);
        Route::post('/transfers', [AccountController::class, 'transfer']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::get('/transactions', [TransactionController::class, 'index']);
        Route::post('/transactions', [TransactionController::class, 'store']);
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);
        Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy']);

        Route::get('/budgets', [BudgetController::class, 'index']);
        Route::post('/budgets', [BudgetController::class, 'store']);
        Route::patch('/budgets/{budget}', [BudgetController::class, 'update']);
        Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy']);

        Route::get('/goals', [GoalController::class, 'index']);
        Route::post('/goals', [GoalController::class, 'store']);
        Route::post('/goals/{goal}/contribute', [GoalController::class, 'contribute']);
        Route::delete('/goals/{goal}', [GoalController::class, 'destroy']);

        Route::get('/debts', [DebtController::class, 'index']);
        Route::post('/debts', [DebtController::class, 'store']);
        Route::get('/debts/{debt}', [DebtController::class, 'show']);
        Route::delete('/debts/{debt}', [DebtController::class, 'destroy']);
        Route::post('/installments/{installment}/pay', [DebtController::class, 'pay']);
        Route::post('/installments/{installment}/unpay', [DebtController::class, 'unpay']);

        Route::get('/recurring', [RecurringController::class, 'index']);
        Route::post('/recurring', [RecurringController::class, 'store']);
        Route::patch('/recurring/{rule}', [RecurringController::class, 'update']);
        Route::delete('/recurring/{rule}', [RecurringController::class, 'destroy']);

        Route::get('/reports/summary', [ReportController::class, 'summary']);
        Route::get('/reports/categories', [ReportController::class, 'categories']);
        Route::get('/reports/accounts', [ReportController::class, 'accounts']);
        Route::get('/reports/yearly', [ReportController::class, 'yearly']);

        Route::get('/currencies', [CurrencyController::class, 'index']);
        Route::post('/currencies/rates', [CurrencyController::class, 'storeRate']);
        Route::delete('/currencies/rates/{rate}', [CurrencyController::class, 'destroyRate']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/devices', [NotificationController::class, 'registerDevice']);
        Route::delete('/devices', [NotificationController::class, 'removeDevice']);
    });
});
