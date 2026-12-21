<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/lib/money';
import type { RecurringIncome } from '@/types/finance';
import { router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Pencil, Plus, Repeat, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    recurringIncomes: RecurringIncome[];
    currentMonth: string;
}

defineProps<Props>();

const emit = defineEmits<{
    (e: 'delete', item: RecurringIncome): void;
}>();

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

function openCreate() {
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

function openEdit(item: RecurringIncome) {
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

function toggleActive(item: RecurringIncome) {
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

function ordinal(n: number): string {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
}

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm';
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
        <header class="flex items-center justify-between bg-muted/50 px-4 py-2.5 text-sm">
            <span class="flex items-center gap-1.5 font-medium"> <Repeat class="size-4" /> Recurring income </span>
            <Button size="sm" variant="outline" class="h-7 text-xs" @click="openCreate"> <Plus class="mr-1 size-3.5" /> Add salary / income </Button>
        </header>
        <p v-if="recurringIncomes.length === 0" class="p-6 text-center text-sm text-muted-foreground">
            No recurring income set up yet (e.g. monthly salary or stipend).
        </p>
        <ul v-else class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
            <li v-for="item in recurringIncomes" :key="item.id" class="flex items-center gap-3 px-4 py-3" :class="!item.active ? 'opacity-60' : ''">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ item.source }}</p>
                    <p class="truncate text-xs text-muted-foreground">
                        Every month on the {{ ordinal(item.day_of_month) }}<template v-if="item.note"> · {{ item.note }}</template>
                    </p>
                    <p
                        v-if="item.active && item.last_generated_month === currentMonth"
                        class="mt-0.5 flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-3" /> Added this month
                    </p>
                </div>
                <span class="shrink-0 text-sm font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                    +{{ formatMoney(item.amount) }}
                </span>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="item.active"
                    :title="item.active ? 'Pause' : 'Resume'"
                    :aria-label="item.active ? `Pause ${item.source}` : `Resume ${item.source}`"
                    :disabled="recToggling === item.id"
                    class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors disabled:opacity-50"
                    :class="item.active ? 'bg-primary' : 'bg-input'"
                    @click="toggleActive(item)"
                >
                    <span
                        class="inline-block size-4 rounded-full bg-background shadow transition-transform"
                        :class="item.active ? 'translate-x-[18px]' : 'translate-x-0.5'"
                    />
                </button>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        size="icon"
                        variant="ghost"
                        class="size-8"
                        title="Edit recurring income"
                        aria-label="Edit recurring income"
                        @click="openEdit(item)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <Button
                        size="icon"
                        variant="ghost"
                        class="size-8 text-muted-foreground hover:text-destructive"
                        title="Delete recurring income"
                        aria-label="Delete recurring income"
                        @click="emit('delete', item)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </li>
        </ul>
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
                        <Input id="rec-inc-amount" v-model="recForm.amount" type="number" inputmode="decimal" min="0.01" step="0.01" required />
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
                    <Button type="submit" :disabled="recForm.processing">
                        {{ recEditing ? 'Save changes' : 'Add' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
