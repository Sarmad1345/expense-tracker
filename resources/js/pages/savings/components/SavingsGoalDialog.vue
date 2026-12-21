<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SavingsGoal } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

interface Props {
    open: boolean;
    goal: SavingsGoal | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const form = useForm({ name: '', target_amount: '' as string | number, target_date: '' });

watch(
    () => [props.open, props.goal] as const,
    ([open, goal]) => {
        if (!open) return;
        form.clearErrors();
        form.name = goal?.name ?? '';
        form.target_amount = goal?.target_amount ?? '';
        form.target_date = goal?.target_date ?? '';
    },
);

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('update:open', false) };
    if (props.goal) {
        form.put(route('savings.update', { goal: props.goal.id }), options);
    } else {
        form.post(route('savings.store'), options);
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ goal ? 'Edit goal' : 'New goal' }}</DialogTitle>
                    <DialogDescription>What are you saving for?</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="goal-name">Name</Label>
                    <Input id="goal-name" v-model="form.name" maxlength="100" placeholder="e.g. New bike" required />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="goal-target">Target amount (PKR)</Label>
                    <Input id="goal-target" v-model="form.target_amount" type="number" step="0.01" min="0.01" required />
                    <InputError :message="form.errors.target_amount" />
                </div>
                <div class="grid gap-2">
                    <Label for="goal-date">Target date (optional)</Label>
                    <Input id="goal-date" v-model="form.target_date" type="date" />
                    <InputError :message="form.errors.target_date" />
                </div>
                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">Save</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
