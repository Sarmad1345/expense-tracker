<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import LoanFormDialog from '@/pages/loans/components/LoanFormDialog.vue';
import LoanPayDialog from '@/pages/loans/components/LoanPayDialog.vue';
import { type BreadcrumbItem } from '@/types';
import type { Loan, LoanPayment } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { Check, Copy, Pencil, Plus, Trash2, Users, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface PersonSummary {
    person: string;
    to_receive: number;
    to_pay: number;
    net: number;
    entries_count: number;
    overdue_count: number;
    earliest_due: string | null;
}

const props = defineProps<{
    loans: Loan[];
    by_person: PersonSummary[];
    totals: { to_receive: number; to_pay: number };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Udhaar', href: '/loans' }];

const viewMode = ref<'entries' | 'person'>('entries');
const personFilter = ref<string | null>(null);
const copiedPerson = ref<string | null>(null);
const showSettled = ref(false);

const visible = computed(() =>
    props.loans.filter((l) => {
        if (!showSettled.value && l.remaining <= 0) return false;
        if (personFilter.value && l.person.trim().toLowerCase() !== personFilter.value.trim().toLowerCase()) return false;
        return true;
    }),
);
const settledCount = computed(() => props.loans.filter((l) => l.remaining <= 0).length);
const today = todayString();

const formOpen = ref(false);
const editing = ref<Loan | null>(null);
const payOpen = ref(false);
const paying = ref<Loan | null>(null);

function openForm(loan: Loan | null = null) {
    editing.value = loan;
    formOpen.value = true;
}

function openPay(loan: Loan) {
    paying.value = loan;
    payOpen.value = true;
}

const loanToDelete = ref<Loan | null>(null);
const paymentToDelete = ref<{ loan: Loan; payment: LoanPayment } | null>(null);
const deleteBusy = ref(false);

function confirmDeleteLoan() {
    if (!loanToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('loans.destroy', { loan: loanToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (loanToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}

function confirmDeletePayment() {
    if (!paymentToDelete.value) return;
    deleteBusy.value = true;
    router.delete(
        route('loans.payments.destroy', {
            loan: paymentToDelete.value.loan.id,
            payment: paymentToDelete.value.payment.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => (paymentToDelete.value = null),
            onFinish: () => (deleteBusy.value = false),
        },
    );
}

function inspectPerson(person: string) {
    personFilter.value = person;
    viewMode.value = 'entries';
}

async function copyReminder(row: PersonSummary) {
    const duePart = row.earliest_due ? ` (due ${formatDate(row.earliest_due)})` : '';
    const text = `Assalam-o-Alaikum ${row.person}, friendly reminder for your udhaar balance of ${formatMoney(row.net)}${duePart}.`;
    try {
        await navigator.clipboard.writeText(text);
        copiedPerson.value = row.person;
        setTimeout(() => {
            if (copiedPerson.value === row.person) copiedPerson.value = null;
        }, 2000);
    } catch {
        // Ignore clipboard unavailability.
    }
}

const isOverdue = (loan: Loan) => loan.remaining > 0 && !!loan.due_date && loan.due_date < today;
const cardClass = 'rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border';
</script>

<template>
    <Head title="Udhaar" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <PageHeader
                title="Udhaar"
                description="Lending lowers that month's balance, borrowing raises it. Repayments reverse it."
            >
                <template #actions>
                    <Button @click="openForm()"><Plus /> Add udhaar</Button>
                </template>
            </PageHeader>

            <div class="grid grid-cols-2 gap-3">
                <StatCard label="To receive (lena hai)" :value="formatMoney(totals.to_receive)" tone="positive" />
                <StatCard label="To pay (dena hai)" :value="formatMoney(totals.to_pay)" tone="negative" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-lg border bg-muted/40 p-1 text-xs font-medium">
                    <button
                        type="button"
                        class="rounded-md px-3 py-1 transition-colors"
                        :class="viewMode === 'entries' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                        @click="viewMode = 'entries'"
                    >
                        Entries
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md px-3 py-1 transition-colors"
                        :class="viewMode === 'person' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                        @click="viewMode = 'person'"
                    >
                        <Users class="size-3.5" /> By person ({{ by_person.length }})
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <Button v-if="personFilter && viewMode === 'entries'" variant="outline" size="sm" @click="personFilter = null">
                        Person: {{ personFilter }} <X class="ml-1 size-3.5" />
                    </Button>
                    <label v-if="settledCount && viewMode === 'entries'" class="flex items-center gap-2 text-sm text-muted-foreground">
                        <input v-model="showSettled" type="checkbox" /> Show settled ({{ settledCount }})
                    </label>
                </div>
            </div>

            <!-- By Person View -->
            <template v-if="viewMode === 'person'">
                <p v-if="!by_person.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    No open udhaar.
                </p>
                <div v-else class="grid gap-3 lg:grid-cols-2">
                    <article v-for="row in by_person" :key="row.person" :class="cardClass">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ row.person }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ row.entries_count }} open {{ row.entries_count === 1 ? 'entry' : 'entries' }}
                                    <span v-if="row.overdue_count" class="font-medium text-destructive">
                                        · {{ row.overdue_count }} overdue
                                    </span>
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    <span v-if="row.to_receive > 0">To receive {{ formatMoney(row.to_receive) }}</span>
                                    <span v-if="row.to_receive > 0 && row.to_pay > 0"> · </span>
                                    <span v-if="row.to_pay > 0">To pay {{ formatMoney(row.to_pay) }}</span>
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p
                                    class="font-semibold tabular-nums"
                                    :class="
                                        row.net > 0
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : row.net < 0
                                              ? 'text-destructive'
                                              : 'text-muted-foreground'
                                    "
                                >
                                    {{ row.net === 0 ? 'Balanced' : formatMoney(Math.abs(row.net)) }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ row.net > 0 ? 'net lena hai' : row.net < 0 ? 'net dena hai' : 'net zero' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <Button size="sm" variant="outline" @click="inspectPerson(row.person)">View entries</Button>
                            <Button v-if="row.net > 0" size="sm" variant="ghost" @click="copyReminder(row)">
                                <Check v-if="copiedPerson === row.person" class="mr-1 size-3.5 text-emerald-600" />
                                <Copy v-else class="mr-1 size-3.5" />
                                {{ copiedPerson === row.person ? 'Copied' : 'Copy reminder' }}
                            </Button>
                        </div>
                    </article>
                </div>
            </template>

            <!-- Entries View -->
            <template v-else>
                <p v-if="!visible.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    No open udhaar.
                </p>

                <div v-else class="grid gap-3 lg:grid-cols-2">
                    <article v-for="loan in visible" :key="loan.id" :class="cardClass">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ loan.person }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ loan.type === 'given' ? 'You lent' : 'You borrowed' }} {{ formatMoney(loan.amount) }} ·
                                    {{ formatDate(loan.date) }}
                                </p>
                                <p
                                    v-if="loan.due_date"
                                    class="text-xs"
                                    :class="isOverdue(loan) ? 'text-destructive' : 'text-muted-foreground'"
                                >
                                    Due {{ formatDate(loan.due_date) }}<span v-if="isOverdue(loan)"> (overdue)</span>
                                </p>
                                <p v-if="loan.note" class="text-xs text-muted-foreground">{{ loan.note }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p
                                    class="font-semibold tabular-nums"
                                    :class="loan.type === 'given' ? 'text-emerald-600 dark:text-emerald-400' : 'text-destructive'"
                                >
                                    {{ loan.remaining > 0 ? formatMoney(loan.remaining) : 'Settled' }}
                                </p>
                                <p v-if="loan.remaining > 0" class="text-xs text-muted-foreground">remaining</p>
                            </div>
                        </div>

                        <ul v-if="loan.payments.length" class="mt-2 space-y-1 border-t pt-2 text-xs text-muted-foreground">
                            <li v-for="p in loan.payments" :key="p.id" class="flex items-center justify-between">
                                <span>{{ formatDate(p.date) }}</span>
                                <span class="flex items-center gap-2">
                                    {{ formatMoney(p.amount) }}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="size-5"
                                        title="Delete payment"
                                        aria-label="Delete payment"
                                        @click="paymentToDelete = { loan, payment: p }"
                                    >
                                        <X class="size-3" />
                                    </Button>
                                </span>
                            </li>
                        </ul>

                        <div class="mt-3 flex items-center gap-2">
                            <Button v-if="loan.remaining > 0" size="sm" variant="outline" @click="openPay(loan)">
                                {{ loan.type === 'given' ? 'Received money' : 'Paid back' }}
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="ml-auto size-8"
                                title="Edit udhaar"
                                aria-label="Edit"
                                @click="openForm(loan)"
                            >
                                <Pencil />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8 text-destructive hover:text-destructive"
                                title="Delete udhaar"
                                aria-label="Delete"
                                @click="loanToDelete = loan"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </article>
                </div>
            </template>
        </div>

        <LoanFormDialog v-model:open="formOpen" :loan="editing" />
        <LoanPayDialog v-model:open="payOpen" :loan="paying" />

        <ConfirmDialog
            :open="loanToDelete !== null"
            title="Delete udhaar entry"
            :description="loanToDelete ? `Delete the entry for ${loanToDelete.person} (${formatMoney(loanToDelete.amount)})? This action cannot be undone.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) loanToDelete = null; }"
            @confirm="confirmDeleteLoan"
        />

        <ConfirmDialog
            :open="paymentToDelete !== null"
            title="Delete payment"
            :description="paymentToDelete ? `Delete the payment of ${formatMoney(paymentToDelete.payment.amount)}? This action cannot be undone.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) paymentToDelete = null; }"
            @confirm="confirmDeletePayment"
        />
    </AppLayout>
</template>
