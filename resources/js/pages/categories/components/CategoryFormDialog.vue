<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Category } from '@/types/finance';
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

export type CategoryWithSpent = Category & { spent: number; expenses_count: number };

const PRESET_COLORS = ['#16a34a', '#ea580c', '#dc2626', '#2563eb', '#db2777', '#0891b2', '#7c3aed', '#ca8a04', '#64748b'];

interface Props {
    open: boolean;
    category: CategoryWithSpent | null;
    defaultColor: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const form = useForm({
    name: '',
    color: '#64748b',
    icon: '',
    monthly_limit: '' as number | string,
});

watch(
    () => [props.open, props.category, props.defaultColor] as const,
    ([open, category, defaultColor]) => {
        if (!open) return;
        form.clearErrors();
        form.name = category?.name ?? '';
        form.color = category?.color ?? defaultColor;
        form.icon = category?.icon ?? '';
        form.monthly_limit = category?.monthly_limit ?? '';
    },
);

function submit() {
    const options = { preserveScroll: true, onSuccess: () => emit('update:open', false) };
    const payload = form.transform((data) => ({
        ...data,
        icon: data.icon || null,
        monthly_limit: data.monthly_limit === '' ? null : data.monthly_limit,
    }));

    if (props.category) {
        payload.put(route('categories.update', { category: props.category.id }), options);
    } else {
        payload.post(route('categories.store'), options);
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <form class="space-y-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ category ? 'Edit category' : 'Add category' }}</DialogTitle>
                    <DialogDescription>Group your expenses and optionally set a monthly limit.</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="cat-name">Name</Label>
                    <Input id="cat-name" v-model="form.name" maxlength="50" required placeholder="e.g. Grocery" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="cat-color">Color</Label>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-for="color in PRESET_COLORS"
                            :key="color"
                            type="button"
                            size="icon"
                            variant="ghost"
                            class="size-7 rounded-full p-0 ring-offset-2 ring-offset-background transition hover:opacity-90"
                            :class="form.color.toLowerCase() === color ? 'ring-2 ring-foreground' : ''"
                            :style="{ backgroundColor: color }"
                            :title="`Use color ${color}`"
                            :aria-label="`Use color ${color}`"
                            @click="form.color = color"
                        />
                        <input
                            id="cat-color"
                            v-model="form.color"
                            type="color"
                            class="h-8 w-10 cursor-pointer rounded-md border border-input bg-background p-0.5"
                            aria-label="Custom color"
                        />
                    </div>
                    <InputError :message="form.errors.color" />
                </div>

                <div class="grid gap-2">
                    <Label for="cat-limit">Monthly limit (PKR, optional)</Label>
                    <Input id="cat-limit" v-model="form.monthly_limit" type="number" inputmode="decimal" min="0" step="0.01" placeholder="No limit" />
                    <InputError :message="form.errors.monthly_limit" />
                </div>

                <div class="grid gap-2">
                    <Label for="cat-icon">Icon name (optional)</Label>
                    <Input id="cat-icon" v-model="form.icon" maxlength="50" placeholder="e.g. shopping-cart" />
                    <InputError :message="form.errors.icon" />
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="secondary" @click="emit('update:open', false)">Cancel</Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ category ? 'Save changes' : 'Add category' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
