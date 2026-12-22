<script lang="ts">
import { ref } from 'vue';

interface Proposal {
    kind?: 'expense' | 'udhaar' | 'planned' | 'income' | 'savings';
    amount: number;
    date: string;
    category_id?: number | null;
    category?: string | null;
    note: string | null;
    payment_method?: string;
    type?: 'given' | 'taken';
    person?: string;
    due_date?: string | null;
    title?: string;
    estimated_amount?: number;
    source?: string | null;
    goal_id?: number;
    goal_name?: string;
    direction?: 'add' | 'withdraw';
    affects_budget?: boolean;
}

interface Message {
    role: 'user' | 'assistant';
    content: string;
    proposal?: Proposal | null;
    saved?: boolean;
    editing?: boolean;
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
import { useVoiceInput } from '@/composables/useVoiceInput';
import { formatDate, formatMoney } from '@/lib/money';
import { PAYMENT_METHODS, type Category } from '@/types/finance';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { MessageCircle, Mic, MicOff, Pencil, Send, Trash2, X } from 'lucide-vue-next';
import { computed, nextTick, watch } from 'vue';

interface Quota {
    limit: number;
    remaining: number;
}

const page = usePage();
const enabled = computed(() => !!page.props.chat_enabled);
const categories = computed(() => (page.props.quick_categories as Category[] | undefined) ?? []);

const quota = ref((page.props.chat_quota ?? null) as Quota | null);
watch(
    () => page.props.chat_quota,
    (value) => (quota.value = (value ?? null) as Quota | null),
);
const usedUp = computed(() => quota.value?.remaining === 0);

const models = computed(() => (page.props.chat_models ?? []) as { id: string; label: string }[]);
const labelOf = (id: string) => models.value.find((m) => m.id === id)?.label ?? id;

const userId = (page.props.auth as { user?: { id: number } } | undefined)?.user?.id ?? null;
const storageKey = (id: number) => `expense_chat_state_${id}`;

function loadPersistedState(id: number) {
    try {
        const raw = localStorage.getItem(storageKey(id));
        if (!raw) return;
        const parsed = JSON.parse(raw) as { open?: boolean; messages?: Message[] };
        if (Array.isArray(parsed.messages)) {
            messages.value = parsed.messages.slice(-50);
        }
        if (typeof parsed.open === 'boolean') {
            open.value = parsed.open;
        }
    } catch {
        // Ignore corrupted storage.
    }
}

function savePersistedState() {
    if (!owner) return;
    try {
        localStorage.setItem(
            storageKey(owner),
            JSON.stringify({
                open: open.value,
                messages: messages.value.slice(-50),
            }),
        );
    } catch {
        // Ignore storage quota errors.
    }
}

if (owner !== userId) {
    owner = userId;
    messages.value = [];
    open.value = false;
    if (userId) {
        loadPersistedState(userId);
    }
}

watch([messages, open], savePersistedState, { deep: true });

function clearHistory() {
    messages.value = [];
    savePersistedState();
}

const text = ref('');
const busy = ref(false);
const list = ref<HTMLElement | null>(null);

const voice = useVoiceInput({
    lang: 'en-PK',
    onResult: (transcript) => {
        text.value = transcript;
    },
});

async function scrollDown() {
    await nextTick();
    list.value?.scrollTo({ top: list.value.scrollHeight });
}

async function send() {
    const message = text.value.trim();
    if (!message || busy.value || usedUp.value) return;

    const history = messages.value
        .filter((m) => !m.failed)
        .slice(-12)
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

function updateProposalCategory(proposal: Proposal, value: string) {
    const id = value === '' ? null : Number(value);
    proposal.category_id = id;
    proposal.category = id ? (categories.value.find((c) => c.id === id)?.name ?? null) : null;
}

function proposalTarget(proposal: Proposal): { routeName: string; payload: Record<string, string | number | boolean | null> } {
    switch (proposal.kind) {
        case 'udhaar':
            return {
                routeName: route('loans.store'),
                payload: {
                    type: proposal.type ?? 'given',
                    person: proposal.person ?? '',
                    amount: proposal.amount,
                    date: proposal.date,
                    due_date: proposal.due_date || null,
                    note: proposal.note || null,
                },
            };
        case 'planned':
            return {
                routeName: route('planned-items.store'),
                payload: {
                    title: proposal.title ?? '',
                    estimated_amount: proposal.estimated_amount ?? proposal.amount,
                    due_date: proposal.due_date ?? proposal.date,
                    category_id: proposal.category_id ?? null,
                    note: proposal.note || null,
                },
            };
        case 'income':
            return {
                routeName: route('incomes.store'),
                payload: {
                    amount: proposal.amount,
                    date: proposal.date,
                    source: proposal.source || null,
                    note: proposal.note || null,
                },
            };
        case 'savings':
            return {
                routeName: route('savings.entries.store', { goal: proposal.goal_id }),
                payload: {
                    direction: proposal.direction ?? 'add',
                    amount: proposal.amount,
                    date: proposal.date,
                    affects_budget: !!proposal.affects_budget,
                },
            };
        default:
            return {
                routeName: route('expenses.store'),
                payload: {
                    amount: proposal.amount,
                    date: proposal.date,
                    category_id: proposal.category_id ?? null,
                    note: proposal.note || null,
                    payment_method: proposal.payment_method ?? 'cash',
                },
            };
    }
}

function confirmProposal(message: Message) {
    if (!message.proposal || message.saved || busy.value) return;

    const { routeName, payload } = proposalTarget(message.proposal);

    busy.value = true;
    router.post(routeName, payload, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            message.saved = true;
            message.editing = false;
            open.value = true;
            savePersistedState();
            scrollDown();
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}
</script>

<template>
    <template v-if="enabled">
        <button
            v-if="!open"
            type="button"
            class="fixed bottom-20 right-4 z-40 flex size-12 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg md:bottom-4"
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
            class="fixed bottom-20 right-4 z-40 flex h-[28rem] max-h-[75vh] w-[calc(100vw-2rem)] max-w-sm flex-col rounded-xl border bg-background shadow-xl md:bottom-4 md:max-h-[80vh]"
            aria-label="Chat assistant"
        >
            <header class="flex items-center justify-between border-b px-4 py-2">
                <div>
                    <p class="text-sm font-medium">Money assistant</p>
                    <p v-if="quota" class="text-xs" :class="quota.remaining <= 5 ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'">
                        {{ quota.remaining }} of {{ quota.limit }} messages left today
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        v-if="messages.length"
                        type="button"
                        class="text-muted-foreground hover:text-foreground"
                        title="Clear chat history"
                        aria-label="Clear chat history"
                        @click="clearHistory"
                    >
                        <Trash2 class="size-4" />
                    </button>
                    <button type="button" aria-label="Close chat" @click="open = false"><X class="size-4" /></button>
                </div>
            </header>

            <div ref="list" class="flex-1 space-y-3 overflow-y-auto p-3 text-sm">
                <p v-if="!messages.length" class="text-muted-foreground">
                    Ask about spending, planned bills, recurring items, savings or udhaar — or say "add 500 petrol".
                </p>
                <div v-for="(m, i) in messages" :key="i" :class="m.role === 'user' ? 'text-right' : ''">
                    <p
                        class="inline-block max-w-[85%] whitespace-pre-wrap rounded-lg px-3 py-2 text-left"
                        :class="m.role === 'user' ? 'bg-primary text-primary-foreground' : 'bg-muted'"
                    >
                        {{ m.content }}
                    </p>
                    <p v-if="m.answeredBy" class="mt-1 text-[10px] text-muted-foreground">{{ m.answeredBy }}</p>

                    <div v-if="m.proposal" class="mt-2 rounded-lg border p-3 text-left">
                        <template v-if="m.editing && !m.saved">
                            <div class="space-y-2 text-xs">
                                <template v-if="m.proposal.kind === 'udhaar'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <select v-model="m.proposal.type" class="h-8 rounded border border-input bg-background px-2">
                                            <option value="given">To receive</option>
                                            <option value="taken">To pay</option>
                                        </select>
                                        <Input v-model.number="m.proposal.amount" type="number" step="0.01" min="0.01" class="h-8 text-xs" />
                                    </div>
                                    <Input v-model="m.proposal.person" placeholder="Person" class="h-8 text-xs" />
                                    <div class="grid grid-cols-2 gap-2">
                                        <Input v-model="m.proposal.date" type="date" class="h-8 text-xs" />
                                        <Input
                                            :model-value="m.proposal.due_date ?? ''"
                                            type="date"
                                            class="h-8 text-xs"
                                            @update:model-value="m.proposal.due_date = String($event) || null"
                                        />
                                    </div>
                                    <Input
                                        :model-value="m.proposal.note ?? ''"
                                        placeholder="Note"
                                        class="h-8 text-xs"
                                        @update:model-value="m.proposal.note = String($event) || null"
                                    />
                                </template>

                                <template v-else-if="m.proposal.kind === 'planned'">
                                    <Input v-model="m.proposal.title" placeholder="Title" class="h-8 text-xs" />
                                    <div class="grid grid-cols-2 gap-2">
                                        <Input
                                            v-model.number="m.proposal.estimated_amount"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            class="h-8 text-xs"
                                        />
                                        <Input
                                            :model-value="m.proposal.due_date ?? ''"
                                            type="date"
                                            class="h-8 text-xs"
                                            @update:model-value="m.proposal.due_date = String($event) || null"
                                        />
                                    </div>
                                    <select
                                        :value="m.proposal.category_id ?? ''"
                                        class="h-8 w-full rounded border border-input bg-background px-2"
                                        @change="updateProposalCategory(m.proposal, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="">Uncategorized</option>
                                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </template>

                                <template v-else-if="m.proposal.kind === 'income'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <Input v-model.number="m.proposal.amount" type="number" step="0.01" min="0.01" class="h-8 text-xs" />
                                        <Input v-model="m.proposal.date" type="date" class="h-8 text-xs" />
                                    </div>
                                    <Input
                                        :model-value="m.proposal.source ?? ''"
                                        placeholder="Source"
                                        class="h-8 text-xs"
                                        @update:model-value="m.proposal.source = String($event) || null"
                                    />
                                    <Input
                                        :model-value="m.proposal.note ?? ''"
                                        placeholder="Note"
                                        class="h-8 text-xs"
                                        @update:model-value="m.proposal.note = String($event) || null"
                                    />
                                </template>

                                <template v-else-if="m.proposal.kind === 'savings'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <select v-model="m.proposal.direction" class="h-8 rounded border border-input bg-background px-2">
                                            <option value="add">Deposit</option>
                                            <option value="withdraw">Withdraw</option>
                                        </select>
                                        <Input v-model.number="m.proposal.amount" type="number" step="0.01" min="0.01" class="h-8 text-xs" />
                                    </div>
                                    <Input v-model="m.proposal.date" type="date" class="h-8 text-xs" />
                                    <label class="flex items-center gap-1.5 text-xs">
                                        <input v-model="m.proposal.affects_budget" type="checkbox" />
                                        Adjust monthly budget
                                    </label>
                                </template>

                                <template v-else>
                                    <div class="grid grid-cols-2 gap-2">
                                        <Input v-model.number="m.proposal.amount" type="number" step="0.01" min="0.01" class="h-8 text-xs" />
                                        <Input v-model="m.proposal.date" type="date" class="h-8 text-xs" />
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <select
                                            :value="m.proposal.category_id ?? ''"
                                            class="h-8 rounded border border-input bg-background px-2"
                                            @change="updateProposalCategory(m.proposal, ($event.target as HTMLSelectElement).value)"
                                        >
                                            <option value="">Uncategorized</option>
                                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                                        </select>
                                        <select v-model="m.proposal.payment_method" class="h-8 rounded border border-input bg-background px-2">
                                            <option v-for="pm in PAYMENT_METHODS" :key="pm.value" :value="pm.value">{{ pm.label }}</option>
                                        </select>
                                    </div>
                                    <Input
                                        :model-value="m.proposal.note ?? ''"
                                        placeholder="Note"
                                        class="h-8 text-xs"
                                        @update:model-value="m.proposal.note = String($event) || null"
                                    />
                                </template>
                            </div>
                        </template>

                        <template v-else>
                            <template v-if="m.proposal.kind === 'udhaar'">
                                <p class="font-medium">
                                    Udhaar ({{ m.proposal.type === 'taken' ? 'To pay' : 'To receive' }}) · {{ formatMoney(m.proposal.amount) }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ m.proposal.person }} · {{ formatDate(m.proposal.date) }}
                                    <span v-if="m.proposal.due_date"> · Due {{ formatDate(m.proposal.due_date) }}</span>
                                    <span v-if="m.proposal.note"> · {{ m.proposal.note }}</span>
                                </p>
                            </template>
                            <template v-else-if="m.proposal.kind === 'planned'">
                                <p class="font-medium">
                                    Plan: {{ m.proposal.title }} · {{ formatMoney(m.proposal.estimated_amount ?? m.proposal.amount) }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Due {{ formatDate(m.proposal.due_date ?? m.proposal.date) }} · {{ m.proposal.category ?? 'Uncategorized' }}
                                </p>
                            </template>
                            <template v-else-if="m.proposal.kind === 'income'">
                                <p class="font-medium">Income · +{{ formatMoney(m.proposal.amount) }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ m.proposal.source ?? 'Added money' }} · {{ formatDate(m.proposal.date) }}
                                    <span v-if="m.proposal.note"> · {{ m.proposal.note }}</span>
                                </p>
                            </template>
                            <template v-else-if="m.proposal.kind === 'savings'">
                                <p class="font-medium">
                                    Savings ({{ m.proposal.direction === 'withdraw' ? 'Withdraw' : 'Deposit' }}) ·
                                    {{ formatMoney(m.proposal.amount) }}
                                </p>
                                <p class="text-xs text-muted-foreground">{{ m.proposal.goal_name }} · {{ formatDate(m.proposal.date) }}</p>
                            </template>
                            <template v-else>
                                <p class="font-medium">{{ formatMoney(m.proposal.amount) }} · {{ m.proposal.category ?? 'Uncategorized' }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatDate(m.proposal.date) }} · {{ m.proposal.payment_method
                                    }}<span v-if="m.proposal.note"> · {{ m.proposal.note }}</span>
                                </p>
                            </template>
                        </template>

