import { formatMoney } from '@/lib/money';
import type { Expense } from '@/types/finance';
import { router } from '@inertiajs/vue3';

export function useExpenseActions() {
    function duplicateExpense(expense: Expense, date?: string) {
        router.post(
            route('expenses.duplicate', { expense: expense.id }),
            date ? { date } : {},
            { preserveScroll: true },
        );
    }

    function deleteExpense(expense: Expense) {
        const label = expense.note ? `"${expense.note}"` : 'this expense';
        if (!confirm(`Delete ${label} of ${formatMoney(expense.amount)}?`)) return;
        router.delete(route('expenses.destroy', { expense: expense.id }), { preserveScroll: true });
    }

    return { duplicateExpense, deleteExpense };
}
