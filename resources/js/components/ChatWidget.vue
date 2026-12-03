<script lang="ts">
import { ref } from 'vue';

interface Proposal {
    amount: number;
    date: string;
    category_id: number | null;
    category: string | null;
    note: string | null;
    payment_method: string;
}

interface Message {
    role: 'user' | 'assistant';
    content: string;
    proposal?: Proposal | null;
    saved?: boolean;
    failed?: boolean;
    answeredBy?: string;
}

// Kept outside the component so the conversation survives page changes.
const messages = ref<Message[]>([]);
const open = ref(false);
const model = ref(''); // empty = automatic
let owner: number | null = null;
</script>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatMoney } from '@/lib/money';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { MessageCircle, Send, X } from 'lucide-vue-next';
import { computed, nextTick, watch } from 'vue';

interface Quota {
    limit: number;
    remaining: number;
}

const page = usePage();
const enabled = computed(() => !!page.props.chat_enabled);

const quota = ref((page.props.chat_quota ?? null) as Quota | null);
watch(
    () => page.props.chat_quota,
    (value) => (quota.value = (value ?? null) as Quota | null),
);
const usedUp = computed(() => quota.value?.remaining === 0);

const models = computed(() => (page.props.chat_models ?? []) as { id: string; label: string }[]);
const labelOf = (id: string) => models.value.find((m) => m.id === id)?.label ?? id;

const userId = (page.props.auth as { user?: { id: number } } | undefined)?.user?.id ?? null;
if (owner !== userId) {
    owner = userId;
    messages.value = [];
    open.value = false;
}

const text = ref('');
const busy = ref(false);
const list = ref<HTMLElement | null>(null);

async function scrollDown() {
    await nextTick();
    list.value?.scrollTo({ top: list.value.scrollHeight });
}

async function send() {
    const message = text.value.trim();
    if (!message || busy.value || usedUp.value) return;

    const history = messages.value
        .filter((m) => !m.failed)
        .slice(-6)
        .map((m) => ({ role: m.role, content: m.content.slice(0, 2000) }));

    messages.value.push({ role: 'user', content: message });
    text.value = '';
    busy.value = true;
    scrollDown();

    const chosen = model.value;

    try {
        const { data } = await axios.post(route('chat.store'), { message, history, model: chosen || null });
        quota.value = data.quota;
        const answeredBy = labelOf(data.model) + (chosen && chosen !== data.model ? ' (backup, your choice was busy)' : '');
        messages.value.push({ role: 'assistant', content: data.reply, proposal: data.proposal, answeredBy });
    } catch (error) {
        const body = axios.isAxiosError(error) ? error.response?.data : null;
        if (body?.quota) quota.value = body.quota;
        const reason = body?.message;
        messages.value.push({ role: 'assistant', content: reason ?? 'Something went wrong. Please try again.', failed: true });
    } finally {
        busy.value = false;
        scrollDown();
    }
}

function confirmExpense(message: Message) {
    if (!message.proposal || message.saved || busy.value) return;
    const { amount, date, category_id, note, payment_method } = message.proposal;
    busy.value = true;
    router.post(
        route('expenses.store'),
        { amount, date, category_id, note, payment_method },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => (message.saved = true),
            onFinish: () => (busy.value = false),
        },
    );
}
</script>

<template>
    <template v-if="enabled">
        <button
            v-if="!open"
            type="button"
            class="fixed bottom-4 right-4 z-40 flex size-12 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg"
            aria-label="Open chat assistant"
            @click="
                open = true;
                scrollDown();
            "
        >
            <MessageCircle class="size-5" />
        </button>

        <section
            v-else
            class="fixed bottom-4 right-4 z-40 flex h-[28rem] max-h-[80vh] w-[calc(100vw-2rem)] max-w-sm flex-col rounded-xl border bg-background shadow-xl"
            aria-label="Chat assistant"
        >
            <header class="flex items-center justify-between border-b px-4 py-2">
                <div>
                    <p class="text-sm font-medium">Money assistant</p>
                    <p
                        v-if="quota"
                        class="text-xs"
                        :class="quota.remaining <= 5 ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'"
                    >
                        {{ quota.remaining }} of {{ quota.limit }} messages left today
                    </p>
                </div>
                <button type="button" aria-label="Close chat" @click="open = false"><X class="size-4" /></button>
            </header>

            <div ref="list" class="flex-1 space-y-3 overflow-y-auto p-3 text-sm">
                <p v-if="!messages.length" class="text-muted-foreground">
                    Ask "How much did I spend on grocery this month?" or say "add 500 petrol". Questions and the related data are sent to an
                    outside AI service.
                </p>
                <div v-for="(m, i) in messages" :key="i" :class="m.role === 'user' ? 'text-right' : ''">
                    <p
                        class="inline-block max-w-[85%] whitespace-pre-wrap rounded-lg px-3 py-2 text-left"
                        :class="m.role === 'user' ? 'bg-primary text-primary-foreground' : 'bg-muted'"
                    >
                        {{ m.content }}
                    </p>
                    <p v-if="m.answeredBy" class="mt-1 text-[10px] text-muted-foreground">{{ m.answeredBy }}</p>
                    <div v-if="m.proposal" class="mt-2 rounded-lg border p-3">
                        <p class="font-medium">{{ formatMoney(m.proposal.amount) }} · {{ m.proposal.category ?? 'Uncategorized' }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatDate(m.proposal.date) }} · {{ m.proposal.payment_method }}<span v-if="m.proposal.note"> · {{ m.proposal.note }}</span>
                        </p>
                        <p v-if="m.saved" class="mt-2 text-xs text-green-600 dark:text-green-400">Saved.</p>
                        <Button v-else size="sm" class="mt-2" :disabled="busy" @click="confirmExpense(m)">Confirm</Button>
                    </div>
                </div>
                <p v-if="busy" class="text-xs text-muted-foreground">Working...</p>
            </div>

            <div class="flex items-center gap-2 border-t px-3 pt-2">
                <label for="chat-model" class="text-xs text-muted-foreground">Model</label>
                <select id="chat-model" v-model="model" class="h-8 min-w-0 flex-1 rounded-md border border-input bg-background px-2 text-xs">
                    <option value="">Auto (recommended)</option>
                    <option v-for="m in models" :key="m.id" :value="m.id">{{ m.label }}</option>
                </select>
            </div>

            <form class="flex gap-2 p-3 pt-2" @submit.prevent="send">
                <Input
                    v-model="text"
                    maxlength="500"
                    :disabled="usedUp"
                    :placeholder="usedUp ? 'Daily limit reached, try tomorrow' : 'Type a question...'"
                    aria-label="Message"
                />
                <Button type="submit" size="icon" :disabled="busy || usedUp" aria-label="Send"><Send /></Button>
            </form>
        </section>
    </template>
</template>
