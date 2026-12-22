<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import SavingsEntryDialog from '@/pages/savings/components/SavingsEntryDialog.vue';
import SavingsGoalDialog from '@/pages/savings/components/SavingsGoalDialog.vue';
import { type BreadcrumbItem } from '@/types';
import type { SavingsEntry, SavingsGoal } from '@/types/finance';
import { Head, router, usePage } from '@inertiajs/vue3';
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
const entryOpen = ref(false);
const active = ref<SavingsGoal | null>(null);
const entryDirection = ref<'add' | 'withdraw'>('add');

function openForm(goal: SavingsGoal | null = null) {
    editing.value = goal;
    formOpen.value = true;
}

function openEntry(goal: SavingsGoal, direction: 'add' | 'withdraw') {
    active.value = goal;
    entryDirection.value = direction;
    entryOpen.value = true;
}

const goalToDelete = ref<SavingsGoal | null>(null);
const entryToDelete = ref<{ goal: SavingsGoal; entry: SavingsEntry } | null>(null);
const deleteBusy = ref(false);

function confirmDeleteGoal() {
    if (!goalToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('savings.destroy', { goal: goalToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (goalToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}

function confirmDeleteEntry() {
    if (!entryToDelete.value) return;
    deleteBusy.value = true;
    router.delete(
        route('savings.entries.destroy', {
            goal: entryToDelete.value.goal.id,
            entry: entryToDelete.value.entry.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => (entryToDelete.value = null),
            onFinish: () => (deleteBusy.value = false),
        },
    );
}

const percent = (g: SavingsGoal) => Math.min(100, Math.round((g.saved / g.target_amount) * 100));
</script>

<template>
    <Head title="Savings" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader
                title="Savings goals"
                description="Set a target and track what you put aside. Optionally adjust your monthly budget per entry."
            >
                <template #actions>
                    <Button @click="openForm()"><Plus /> New goal</Button>
                </template>
            </PageHeader>

            <p v-if="entryError" class="text-sm text-destructive">{{ entryError }}</p>

            <p v-if="!goals.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                No savings goals yet.
            </p>

            <div v-else class="grid gap-3 lg:grid-cols-2">
                <article
                    v-for="g in goals"
                    :key="g.id"
                    class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border"
                >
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
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="size-5"
                                    title="Delete entry"
                                    aria-label="Delete entry"
                                    @click="entryToDelete = { goal: g, entry: e }"
                                >
                                    <X class="size-3" />
                                </Button>
                            </span>
                        </li>
                    </ul>

                    <div class="mt-3 flex items-center gap-2">
                        <Button size="sm" @click="openEntry(g, 'add')">Add money</Button>
                        <Button v-if="g.saved > 0" size="sm" variant="outline" @click="openEntry(g, 'withdraw')">Take out</Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="ml-auto size-8"
                            title="Edit goal"
                            aria-label="Edit"
                            @click="openForm(g)"
                        >
                            <Pencil />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 text-destructive hover:text-destructive"
                            title="Delete goal"
                            aria-label="Delete"
                            @click="goalToDelete = g"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </article>
            </div>
        </div>

        <SavingsGoalDialog v-model:open="formOpen" :goal="editing" />
        <SavingsEntryDialog v-model:open="entryOpen" :goal="active" :direction="entryDirection" />

        <ConfirmDialog
            :open="goalToDelete !== null"
            title="Delete savings goal"
            :description="goalToDelete ? `Delete the goal '${goalToDelete.name}' and its history? This action cannot be undone.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) goalToDelete = null; }"
            @confirm="confirmDeleteGoal"
        />

        <ConfirmDialog
            :open="entryToDelete !== null"
            title="Delete savings entry"
            :description="entryToDelete ? `Delete this entry of ${formatMoney(Math.abs(entryToDelete.entry.amount))}? This action cannot be undone.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) entryToDelete = null; }"
            @confirm="confirmDeleteEntry"
        />
    </AppLayout>
</template>
