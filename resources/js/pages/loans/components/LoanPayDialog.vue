<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, todayString } from '@/lib/money';
import type { Loan } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

interface Props {
    open: boolean;
    loan: Loan | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const today = todayString();
const form = useForm({ amount: '' as string | number, date: today });

watch(
    () => [props.open, props.loan] as const,
    ([open, loan]) => {
        if (!open || !loan) return;
        form.clearErrors();
        form.amount = loan.remaining;
        form.date = today;
    },
);

function submit() {
    if (!props.loan) return;
    form.post(route('loans.pay', { loan: props.loan.id }), {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-sm">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ loan?.type === 'given' ? 'Money received' : 'Money paid back' }}</DialogTitle>
                    <DialogDescription>{{ loan?.person }} · remaining {{ formatMoney(loan?.remaining ?? 0) }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="pay-amount">Amount (PKR)</Label>
                    <Input id="pay-amount" v-model="form.amount" type="number" step="0.01" min="0.01" required />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid gap-2">
                    <Label for="pay-date">Date</Label>
                    <Input id="pay-date" v-model="form.date" type="date" required />
                    <InputError :message="form.errors.date" />
                </div>
                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
