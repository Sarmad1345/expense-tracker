<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayString } from '@/lib/money';
import type { Loan, LoanType } from '@/types/finance';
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
const form = useForm({
    type: 'given' as LoanType,
    person: '',
    amount: '' as string | number,
    date: today,
    due_date: '',
    note: '',
});

watch(
    () => [props.open, props.loan] as const,
    ([open, loan]) => {
        if (!open) return;
        form.clearErrors();
        form.type = loan?.type ?? 'given';
        form.person = loan?.person ?? '';
        form.amount = loan?.amount ?? '';
        form.date = loan?.date ?? today;
        form.due_date = loan?.due_date ?? '';
        form.note = loan?.note ?? '';
    },
);

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('update:open', false) };
    if (props.loan) {
        form.put(route('loans.update', { loan: props.loan.id }), options);
    } else {
        form.post(route('loans.store'), options);
    }
}

const selectClass = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ loan ? 'Edit udhaar' : 'Add udhaar' }}</DialogTitle>
                    <DialogDescription>Who, how much and when.</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="loan-type">Type</Label>
                    <select id="loan-type" v-model="form.type" :class="selectClass">
                        <option value="given">I lent money (lena hai)</option>
                        <option value="taken">I borrowed money (dena hai)</option>
                    </select>
                    <InputError :message="form.errors.type" />
                </div>
                <div class="grid gap-2">
                    <Label for="loan-person">Person</Label>
                    <Input id="loan-person" v-model="form.person" maxlength="100" required />
                    <InputError :message="form.errors.person" />
                </div>
                <div class="grid gap-2">
                    <Label for="loan-amount">Amount (PKR)</Label>
                    <Input id="loan-amount" v-model="form.amount" type="number" step="0.01" min="0.01" required />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="loan-date">Date</Label>
                        <Input id="loan-date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="loan-due">Due date (optional)</Label>
                        <Input id="loan-due" v-model="form.due_date" type="date" />
                        <InputError :message="form.errors.due_date" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="loan-note">Note</Label>
                    <Input id="loan-note" v-model="form.note" maxlength="255" />
                    <InputError :message="form.errors.note" />
                </div>
                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
