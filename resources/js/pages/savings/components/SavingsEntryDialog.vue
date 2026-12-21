<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayString } from '@/lib/money';
import type { SavingsGoal } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

interface Props {
    open: boolean;
    goal: SavingsGoal | null;
    direction: 'add' | 'withdraw';
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const today = todayString();
const form = useForm({
    direction: 'add' as 'add' | 'withdraw',
    amount: '' as string | number,
    date: today,
    affects_budget: false,
});

watch(
    () => [props.open, props.direction] as const,
    ([open, direction]) => {
        if (!open) return;
        form.clearErrors();
        form.direction = direction;
        form.amount = '';
        form.date = today;
        form.affects_budget = false;
    },
);

function submit() {
    if (!props.goal) return;
    form.post(route('savings.entries.store', { goal: props.goal.id }), {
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
                    <DialogTitle>{{ form.direction === 'add' ? 'Add money' : 'Take out money' }}</DialogTitle>
                    <DialogDescription>{{ goal?.name }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="entry-amount">Amount (PKR)</Label>
                    <Input id="entry-amount" v-model="form.amount" type="number" step="0.01" min="0.01" required />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid gap-2">
                    <Label for="entry-date">Date</Label>
                    <Input id="entry-date" v-model="form.date" type="date" required />
                    <InputError :message="form.errors.date" />
                </div>
                <label class="flex items-start gap-2.5 rounded-lg border p-3 text-sm">
                    <input v-model="form.affects_budget" type="checkbox" class="mt-0.5 size-4 rounded border-input" />
                    <span>
                        <span class="block font-medium">Adjust this month's available balance</span>
                        <span class="block text-xs text-muted-foreground">
                            {{
                                form.direction === 'add'
                                    ? "Reduces that month's remaining budget balance."
                                    : "Adds back to that month's remaining budget balance."
                            }}
                        </span>
                    </span>
                </label>
                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
