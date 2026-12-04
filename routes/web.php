<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PlannedItemController;
use App\Http\Controllers\QuickExpenseController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\RecurringIncomeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsGoalController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

// All list pages accept ?month=YYYY-MM (see App\Services\MonthSummary::parseMonth).
Route::middleware(['auth', 'verified', 'recurring'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');

    Route::get('budget', [BudgetController::class, 'index'])->name('budget.index');
    Route::put('budget', [BudgetController::class, 'update'])->name('budget.update');

    Route::resource('incomes', IncomeController::class)->only(['store', 'update', 'destroy']);
    Route::resource('recurring-incomes', RecurringIncomeController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['recurring-incomes' => 'recurringIncome']);
    Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('expenses/{expense}/duplicate', [ExpenseController::class, 'duplicate'])->name('expenses.duplicate');
    Route::post('expenses-bulk-destroy', [ExpenseController::class, 'bulkDestroy'])->name('expenses.bulk-destroy');
    Route::post('expenses-bulk-update', [ExpenseController::class, 'bulkUpdate'])->name('expenses.bulk-update');
    Route::get('expenses-export', [ExpenseController::class, 'export'])->name('expenses.export');
    Route::post('expenses-quick', [QuickExpenseController::class, 'store'])->name('expenses.quick');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('loans', LoanController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('loans/{loan}/payments', [LoanController::class, 'pay'])->name('loans.pay');
    Route::delete('loans/{loan}/payments/{payment}', [LoanController::class, 'destroyPayment'])
        ->scopeBindings()->name('loans.payments.destroy');

    Route::resource('savings', SavingsGoalController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['savings' => 'goal']);
    Route::post('savings/{goal}/entries', [SavingsGoalController::class, 'addEntry'])->name('savings.entries.store');
    Route::delete('savings/{goal}/entries/{entry}', [SavingsGoalController::class, 'destroyEntry'])
        ->scopeBindings()->name('savings.entries.destroy');

    Route::get('planner', [PlannedItemController::class, 'index'])->name('planner.index');
    Route::resource('planned-items', PlannedItemController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['planned-items' => 'plannedItem']);
    Route::post('planned-items/{plannedItem}/complete', [PlannedItemController::class, 'complete'])
        ->name('planned-items.complete');
    Route::post('planned-items-move-overdue', [PlannedItemController::class, 'moveOverdue'])
        ->name('planned-items.move-overdue');

    Route::resource('recurring', RecurringExpenseController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['recurring' => 'recurringExpense']);
    Route::post('recurring/{recurringExpense}/log-now', [RecurringExpenseController::class, 'logNow'])
        ->name('recurring.log-now');
    Route::post('recurring/{recurringExpense}/skip-next', [RecurringExpenseController::class, 'skipNext'])
        ->name('recurring.skip-next');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    Route::post('chat', [ChatController::class, 'store'])->middleware('throttle:10,1')->name('chat.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
