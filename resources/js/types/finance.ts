// Shared shapes for the expense tracker. Mirrors app/Models/* and App\Services\MonthSummary.
// Money values arrive as numbers; dates as "YYYY-MM-DD"; months as "YYYY-MM".

export type PaymentMethod = 'cash' | 'card' | 'jazzcash' | 'easypaisa' | 'bank' | 'other';

export const PAYMENT_METHODS: { value: PaymentMethod; label: string }[] = [
    { value: 'cash', label: 'Cash' },
    { value: 'card', label: 'Card' },
    { value: 'jazzcash', label: 'JazzCash' },
    { value: 'easypaisa', label: 'EasyPaisa' },
    { value: 'bank', label: 'Bank transfer' },
    { value: 'other', label: 'Other' },
];

export interface Category {
    id: number;
    name: string;
    icon: string | null;
    color: string;
    monthly_limit: number | null;
}

export interface Tag {
    id: number;
    name: string;
}

export interface Income {
    id: number;
    amount: number;
    date: string;
    source: string | null;
    note: string | null;
}

export interface RecurringIncome {
    id: number;
    source: string;
    amount: number;
    day_of_month: number;
    note: string | null;
    active: boolean;
    last_generated_month: string | null;
}

export interface Expense {
    id: number;
    category_id: number | null;
    recurring_expense_id: number | null;
    amount: number;
    date: string;
    note: string | null;
    payment_method: PaymentMethod;
    category?: Category | null;
    tags?: Tag[];
}

export interface PlannedItem {
    id: number;
    category_id: number | null;
    expense_id: number | null;
    title: string;
    estimated_amount: number;
    due_date: string;
    status: 'pending' | 'done';
    note: string | null;
    category?: Category | null;
    expense?: Expense | null;
}

export type RecurringFrequency = 'weekly' | 'biweekly' | 'monthly' | 'yearly';

export const RECURRING_FREQUENCIES: { value: RecurringFrequency; label: string }[] = [
    { value: 'monthly', label: 'Monthly' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'biweekly', label: 'Every 2 weeks' },
    { value: 'yearly', label: 'Yearly' },
];

export interface RecurringExpense {
    id: number;
    category_id: number | null;
    title: string;
    amount: number;
    frequency?: RecurringFrequency;
    day_of_month: number;
    next_run_date?: string | null;
    payment_method: PaymentMethod;
    active: boolean;
    last_generated_month: string | null;
    category?: Category | null;
}

export type LoanType = 'given' | 'taken';

export interface LoanPayment {
    id: number;
    amount: number;
    date: string;
}

export interface Loan {
    id: number;
    type: LoanType;
    person: string;
    amount: number;
    date: string;
    due_date: string | null;
    note: string | null;
    remaining: number;
    payments: LoanPayment[];
}

export interface SavingsEntry {
    id: number;
    amount: number;
    date: string;
    affects_budget?: boolean;
}

export interface SavingsGoal {
    id: number;
    name: string;
    target_amount: number;
    target_date: string | null;
    saved: number;
    monthly_needed: number | null;
    entries: SavingsEntry[];
}

export interface MonthSummary {
    month: string; // "YYYY-MM"
    label: string; // "December 2026"
    start: string;
    end: string;
    budget: number;
    added: number;
    udhaar: number;
    savings_adjustment?: number;
    total_available: number;
    spent: number;
    remaining: number;
    days_in_month: number;
    days_left: number;
    daily_limit: number | null;
    today_spent: number | null;
    over_daily_limit: boolean;
    planned_pending: number;
    projected_balance: number;
}
