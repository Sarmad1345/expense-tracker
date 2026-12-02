<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useForm } from '@inertiajs/vue3';
import { Zap } from 'lucide-vue-next';

defineProps<{
    added: string | null;
}>();

const form = useForm({ text: '' });

function submit() {
    if (!form.text.trim()) return;
    form.post(route('expenses.quick'), { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <form class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border" @submit.prevent="submit">
        <p class="text-sm font-medium">Quick add</p>
        <div class="mt-2 flex gap-2">
            <Input v-model="form.text" maxlength="255" placeholder="500 grocery milk" aria-label="Quick add expense" />
            <Button type="submit" :disabled="form.processing"><Zap /> Add</Button>
        </div>
        <InputError class="mt-2" :message="form.errors.text" />
        <p v-if="added && !form.errors.text" class="mt-2 text-xs text-green-600 dark:text-green-400">Added: {{ added }}</p>
        <p class="mt-2 text-xs text-muted-foreground">Amount + category + note. Optional: "kal" for yesterday, "card" or "jazzcash" for payment.</p>
    </form>
</template>
