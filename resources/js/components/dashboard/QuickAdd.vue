<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useVoiceInput } from '@/composables/useVoiceInput';
import { formatMoney } from '@/lib/money';
import { parseQuickExpense } from '@/lib/quickExpenseParser';
import type { Category } from '@/types/finance';
import { useForm, usePage } from '@inertiajs/vue3';
import { Mic, MicOff, Zap } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        added?: string | null;
        categories?: Pick<Category, 'id' | 'name' | 'color'>[];
        autofocus?: boolean;
        bare?: boolean;
    }>(),
    {
        added: null,
        categories: undefined,
        autofocus: false,
        bare: false,
    },
);

const emit = defineEmits<{ (e: 'added'): void }>();

const page = usePage();
const form = useForm({ text: '' });

const availableCategories = computed(
    () => props.categories ?? ((page.props.quick_categories as Pick<Category, 'id' | 'name' | 'color'>[] | undefined) ?? []),
);

const flashAdded = computed(
    () => props.added ?? ((page.props.flash as { quick_added?: string | null } | undefined)?.quick_added ?? null),
);

const preview = computed(() => parseQuickExpense(form.text, availableCategories.value));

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
    form.post(route('expenses.quick'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('added');
        },
    });
}
</script>

<template>
    <form
        :class="bare ? '' : 'rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border'"
        @submit.prevent="submit"
    >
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
                :autofocus="autofocus"
                :placeholder="voice.listening.value ? 'Listening...' : '500 grocery milk #home'"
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

        <!-- Live parsed preview -->
        <div v-if="preview" class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
            <span class="rounded-md bg-primary/10 px-2 py-0.5 font-semibold text-primary tabular-nums">
                {{ formatMoney(preview.amount) }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5">
                <span class="size-2 rounded-full" :style="{ backgroundColor: preview.category?.color ?? '#64748b' }" />
                {{ preview.category?.name ?? 'Uncategorized' }}
            </span>
            <span class="rounded-md bg-muted px-2 py-0.5 text-muted-foreground">{{ preview.dateLabel }}</span>
            <span class="rounded-md bg-muted px-2 py-0.5 text-muted-foreground">{{ preview.paymentLabel }}</span>
            <span
                v-for="tag in preview.tags"
                :key="tag"
                class="rounded-md bg-muted px-2 py-0.5 text-muted-foreground"
            >
                #{{ tag }}
            </span>
            <span v-if="preview.note" class="truncate text-muted-foreground">“{{ preview.note }}”</span>
        </div>
        <p v-else-if="form.text.trim() && !form.errors.text" class="mt-2 text-xs text-amber-600 dark:text-amber-400">
            Start or end with an amount, e.g. "500 grocery milk".
        </p>

        <InputError class="mt-2" :message="form.errors.text || voice.error.value || undefined" />
        <p v-if="!bare && flashAdded && !form.errors.text" class="mt-2 text-xs text-green-600 dark:text-green-400">Added: {{ flashAdded }}</p>
        <p class="mt-2 text-xs text-muted-foreground">
            Amount + category + note. Optional: "kal" for yesterday, "card" / "jazzcash", or "#tag".
        </p>
    </form>
</template>
