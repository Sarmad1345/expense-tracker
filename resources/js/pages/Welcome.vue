<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, ChartPie, Repeat, Wallet } from 'lucide-vue-next';

const features = [
    { icon: Wallet, title: 'Monthly budget', text: 'Set a budget, log income and see what is left every day.' },
    { icon: CalendarCheck, title: 'Planner', text: 'Plan upcoming purchases and turn them into expenses when paid.' },
    { icon: Repeat, title: 'Recurring bills', text: 'Rent, subscriptions and bills are added automatically each month.' },
    { icon: ChartPie, title: 'Reports', text: 'Category breakdowns and daily spending charts.' },
];
</script>

<template>
    <Head title="Welcome" />
    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between p-6">
            <div class="flex items-center gap-1">
                <AppLogo />
            </div>
            <nav class="flex items-center gap-2">
                <Button v-if="$page.props.auth.user" as-child>
                    <Link :href="route('dashboard')">Dashboard</Link>
                </Button>
                <template v-else>
                    <Button variant="ghost" as-child>
                        <Link :href="route('login')">Log in</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="route('register')">Register</Link>
                    </Button>
                </template>
            </nav>
        </header>

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-10 p-6">
            <div class="max-w-2xl space-y-4">
                <h1 class="text-4xl font-semibold tracking-tight">Know where your money goes.</h1>
                <p class="text-lg text-muted-foreground">
                    Track daily expenses against your monthly budget, plan purchases ahead and keep recurring bills under control.
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-for="feature in features" :key="feature.title" class="rounded-xl border bg-card p-5 text-card-foreground">
                    <component :is="feature.icon" class="mb-3 size-6 text-muted-foreground" />
                    <h2 class="font-medium">{{ feature.title }}</h2>
                    <p class="text-sm text-muted-foreground">{{ feature.text }}</p>
                </div>
            </div>
        </main>
    </div>
</template>
