<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, formatMonth, shiftMonth, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import { type Income, type MonthSummary, type RecurringIncome } from '@/types/finance';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Check, CheckCircle2, Copy, Pencil, Plus, Repeat, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    month: string;
    budget: number;
    previous_budget: number | null;
    previous_remaining: number;
    current_month: string;
    incomes: Income[];
    recurring_incomes: RecurringIncome[];
    summary: MonthSummary;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Budget & Income', href: '/budget' }];

// ----- Budget -----
const budgetForm = useForm({ month: props.month, amount: props.budget as number | string });

watch(
    () => [props.month, props.budget],
    () => {
        budgetForm.defaults({ month: props.month, amount: props.budget });
        budgetForm.reset();
        budgetForm.clearErrors();
    },
);

function saveBudget() {
    budgetForm.put(route('budget.update'), { preserveScroll: true, onSuccess: () => budgetForm.defaults() });
}

function copyPrevious() {
    if (props.previous_budget === null) return;
    budgetForm.amount = props.previous_budget;
    saveBudget();
}

function carryForwardRemaining() {
    if (props.previous_remaining <= 0) return;
    budgetForm.amount = Math.round((Number(budgetForm.amount || 0) + props.previous_remaining) * 100) / 100;
    saveBudget();
}

const spentPct = computed(() => {
    if (props.summary.total_available <= 0) return props.summary.spent > 0 ? 100 : 0;
    return Math.min(100, Math.round((props.summary.spent / props.summary.total_available) * 100));
});

// ----- Incomes -----
function defaultIncomeDate() {
    const today = todayString();
    return today.startsWith(props.month) ? today : `${props.month}-01`;
}

const incomeForm = useForm({ amount: '' as number | string, date: defaultIncomeDate(), source: '', note: '' });

watch(
    () => props.month,
    () => {
        if (!incomeForm.amount) incomeForm.date = defaultIncomeDate();
    },
);

function addIncome() {
    incomeForm.post(route('incomes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            incomeForm.reset();
            incomeForm.date = defaultIncomeDate();
        },
    });
}

const editingId = ref<number | null>(null);
const editForm = useForm({ amount: '' as number | string, date: '', source: '', note: '' });

function startEdit(income: Income) {
    editingId.value = income.id;
    editForm.clearErrors();
    editForm.amount = income.amount;
    editForm.date = income.date;
    editForm.source = income.source ?? '';
    editForm.note = income.note ?? '';
}

function saveEdit() {
    if (editingId.value === null) return;
    editForm.put(route('incomes.update', { income: editingId.value }), {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });
}

function removeIncome(income: Income) {
    if (!confirm(`Delete ${income.source || 'this income'} of ${formatMoney(income.amount)}?`)) return;
    router.delete(route('incomes.destroy', { income: income.id }), { preserveScroll: true });
}

// ----- Recurring incomes -----
const recOpen = ref(false);
const recEditing = ref<RecurringIncome | null>(null);
const recToggling = ref<number | null>(null);
const recForm = useForm({
    source: '',
    amount: '' as number | string,
    day_of_month: 1,
    note: '',
    active: true as boolean,
    include_this_month: true,
});

function openRecCreate() {
    recEditing.value = null;
    recForm.clearErrors();
    recForm.source = '';
    recForm.amount = '';
    recForm.day_of_month = 1;
    recForm.note = '';
    recForm.active = true;
    recForm.include_this_month = true;
    recOpen.value = true;
}

function openRecEdit(item: RecurringIncome) {
    recEditing.value = item;
    recForm.clearErrors();
    recForm.source = item.source;
    recForm.amount = item.amount;
    recForm.day_of_month = item.day_of_month;
    recForm.note = item.note ?? '';
    recForm.active = item.active;
    recForm.include_this_month = true;
    recOpen.value = true;
}

function submitRec() {
    const options = { preserveScroll: true, onSuccess: () => (recOpen.value = false) };
    if (recEditing.value) {
        recForm
            .transform((data) => ({ ...data, include_this_month: undefined }))
            .put(route('recurring-incomes.update', { recurringIncome: recEditing.value.id }), options);
    } else {
        recForm.transform((data) => data).post(route('recurring-incomes.store'), options);
    }
}

