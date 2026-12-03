<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useVoiceInput } from '@/composables/useVoiceInput';
import { useForm } from '@inertiajs/vue3';
import { Mic, MicOff, Zap } from 'lucide-vue-next';

defineProps<{
    added: string | null;
}>();

const form = useForm({ text: '' });

const voice = useVoiceInput({
    lang: 'en-PK',
    onResult: (transcript) => {
        form.text = transcript;
    },
});

function toggleVoiceLang() {
    voice.lang.value = voice.lang.value === 'en-PK' ? 'ur-PK' : 'en-PK';
}

function submit() {
    if (!form.text.trim()) return;
    form.post(route('expenses.quick'), { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <form class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border" @submit.prevent="submit">
        <div class="flex items-center justify-between">
            <p class="text-sm font-medium">Quick add</p>
            <button
                v-if="voice.supported"
                type="button"
                class="text-xs text-muted-foreground hover:text-foreground"
                title="Switch voice language"
                @click="toggleVoiceLang"
            >
                {{ voice.lang.value === 'en-PK' ? 'Voice: EN' : 'Voice: UR' }}
            </button>
        </div>
        <div class="mt-2 flex gap-2">
            <Input
                v-model="form.text"
                maxlength="255"
                :placeholder="voice.listening.value ? 'Listening...' : '500 grocery milk'"
                aria-label="Quick add expense"
            />
            <Button
                v-if="voice.supported"
                type="button"
                :variant="voice.listening.value ? 'destructive' : 'outline'"
                size="icon"
                :aria-label="voice.listening.value ? 'Stop voice input' : 'Start voice input'"
                @click="voice.toggle"
            >
                <MicOff v-if="voice.listening.value" class="animate-pulse" />
                <Mic v-else />
            </Button>
            <Button type="submit" :disabled="form.processing"><Zap /> Add</Button>
        </div>
        <InputError class="mt-2" :message="form.errors.text || voice.error.value || undefined" />
        <p v-if="added && !form.errors.text" class="mt-2 text-xs text-green-600 dark:text-green-400">Added: {{ added }}</p>
        <p class="mt-2 text-xs text-muted-foreground">Amount + category + note. Optional: "kal" for yesterday, "card" or "jazzcash" for payment.</p>
    </form>
</template>
