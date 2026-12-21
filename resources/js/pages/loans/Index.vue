<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import type { Loan, LoanPayment, LoanType } from '@/types/finance';
import { Head, router, useForm } from '@inertiajs/vue3';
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
const form = useForm({
    type: 'given' as LoanType,
    person: '',
    amount: '' as string | number,
    date: today,
    due_date: '',
    note: '',
});

function openForm(loan: Loan | null = null) {
    editing.value = loan;
    form.clearErrors();
    form.type = loan?.type ?? 'given';
    form.person = loan?.person ?? '';
    form.amount = loan?.amount ?? '';
    form.date = loan?.date ?? today;
    form.due_date = loan?.due_date ?? '';
    form.note = loan?.note ?? '';
    formOpen.value = true;
}

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (formOpen.value = false) };
    if (editing.value) {
        form.put(route('loans.update', { loan: editing.value.id }), options);
    } else {
        form.post(route('loans.store'), options);
    }
}

const paying = ref<Loan | null>(null);
const payOpen = ref(false);
const payForm = useForm({ amount: '' as string | number, date: today });

function openPay(loan: Loan) {
    paying.value = loan;
    payForm.clearErrors();
    payForm.amount = loan.remaining;
    payForm.date = today;
    payOpen.value = true;
}

function submitPay() {
    if (!paying.value) return;
    payForm.post(route('loans.pay', { loan: paying.value.id }), { preserveScroll: true, onSuccess: () => (payOpen.value = false) });
}

function remove(loan: Loan) {
    if (!confirm(`Delete the entry for ${loan.person} (${formatMoney(loan.amount)})?`)) return;
    router.delete(route('loans.destroy', { loan: loan.id }), { preserveScroll: true });
}

function removePayment(loan: Loan, payment: LoanPayment) {
    if (!confirm(`Delete the payment of ${formatMoney(payment.amount)}?`)) return;
    router.delete(route('loans.payments.destroy', { loan: loan.id, payment: payment.id }), { preserveScroll: true });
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

const selectClass = 'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
const cardClass = 'rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border';
</script>

<template>
    <Head title="Udhaar" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Udhaar</h1>
                    <p class="text-sm text-muted-foreground">Lending lowers that month's balance, borrowing raises it. Repayments reverse it.</p>
                </div>
                <Button @click="openForm()"><Plus /> Add udhaar</Button>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div :class="cardClass">
                    <p class="text-xs text-muted-foreground">To receive (lena hai)</p>
                    <p class="mt-1 text-xl font-semibold text-green-600 dark:text-green-400">{{ formatMoney(totals.to_receive) }}</p>
                </div>
                <div :class="cardClass">
                    <p class="text-xs text-muted-foreground">To pay (dena hai)</p>
                    <p class="mt-1 text-xl font-semibold text-red-600 dark:text-red-400">{{ formatMoney(totals.to_pay) }}</p>
                </div>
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
                <p v-if="!by_person.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">No open udhaar.</p>
                <div v-else class="grid gap-3 lg:grid-cols-2">
                    <article v-for="row in by_person" :key="row.person" :class="cardClass">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ row.person }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ row.entries_count }} open {{ row.entries_count === 1 ? 'entry' : 'entries' }}
                                    <span v-if="row.overdue_count" class="font-medium text-red-600 dark:text-red-400">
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
                                            ? 'text-green-600 dark:text-green-400'
                                            : row.net < 0
                                              ? 'text-red-600 dark:text-red-400'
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
                                <Check v-if="copiedPerson === row.person" class="mr-1 size-3.5 text-green-600" />
                                <Copy v-else class="mr-1 size-3.5" />
                                {{ copiedPerson === row.person ? 'Copied' : 'Copy reminder' }}
                            </Button>
                        </div>
                    </article>
                </div>
            </template>

            <!-- Entries View -->
            <template v-else>
                <p v-if="!visible.length" class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">No open udhaar.</p>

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
                                    :class="isOverdue(loan) ? 'text-red-600 dark:text-red-400' : 'text-muted-foreground'"
                                >
                                    Due {{ formatDate(loan.due_date) }}<span v-if="isOverdue(loan)"> (overdue)</span>
                                </p>
                                <p v-if="loan.note" class="text-xs text-muted-foreground">{{ loan.note }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p
                                    class="font-semibold tabular-nums"
                                    :class="loan.type === 'given' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'"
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
                                    <button type="button" aria-label="Delete payment" @click="removePayment(loan, p)"><X class="size-3" /></button>
                                </span>
                            </li>
                        </ul>

                        <div class="mt-3 flex items-center gap-2">
                            <Button v-if="loan.remaining > 0" size="sm" variant="outline" @click="openPay(loan)">
                                {{ loan.type === 'given' ? 'Received money' : 'Paid back' }}
                            </Button>
                            <Button variant="ghost" size="icon" class="ml-auto size-8" aria-label="Edit" @click="openForm(loan)"><Pencil /></Button>
                            <Button variant="ghost" size="icon" class="size-8 text-red-600" aria-label="Delete" @click="remove(loan)"
                                ><Trash2
                            /></Button>
                        </div>
                    </article>
                </div>
            </template>
        </div>

        <Dialog v-model:open="formOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit udhaar' : 'Add udhaar' }}</DialogTitle>
                        <DialogDescription>Who, how much and when.</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="loan-type">Type</Label>
                        <select id="loan-type" v-model="form.type" :class="selectClass">
                            <option value="given">I lent money (lena hai)</option>
                            <option value="taken">I borrowed money (dena hai)</option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="loan-person">Person</Label>
                        <Input id="loan-person" v-model="form.person" maxlength="100" required />
                        <InputError :message="form.errors.person" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="loan-amount">Amount (PKR)</Label>
                        <Input id="loan-amount" v-model="form.amount" type="number" step="0.01" min="0.01" required />
                        <InputError :message="form.errors.amount" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="loan-date">Date</Label>
                            <Input id="loan-date" v-model="form.date" type="date" required />
                            <InputError :message="form.errors.date" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="loan-due">Due date (optional)</Label>
                            <Input id="loan-due" v-model="form.due_date" type="date" />
                            <InputError :message="form.errors.due_date" />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="loan-note">Note</Label>
                        <Input id="loan-note" v-model="form.note" maxlength="255" />
                        <InputError :message="form.errors.note" />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button type="button" variant="secondary" @click="formOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="payOpen">
            <DialogContent class="sm:max-w-sm">
                <form class="space-y-4" @submit.prevent="submitPay">
                    <DialogHeader>
                        <DialogTitle>{{ paying?.type === 'given' ? 'Money received' : 'Money paid back' }}</DialogTitle>
                        <DialogDescription>{{ paying?.person }} · remaining {{ formatMoney(paying?.remaining ?? 0) }}</DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="pay-amount">Amount (PKR)</Label>
                        <Input id="pay-amount" v-model="payForm.amount" type="number" step="0.01" min="0.01" required />
                        <InputError :message="payForm.errors.amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="pay-date">Date</Label>
                        <Input id="pay-date" v-model="payForm.date" type="date" required />
                        <InputError :message="payForm.errors.date" />
                    </div>
                    <DialogFooter class="gap-2">
                        <Button type="button" variant="secondary" @click="payOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="payForm.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