function toggleRecActive(item: RecurringIncome) {
    recToggling.value = item.id;
    router.put(
        route('recurring-incomes.update', { recurringIncome: item.id }),
        {
            source: item.source,
            amount: item.amount,
            day_of_month: item.day_of_month,
            note: item.note,
            active: !item.active,
        },
        { preserveScroll: true, onFinish: () => (recToggling.value = null) },
    );
}

function removeRec(item: RecurringIncome) {
    if (!confirm(`Delete recurring income "${item.source}"? Previously added entries will be kept.`)) return;
    router.delete(route('recurring-incomes.destroy', { recurringIncome: item.id }), { preserveScroll: true });
}

function ordinal(n: number): string {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
}

const cardClass = 'rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border';
const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm';
</script>

<template>
    <Head title="Budget & Income" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <MonthSwitcher :month="month" route-name="budget.index" />

            <!-- Overview -->
            <div :class="cardClass">
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <div>
                        <div class="text-xs text-muted-foreground">Starting budget</div>
                        <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.budget) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Money added</div>
                        <div class="mt-1 text-lg font-semibold text-green-600 dark:text-green-400">+{{ formatMoney(summary.added) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Spent</div>
                        <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.spent) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Remaining</div>
                        <div class="mt-1 text-lg font-semibold" :class="summary.remaining < 0 ? 'text-red-600 dark:text-red-400' : ''">
                            {{ formatMoney(summary.remaining) }}
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all"
                            :class="spentPct >= 100 ? 'bg-red-500' : spentPct >= 80 ? 'bg-amber-500' : 'bg-green-500'"
                            :style="{ width: spentPct + '%' }"
                        />
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ spentPct }}% of {{ formatMoney(summary.total_available) }} used
                        <template v-if="summary.udhaar"> · includes udhaar {{ summary.udhaar > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(summary.udhaar)) }}</template>
                        <template v-if="summary.savings_adjustment">
                            · includes savings {{ summary.savings_adjustment > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(summary.savings_adjustment)) }}</template
                        >
                        <template v-if="summary.daily_limit !== null">
                            · {{ formatMoney(summary.daily_limit) }}/day for {{ summary.days_left }} days left</template
                        >
                    </div>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <!-- Monthly budget -->
                <div :class="cardClass" class="space-y-4">
                    <div>
                        <h2 class="font-semibold">Monthly budget</h2>
                        <p class="text-sm text-muted-foreground">How much you start {{ formatMonth(month) }} with.</p>
                    </div>
                    <form class="flex flex-col gap-2 sm:flex-row sm:items-start" @submit.prevent="saveBudget">
                        <div class="flex-1">
                            <Label for="budget-amount" class="sr-only">Budget amount</Label>
                            <Input id="budget-amount" v-model="budgetForm.amount" type="number" inputmode="decimal" min="0" step="0.01" required />
                            <InputError class="mt-1" :message="budgetForm.errors.amount || budgetForm.errors.month" />
                        </div>
                        <Button type="submit" :disabled="budgetForm.processing || !budgetForm.isDirty">
                            <Check /> {{ budgetForm.recentlySuccessful ? 'Saved' : 'Save budget' }}
                        </Button>
                    </form>
                    <div
                        v-if="budget === 0 && previous_budget !== null"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/60 p-3 text-sm"
                    >
                        <span class="text-muted-foreground">
                            {{ formatMonth(shiftMonth(month, -1)) }} budget was
                            <strong class="text-foreground">{{ formatMoney(previous_budget) }}</strong
                            >.
                        </span>
                        <Button size="sm" variant="outline" :disabled="budgetForm.processing" @click="copyPrevious"><Copy /> Use same</Button>
                    </div>
                    <div
                        v-if="previous_remaining > 0"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/60 p-3 text-sm"
                    >
                        <span class="text-muted-foreground">
                            {{ formatMonth(shiftMonth(month, -1)) }} ended with
                            <strong class="text-foreground">{{ formatMoney(previous_remaining) }}</strong> remaining.
                        </span>
                        <Button size="sm" variant="outline" :disabled="budgetForm.processing" @click="carryForwardRemaining">
                            <ArrowRight class="mr-1 size-3.5" /> Carry forward (+{{ formatMoney(previous_remaining) }})
                        </Button>
                    </div>
                </div>

                <!-- Add money -->
                <div :class="cardClass" class="space-y-4">
                    <div>
                        <h2 class="font-semibold">Add money</h2>
                        <p class="text-sm text-muted-foreground">Salary, bonus, gifts or any extra money this month.</p>
                    </div>
                    <form class="grid gap-3" @submit.prevent="addIncome">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="income-amount">Amount</Label>
                                <Input
                                    id="income-amount"
                                    v-model="incomeForm.amount"
                                    type="number"
                                    inputmode="decimal"
                                    min="0.01"
                                    step="0.01"
                                    required
                                    placeholder="0"
                                />
                                <InputError :message="incomeForm.errors.amount" />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="income-date">Date</Label>
                                <Input id="income-date" v-model="incomeForm.date" type="date" required />
                                <InputError :message="incomeForm.errors.date" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="income-source">Source</Label>
                                <Input id="income-source" v-model="incomeForm.source" maxlength="100" placeholder="e.g. Salary" />
                                <InputError :message="incomeForm.errors.source" />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="income-note">Note</Label>
                                <Input id="income-note" v-model="incomeForm.note" maxlength="255" placeholder="Optional" />
                                <InputError :message="incomeForm.errors.note" />
                            </div>
                        </div>
                        <div>
                            <Button type="submit" :disabled="incomeForm.processing"><Plus /> Add money</Button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Income list -->
            <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
                <header class="flex items-center justify-between bg-muted/50 px-4 py-2 text-sm">
                    <span class="font-medium">Money added in {{ formatMonth(month) }}</span>
                    <span class="font-semibold">{{ formatMoney(summary.added) }}</span>
                </header>
                <p v-if="incomes.length === 0" class="p-6 text-center text-sm text-muted-foreground">No money added this month.</p>
                <ul v-else class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                    <li v-for="income in incomes" :key="income.id" class="px-4 py-3">
                        <form v-if="editingId === income.id" class="grid gap-2 sm:grid-cols-[1fr_1fr_1fr_1fr_auto]" @submit.prevent="saveEdit">
                            <div>
                                <Input v-model="editForm.amount" type="number" min="0.01" step="0.01" required aria-label="Amount" />
                                <InputError :message="editForm.errors.amount" />
                            </div>
                            <div>
                                <Input v-model="editForm.date" type="date" required aria-label="Date" />
                                <InputError :message="editForm.errors.date" />
                            </div>
                            <div>
                                <Input v-model="editForm.source" maxlength="100" placeholder="Source" aria-label="Source" />
                                <InputError :message="editForm.errors.source" />
                            </div>
                            <div>
                                <Input v-model="editForm.note" maxlength="255" placeholder="Note" aria-label="Note" />
                                <InputError :message="editForm.errors.note" />
                            </div>
                            <div class="flex gap-1">
                                <Button type="submit" size="icon" :disabled="editForm.processing" aria-label="Save"><Check /></Button>
                                <Button type="button" size="icon" variant="ghost" aria-label="Cancel" @click="editingId = null"><X /></Button>
                            </div>
                        </form>
                        <div v-else class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">{{ income.source || 'Money added' }}</div>
                                <div class="truncate text-xs text-muted-foreground">
                                    {{ formatDate(income.date) }}<template v-if="income.note"> · {{ income.note }}</template>
                                </div>
                            </div>
                            <div class="text-sm font-semibold tabular-nums text-green-600 dark:text-green-400">+{{ formatMoney(income.amount) }}</div>
                            <div class="flex shrink-0">
                                <Button variant="ghost" size="icon" class="size-8" aria-label="Edit" @click="startEdit(income)"><Pencil /></Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                    aria-label="Delete"
                                    @click="removeIncome(income)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Recurring income -->
            <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
                <header class="flex items-center justify-between bg-muted/50 px-4 py-2.5 text-sm">
                    <span class="flex items-center gap-1.5 font-medium">
                        <Repeat class="size-4" /> Recurring income
                    </span>
                    <Button size="sm" variant="outline" class="h-7 text-xs" @click="openRecCreate">
                        <Plus class="mr-1 size-3.5" /> Add salary / income
                    </Button>
                </header>
                <p v-if="recurring_incomes.length === 0" class="p-6 text-center text-sm text-muted-foreground">
                    No recurring income set up yet (e.g. monthly salary or stipend).
                </p>
                <ul v-else class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                    <li
                        v-for="item in recurring_incomes"
                        :key="item.id"
                        class="flex items-center gap-3 px-4 py-3"
                        :class="!item.active ? 'opacity-60' : ''"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ item.source }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                Every month on the {{ ordinal(item.day_of_month) }}<template v-if="item.note"> · {{ item.note }}</template>
                            </p>
                            <p
                                v-if="item.active && item.last_generated_month === current_month"
                                class="mt-0.5 flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                            >
                                <CheckCircle2 class="size-3" /> Added this month
                            </p>
                        </div>
                        <span class="shrink-0 text-sm font-semibold tabular-nums text-green-600 dark:text-green-400">
                            +{{ formatMoney(item.amount) }}
                        </span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="item.active"
                            :title="item.active ? 'Pause' : 'Resume'"
                            :disabled="recToggling === item.id"
                            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors disabled:opacity-50"
                            :class="item.active ? 'bg-primary' : 'bg-input'"
                            @click="toggleRecActive(item)"
                        >
                            <span
                                class="inline-block size-4 rounded-full bg-background shadow transition-transform"
                                :class="item.active ? 'translate-x-[18px]' : 'translate-x-0.5'"
                            />
                        </button>
                        <div class="flex shrink-0 items-center gap-1">
                            <Button size="icon" variant="ghost" class="size-8" aria-label="Edit recurring income" @click="openRecEdit(item)">
                                <Pencil class="size-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="ghost"
                                class="size-8 text-muted-foreground hover:text-red-600"
                                aria-label="Delete recurring income"
                                @click="removeRec(item)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <Dialog v-model:open="recOpen">
            <DialogContent class="sm:max-w-md">
                <form class="space-y-4" @submit.prevent="submitRec">
                    <DialogHeader>
                        <DialogTitle>{{ recEditing ? 'Edit recurring income' : 'Add recurring income' }}</DialogTitle>
                        <DialogDescription>Automatically added every month on the selected day.</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="rec-inc-source">Source</Label>
                        <Input id="rec-inc-source" v-model="recForm.source" maxlength="100" required placeholder="e.g. Salary" />
                        <InputError :message="recForm.errors.source" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="rec-inc-amount">Amount (PKR)</Label>
                            <Input
                                id="rec-inc-amount"
                                v-model="recForm.amount"
                                type="number"
                                inputmode="decimal"
                                min="0.01"
                                step="0.01"
                                required
                            />
                            <InputError :message="recForm.errors.amount" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="rec-inc-day">Day of month</Label>
                            <select id="rec-inc-day" v-model.number="recForm.day_of_month" :class="selectClass">
                                <option v-for="d in 31" :key="d" :value="d">{{ d }}</option>
                            </select>
                            <InputError :message="recForm.errors.day_of_month" />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="rec-inc-note">Note (optional)</Label>
                        <Input id="rec-inc-note" v-model="recForm.note" maxlength="255" />
                        <InputError :message="recForm.errors.note" />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="recForm.active" type="checkbox" class="size-4 rounded border-input accent-primary" />
                        Active
                    </label>
                    <label v-if="!recEditing && recForm.active" class="flex items-center gap-2 text-sm">
                        <input v-model="recForm.include_this_month" type="checkbox" class="size-4 rounded border-input accent-primary" />
                        Include this month if the day has already passed
                    </label>
                    <DialogFooter class="gap-2">
                        <Button type="button" variant="secondary" @click="recOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="recForm.processing">{{ recEditing ? 'Save changes' : 'Add' }}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
