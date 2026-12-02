<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { CalendarCheck, CalendarDays, ChartPie, HandCoins, LayoutGrid, PiggyBank, Receipt, Repeat, Tags, Wallet } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    { title: 'Expenses', href: '/expenses', icon: Receipt },
    { title: 'Budget & Income', href: '/budget', icon: Wallet },
    { title: 'Calendar', href: '/calendar', icon: CalendarDays },
    { title: 'Planner', href: '/planner', icon: CalendarCheck },
    { title: 'Recurring', href: '/recurring', icon: Repeat },
    { title: 'Udhaar', href: '/loans', icon: HandCoins },
    { title: 'Savings', href: '/savings', icon: PiggyBank },
    { title: 'Reports', href: '/reports', icon: ChartPie },
    { title: 'Categories', href: '/categories', icon: Tags },
];

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
