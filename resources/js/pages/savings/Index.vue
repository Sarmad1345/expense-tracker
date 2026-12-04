<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import type { SavingsEntry, SavingsGoal } from '@/types/finance';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    goals: SavingsGoal[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Savings', href: '/savings' }];
const page = usePage();
const entryError = computed(() => (page.props.errors as Record<string, string> | undefined)?.entry);
const today = todayString();

const formOpen = ref(false);
const editing = ref<SavingsGoal | null>(null);
const form = useForm({ name: '', target_amount: '' as string | number, target_date: '' });

function openForm(goal: SavingsGoal | null = null) {
    editing.value = goal;
    form.clearErrors();
    form.name = goal?.name ?? '';
    form.target_amount = goal?.target_amount ?? '';
    form.target_date = goal?.target_date ?? '';
    formOpen.value = true;
}

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (formOpen.value = false) };
    if (editing.value) {
        form.put(route('savings.update', { goal: editing.value.id }), options);
    } else {
        form.post(route('savings.store'), options);
    }
}

const entryOpen = ref(false);
const active = ref<SavingsGoal | null>(null);
const entryForm = useForm({ direction: 'add' as 'add' | 'withdraw', amount: '' as string | number, date: today, affects_budget: false });

function openEntry(goal: SavingsGoal, direction: 'add' | 'withdraw') {
    active.value = goal;
    entryForm.clearErrors();
    entryForm.direction = direction;
    entryForm.amount = '';
    entryForm.date = today;
    entryForm.affects_budget = false;
    entryOpen.value = true;
}

function submitEntry() {
    if (!active.value) return;
    entryForm.post(route('savings.entries.store', { goal: active.value.id }), {
        preserveScroll: true,
        onSuccess: () => (entryOpen.value = false),
    });
}

function remove(goal: SavingsGoal) {
    if (!confirm(`Delete the goal "${goal.name}" and its history?`)) return;
    router.delete(route('savings.destroy', { goal: goal.id }), { preserveScroll: true });
}

function removeEntry(goal: SavingsGoal, entry: SavingsEntry) {
    if (!confirm(`Delete this entry of ${formatMoney(entry.amount)}?`)) return;
    router.delete(route('savings.entries.destroy', { goal: goal.id, entry: entry.id }), { preserveScroll: true });
}

const percent = (g: SavingsGoal) => Math.min(100, Math.round((g.saved / g.target_amount) * 100));
</script>

<template>
    <Head title="Savings" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Savings goals</h1>
                    <p class="text-sm text-muted-foreground">
                        Set a target and track what you put aside. Optionally adjust your monthly budget per entry.
                    </p>
                </div>
                <Button @click="openForm()"><Plus /> New goal</Button>
            </div>

            <p v-if="entryError" class="text-sm text-red-600 dark:text-red-400">{{ entryError }}</p>

            <p v-if="!goals.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">No savings goals yet.</p>

            <div v-else class="grid gap-3 lg:grid-cols-2">
                <article v-for="g in goals" :key="g.id" class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ g.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatMoney(g.saved) }} of {{ formatMoney(g.target_amount) }}
                                <span v-if="g.target_date"> · by {{ formatDate(g.target_date) }}</span>
                            </p>
                        </div>
                        <span class="shrink-0 text-lg font-semibold tabular-nums">{{ percent(g) }}%</span>
                    </div>

                    <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-muted">
                        <div class="h-full rounded-full bg-green-500" :style="{ width: `${percent(g)}%` }" />
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        <template v-if="g.saved >= g.target_amount">Goal reached.</template>
                        <template v-else>
                            {{ formatMoney(g.target_amount - g.saved) }} left
                            <span v-if="g.monthly_needed"> · save {{ formatMoney(g.monthly_needed) }} per month</span>
                            <span v-else-if="g.target_date && g.target_date < today"> · target date has passed</span>
                        </template>
                    </p>

                    <ul v-if="g.entries.length" class="mt-2 max-h-32 space-y-1 overflow-y-auto border-t pt-2 text-xs text-muted-foreground">
                        <li v-for="e in g.entries" :key="e.id" class="flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <span>{{ formatDate(e.date) }}</span>
                                <span v-if="e.affects_budget" class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium">Budget</span>
                            </span>
                            <span class="flex items-center gap-2">
                                {{ e.amount > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(e.amount)) }}
                                <button type="button" aria-label="Delete entry" @click="removeEntry(g, e)"><X class="size-3" /></button>
                            </span>
                        </li>
                    </ul>

                    <div class="mt-3 flex items-center gap-2">
                        <Button size="sm" @click="openEntry(g, 'add')">Add money</Button>
                        <Button v-if="g.saved > 0" size="sm" variant="outline" @click="openEntry(g, 'withdraw')">Take out</Button>
                        <Button variant="ghost" size="icon" class="ml-auto size-8" aria-label="Edit" @click="openForm(g)"><Pencil /></Button>
                        <Button variant="ghost" size="icon" class="size-8 text-red-600" aria-label="Delete" @click="remove(g)"><Trash2 /></Button>
                    </div>
                </article>
            </div>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent class="sm:max-w-md">
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit goal' : 'New goal' }}</DialogTitle>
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
                        <Button type="button" variant="secondary" @click="formOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="entryOpen">
            <DialogContent class="sm:max-w-sm">
                <form class="space-y-4" @submit.prevent="submitEntry">
                    <DialogHeader>
                        <DialogTitle>{{ entryForm.direction === 'add' ? 'Add money' : 'Take out money' }}</DialogTitle>
                        <DialogDescription>{{ active?.name }}</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="entry-amount">Amount (PKR)</Label>
                        <Input id="entry-amount" v-model="entryForm.amount" type="number" step="0.01" min="0.01" required />
                        <InputError :message="entryForm.errors.amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="entry-date">Date</Label>
                        <Input id="entry-date" v-model="entryForm.date" type="date" required />
                        <InputError :message="entryForm.errors.date" />
                    </div>
                    <label class="flex items-start gap-2.5 rounded-lg border p-3 text-sm">
                        <input v-model="entryForm.affects_budget" type="checkbox" class="mt-0.5 size-4 rounded border-input" />
                        <span>
                            <span class="block font-medium">Adjust this month's available balance</span>
                            <span class="block text-xs text-muted-foreground">
                                {{
                                    entryForm.direction === 'add'
                                        ? "Reduces that month's remaining budget balance."
                                        : "Adds back to that month's remaining budget balance."
                                }}
                            </span>
                        </span>
                    </label>
                    <DialogFooter class="gap-2">
                        <Button type="button" variant="secondary" @click="entryOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="entryForm.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