                        <p v-if="m.saved" class="mt-2 text-xs text-green-600 dark:text-green-400">Saved.</p>
                        <div v-else class="mt-2 flex items-center gap-2">
                            <Button size="sm" :disabled="busy" @click="confirmProposal(m)">Confirm</Button>
                            <Button size="sm" variant="outline" :disabled="busy" @click="m.editing = !m.editing">
                                <Pencil class="mr-1 size-3" /> {{ m.editing ? 'Done' : 'Edit' }}
                            </Button>
                        </div>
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

            <form class="p-3 pt-2" @submit.prevent="send">
                <p v-if="voice.error.value" class="mb-2 text-xs text-destructive">{{ voice.error.value }}</p>
                <div class="flex gap-2">
                    <Input
                        v-model="text"
                        maxlength="500"
                        :disabled="usedUp"
                        :placeholder="
                            usedUp ? 'Daily limit reached, try tomorrow' : voice.listening.value ? 'Listening...' : 'Type or speak a question...'
                        "
                        aria-label="Message"
                    />
                    <Button
                        v-if="voice.supported"
                        type="button"
                        :variant="voice.listening.value ? 'destructive' : 'outline'"
                        size="icon"
                        :disabled="busy || usedUp"
                        :aria-label="voice.listening.value ? 'Stop voice input' : 'Speak message'"
                        @click="voice.toggle"
                    >
                        <MicOff v-if="voice.listening.value" class="animate-pulse" />
                        <Mic v-else />
                    </Button>
                    <Button type="submit" size="icon" :disabled="busy || usedUp" aria-label="Send"><Send /></Button>
                </div>
            </form>
        </section>
    </template>
</template>
