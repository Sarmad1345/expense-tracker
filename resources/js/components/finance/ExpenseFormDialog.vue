<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayString, yesterdayString } from '@/lib/money';
import { PAYMENT_METHODS, type Category, type Expense, type PaymentMethod, type Tag } from '@/types/finance';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const LAST_METHOD_KEY = 'expense_last_payment_method';

const props = defineProps<{
    categories: Category[];
    /** Pass an expense to edit it; omit to create a new one. */
    expense?: Expense | null;
    /** Pre-filled date for new expenses (defaults to today). */
    defaultDate?: string;
    /** Optional tag list for autocomplete chips (falls back to shared quick_tags). */
    tags?: Tag[];
}>();

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{ (e: 'saved'): void }>();

const page = usePage();
const isEdit = computed(() => !!props.expense);

const form = useForm<{
    amount: string | number;
    date: string;
    category_id: number | null;
    note: string;
    payment_method: PaymentMethod;
    tags: string[];
}>({
    amount: '',
    date: todayString(),
    category_id: null,
    note: '',
    payment_method: 'cash',
    tags: [],
});

const tagsInput = ref('');

function savedPaymentMethod(): PaymentMethod {
    try {
        const stored = localStorage.getItem(LAST_METHOD_KEY);
        if (stored && PAYMENT_METHODS.some((m) => m.value === stored)) {
            return stored as PaymentMethod;
        }
    } catch {
        // Ignore storage access errors.
    }
    return 'cash';
}

function parseTags(raw: string): string[] {
    return raw
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean);
}

const availableTags = computed<Tag[]>(() => {
    const shared = (page.props.quick_tags as Tag[] | undefined) ?? [];
    return props.tags ?? shared;
});

const suggestedTags = computed<Tag[]>(() => {
    const parts = tagsInput.value.split(',');
    const currentFragment = parts[parts.length - 1]?.trim().toLowerCase() ?? '';
    const selected = new Set(
        parts
            .slice(0, -1)
            .map((t) => t.trim().toLowerCase())
            .filter(Boolean),
    );
    const exactAll = new Set(parseTags(tagsInput.value).map((t) => t.toLowerCase()));

    return availableTags.value
        .filter((t) => {
            const lower = t.name.toLowerCase();
            if (selected.has(lower) || exactAll.has(lower)) return false;
            return !currentFragment || lower.includes(currentFragment);
        })
        .slice(0, 8);
});

function addSuggestedTag(name: string) {
    const parts = tagsInput.value.split(',');
    const prefix = parts
        .slice(0, -1)
        .map((t) => t.trim())
        .filter(Boolean);
    if (!prefix.some((t) => t.toLowerCase() === name.toLowerCase())) {
        prefix.push(name);
    }
    tagsInput.value = `${prefix.join(', ')}, `;
}

function fill() {
    form.clearErrors();
    if (props.expense) {
        form.amount = props.expense.amount;
        form.date = props.expense.date;
        form.category_id = props.expense.category_id;
        form.note = props.expense.note ?? '';
        form.payment_method = props.expense.payment_method;
        tagsInput.value = (props.expense.tags ?? []).map((t) => t.name).join(', ');
    } else {
        form.amount = '';
        form.date = props.defaultDate ?? todayString();
        form.category_id = null;
        form.note = '';
        form.payment_method = savedPaymentMethod();
        tagsInput.value = '';
    }
}

watch(
    () => [open.value, props.expense],
    () => {
        if (open.value) fill();
    },
    { immediate: true },
);

function submit() {
    form.tags = parseTags(tagsInput.value).slice(0, 10);

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            try {
                localStorage.setItem(LAST_METHOD_KEY, form.payment_method);
            } catch {
                // Ignore storage errors.
            }
            open.value = false;
            emit('saved');
        },
    };
    if (props.expense) {
        form.put(route('expenses.update', { expense: props.expense.id }), options);
    } else {
        form.post(route('expenses.store'), options);
    }
}

const today = computed(() => todayString());
const yesterday = computed(() => yesterdayString());

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ isEdit ? 'Edit expense' : 'Add expense' }}</DialogTitle>
                    <DialogDescription>{{ isEdit ? 'Update the details of this expense.' : 'Record money you spent.' }}</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="expense-amount">Amount (PKR)</Label>
                    <Input
                        id="expense-amount"
                        v-model="form.amount"
                        type="number"
                        inputmode="decimal"
                        step="0.01"
                        min="0.01"
                        required
                        autofocus
                        placeholder="0"
                    />
                    <InputError :message="form.errors.amount" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="expense-date">Date</Label>
                            <div class="flex gap-1">
                                <button
                                    type="button"
                                    class="rounded px-1.5 py-0.5 text-[11px] font-medium transition-colors"
                                    :class="
                                        form.date === today
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-muted-foreground hover:text-foreground'
                                    "
                                    @click="form.date = today"
                                >
                                    Today
                                </button>
                                <button
                                    type="button"
                                    class="rounded px-1.5 py-0.5 text-[11px] font-medium transition-colors"
                                    :class="
                                        form.date === yesterday
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-muted-foreground hover:text-foreground'
                                    "
                                    @click="form.date = yesterday"
                                >
                                    Yesterday
                                </button>
                            </div>
                        </div>
                        <Input id="expense-date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="expense-method">Paid with</Label>
                        <select id="expense-method" v-model="form.payment_method" :class="selectClass">
                            <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                        <InputError :message="form.errors.payment_method" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label>Category</Label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="c in categories"
                            :key="c.id"
                            type="button"
                            class="flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors"
                            :class="form.category_id === c.id ? 'border-transparent text-white' : 'border-input hover:bg-accent'"
                            :style="form.category_id === c.id ? { backgroundColor: c.color } : {}"
                            @click="form.category_id = form.category_id === c.id ? null : c.id"
                        >
                            <span class="size-2 rounded-full" :style="{ backgroundColor: form.category_id === c.id ? '#fff' : c.color }" />
                            {{ c.name }}
                        </button>
                    </div>
                    <InputError :message="form.errors.category_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="expense-note">Note</Label>
                    <Input id="expense-note" v-model="form.note" maxlength="255" placeholder="e.g. Milk and bread" />
                    <InputError :message="form.errors.note" />
                </div>

                <div class="grid gap-2">
                    <Label for="expense-tags">Tags</Label>
                    <Input id="expense-tags" v-model="tagsInput" placeholder="e.g. groceries, urgent" />
                    <div v-if="suggestedTags.length" class="flex flex-wrap gap-1.5">
                        <button
                            v-for="tag in suggestedTags"
                            :key="tag.id"
                            type="button"
                            class="rounded-full border border-input bg-muted/50 px-2 py-0.5 text-[11px] text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                            @click="addSuggestedTag(tag.name)"
                        >
                            + {{ tag.name }}
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">Comma-separated, up to 10.</p>
                    <InputError :message="form.errors.tags" />
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Save changes' : 'Add expense' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
