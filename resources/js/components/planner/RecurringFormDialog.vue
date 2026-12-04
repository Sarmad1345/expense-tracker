<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayString } from '@/lib/money';
import { PAYMENT_METHODS, RECURRING_FREQUENCIES, type Category, type PaymentMethod, type RecurringExpense, type RecurringFrequency } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    categories: Category[];
    /** Pass an item to edit it; omit to create a new one. */
    item?: RecurringExpense | null;
}>();

const open = defineModel<boolean>('open', { required: true });

const isEdit = computed(() => !!props.item);

const form = useForm<{
    title: string;
    amount: string | number;
    frequency: RecurringFrequency;
    day_of_month: number;
    next_run_date: string;
    category_id: number | null;
    payment_method: PaymentMethod;
    active: boolean;
    include_this_month: boolean;
}>({
    title: '',
    amount: '',
    frequency: 'monthly',
    day_of_month: 1,
    next_run_date: todayString(),
    category_id: null,
    payment_method: 'cash',
    active: true,
    include_this_month: true,
});

const today = new Date();
const isMonthly = computed(() => form.frequency === 'monthly');
const dayPassed = computed(() => !isEdit.value && isMonthly.value && Number(form.day_of_month) <= today.getDate());

function fill() {
    form.clearErrors();
    form.title = props.item?.title ?? '';
    form.amount = props.item?.amount ?? '';
    form.frequency = props.item?.frequency ?? 'monthly';
    form.day_of_month = props.item?.day_of_month ?? today.getDate();
    form.next_run_date = props.item?.next_run_date ?? todayString();
    form.category_id = props.item?.category_id ?? null;
    form.payment_method = props.item?.payment_method ?? 'cash';
    form.active = props.item?.active ?? true;
    form.include_this_month = true;
}

watch(
    () => [open.value, props.item],
    () => {
        if (open.value) fill();
    },
    { immediate: true },
);

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (props.item) {
        // include_this_month only applies when creating.
        form.transform((data) => ({ ...data, include_this_month: undefined })).put(
            route('recurring.update', { recurringExpense: props.item.id }),
            options,
        );
    } else {
        form.transform((data) => data).post(route('recurring.store'), options);
    }
}

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ isEdit ? 'Edit recurring expense' : 'Add recurring expense' }}</DialogTitle>
                    <DialogDescription>Automatically added to your expenses on the chosen schedule.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="rec-title">Title</Label>
                    <Input id="rec-title" v-model="form.title" maxlength="100" required autofocus placeholder="e.g. Internet bill" />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="rec-amount">Amount (PKR)</Label>
                        <Input
                            id="rec-amount"
                            v-model="form.amount"
                            type="number"
                            inputmode="decimal"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="0"
                        />
                        <InputError :message="form.errors.amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="rec-frequency">Repeat</Label>
                        <select id="rec-frequency" v-model="form.frequency" :class="selectClass">
                            <option v-for="f in RECURRING_FREQUENCIES" :key="f.value" :value="f.value">{{ f.label }}</option>
                        </select>
                        <InputError :message="form.errors.frequency" />
                    </div>
                </div>

                <div v-if="isMonthly" class="grid gap-2">
                    <Label for="rec-day">Day of month</Label>
                    <select id="rec-day" v-model.number="form.day_of_month" :class="selectClass">
                        <option v-for="d in 31" :key="d" :value="d">{{ d }}</option>
                    </select>
                    <InputError :message="form.errors.day_of_month" />
                    <p v-if="form.day_of_month > 28" class="text-xs text-muted-foreground">
                        In shorter months it is added on the last day instead.
                    </p>
                </div>
                <div v-else class="grid gap-2">
                    <Label for="rec-next-date">Next due date</Label>
                    <Input id="rec-next-date" v-model="form.next_run_date" type="date" required />
                    <InputError :message="form.errors.next_run_date" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="rec-category">Category</Label>
                        <select id="rec-category" v-model="form.category_id" :class="selectClass">
                            <option :value="null">No category</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <InputError :message="form.errors.category_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="rec-method">Paid with</Label>
                        <select id="rec-method" v-model="form.payment_method" :class="selectClass">
                            <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                        <InputError :message="form.errors.payment_method" />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.active" type="checkbox" class="size-4 rounded border-input accent-primary" />
                    Active
                </label>

                <div v-if="dayPassed && form.active" class="rounded-md border bg-muted/40 p-3">
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="form.include_this_month" type="checkbox" class="mt-0.5 size-4 rounded border-input accent-primary" />
                        <span>
                            Add this month's expense too
                            <span class="block text-xs text-muted-foreground">
                                Day {{ form.day_of_month }} has already passed this month. Ticked: it is added right away (dated day
                                {{ form.day_of_month }}). Unticked: the first one is added next month.
                            </span>
                        </span>
                    </label>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Save changes' : 'Add' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
