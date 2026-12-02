<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, todayString } from '@/lib/money';
import { PAYMENT_METHODS, type PaymentMethod, type PlannedItem } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps<{ item: PlannedItem | null }>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm<{ amount: string | number; date: string; payment_method: PaymentMethod }>({
    amount: '',
    date: todayString(),
    payment_method: 'cash',
});

watch(
    () => [open.value, props.item],
    () => {
        if (open.value && props.item) {
            form.clearErrors();
            form.amount = props.item.estimated_amount;
            form.date = todayString();
            form.payment_method = 'cash';
        }
    },
    { immediate: true },
);

function submit() {
    if (!props.item) return;
    form.post(route('planned-items.complete', { plannedItem: props.item.id }), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <form v-if="item" class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Mark "{{ item.title }}" as paid</DialogTitle>
                    <DialogDescription> This records an expense. Estimated: {{ formatMoney(item.estimated_amount) }}. </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="complete-amount">Actual amount (PKR)</Label>
                    <Input id="complete-amount" v-model="form.amount" type="number" inputmode="decimal" step="0.01" min="0.01" required autofocus />
                    <InputError :message="form.errors.amount" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="complete-date">Paid on</Label>
                        <Input id="complete-date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="complete-method">Paid with</Label>
                        <select id="complete-method" v-model="form.payment_method" :class="selectClass">
                            <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                        <InputError :message="form.errors.payment_method" />
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Mark done</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
