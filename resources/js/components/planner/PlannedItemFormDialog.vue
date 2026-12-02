<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayString } from '@/lib/money';
import type { Category, PlannedItem } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    categories: Category[];
    /** Pass an item to edit it; omit to create a new one. */
    item?: PlannedItem | null;
    /** Pre-filled due date for new items. */
    defaultDate?: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const isEdit = computed(() => !!props.item);

const form = useForm<{
    title: string;
    estimated_amount: string | number;
    due_date: string;
    category_id: number | null;
    note: string;
}>({
    title: '',
    estimated_amount: '',
    due_date: todayString(),
    category_id: null,
    note: '',
});

function fill() {
    form.clearErrors();
    form.title = props.item?.title ?? '';
    form.estimated_amount = props.item?.estimated_amount ?? '';
    form.due_date = props.item?.due_date ?? props.defaultDate ?? todayString();
    form.category_id = props.item?.category_id ?? null;
    form.note = props.item?.note ?? '';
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
        form.put(route('planned-items.update', { plannedItem: props.item.id }), options);
    } else {
        form.post(route('planned-items.store'), options);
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
                    <DialogTitle>{{ isEdit ? 'Edit plan' : 'Plan an expense' }}</DialogTitle>
                    <DialogDescription>Something you expect to pay later, like a bill or a purchase.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="plan-title">What is it?</Label>
                    <Input id="plan-title" v-model="form.title" maxlength="100" required autofocus placeholder="e.g. Electricity bill" />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="plan-amount">Estimated (PKR)</Label>
                        <Input
                            id="plan-amount"
                            v-model="form.estimated_amount"
                            type="number"
                            inputmode="decimal"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="0"
                        />
                        <InputError :message="form.errors.estimated_amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="plan-date">Due date</Label>
                        <Input id="plan-date" v-model="form.due_date" type="date" required />
                        <InputError :message="form.errors.due_date" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="plan-category">Category</Label>
                    <select id="plan-category" v-model="form.category_id" :class="selectClass">
                        <option :value="null">No category</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <InputError :message="form.errors.category_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="plan-note">Note</Label>
                    <Input id="plan-note" v-model="form.note" maxlength="255" placeholder="Optional" />
                    <InputError :message="form.errors.note" />
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="open = false">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Save changes' : 'Add plan' }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
