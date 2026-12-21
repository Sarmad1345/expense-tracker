<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatMoney, formatMonth, todayString } from '@/lib/money';
import type { Income } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { Check, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Props {
    month: string;
    incomes: Income[];
    totalAdded: number;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'delete', income: Income): void;
}>();

function defaultIncomeDate(): string {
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
</script>

<template>
    <div class="space-y-4">
        <div class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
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

        <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <header class="flex items-center justify-between bg-muted/50 px-4 py-2 text-sm">
                <span class="font-medium">Money added in {{ formatMonth(month) }}</span>
                <span class="font-semibold">{{ formatMoney(totalAdded) }}</span>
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
                            <Button type="submit" size="icon" :disabled="editForm.processing" title="Save changes" aria-label="Save">
                                <Check />
                            </Button>
                            <Button type="button" size="icon" variant="ghost" title="Cancel" aria-label="Cancel" @click="editingId = null">
                                <X />
                            </Button>
                        </div>
                    </form>
                    <div v-else class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium">{{ income.source || 'Money added' }}</div>
                            <div class="truncate text-xs text-muted-foreground">
                                {{ formatDate(income.date) }}<template v-if="income.note"> · {{ income.note }}</template>
                            </div>
                        </div>
                        <div class="text-sm font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">+{{ formatMoney(income.amount) }}</div>
                        <div class="flex shrink-0">
                            <Button variant="ghost" size="icon" class="size-8" title="Edit income" aria-label="Edit" @click="startEdit(income)">
                                <Pencil />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8 text-destructive hover:text-destructive"
                                title="Delete income"
                                aria-label="Delete"
                                @click="emit('delete', income)"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
