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
}

// Kept outside the component so the conversation survives page changes.
const messages = ref<Message[]>([]);
const open = ref(false);
let owner: number | null = null;
</script>

<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatMoney } from '@/lib/money';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { MessageCircle, Send, X } from 'lucide-vue-next';
import { computed, nextTick } from 'vue';

const page = usePage();
const enabled = computed(() => !!page.props.chat_enabled);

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
    if (!message || busy.value) return;

    const history = messages.value
        .filter((m) => !m.failed)
        .slice(-6)
        .map((m) => ({ role: m.role, content: m.content.slice(0, 2000) }));

    messages.value.push({ role: 'user', content: message });
    text.value = '';
    busy.value = true;
    scrollDown();

    try {
        const { data } = await axios.post(route('chat.store'), { message, history });
        messages.value.push({ role: 'assistant', content: data.reply, proposal: data.proposal });
    } catch (error) {
        const reason = axios.isAxiosError(error) ? error.response?.data?.message : null;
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
                <p class="text-sm font-medium">Money assistant</p>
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

            <form class="flex gap-2 border-t p-3" @submit.prevent="send">
                <Input v-model="text" maxlength="500" placeholder="Type a question..." aria-label="Message" />
                <Button type="submit" size="icon" :disabled="busy" aria-label="Send"><Send /></Button>
            </form>
        </section>
    </template>
</template>
