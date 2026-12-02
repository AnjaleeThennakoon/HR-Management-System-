<script setup>
import { RouterLink, RouterView } from 'vue-router'
import {
    LayoutDashboard,
    Users, KeyRound, Building2, BadgeCheck,
    Clock, CalendarDays, CalendarCheck, CreditCard, TrendingUp,
} from 'lucide-vue-next'

const appName = import.meta.env.VITE_APP_NAME || 'WorkForce Pro'

// Industry Good Habit: Primary landing page එක (Dashboard) හැමතිස්සෙම navigation එකේ උඩින්ම තැබීම
const menuGroups = [
    {
        title: 'OVERVIEW',
        items: [
            { label: 'Dashboard', to: '/dashboard', icon: LayoutDashboard },
        ],
    },
    {
        title: 'PEOPLE',
        items: [
            { label: 'Employees', to: '/employees', icon: Users },
            { label: 'User Accounts', to: '/user-accounts', icon: KeyRound },
            { label: 'Departments', to: '/departments', icon: Building2 },
            { label: 'Designations', to: '/designations', icon: BadgeCheck },
        ],
    },
    {
        title: 'TIME & LEAVE',
        items: [
            { label: 'Attendance', to: '/attendance', icon: Clock },
            { label: 'Leaves', to: '/leaves', icon: CalendarDays },
            { label: 'Holidays', to: '/holidays', icon: CalendarCheck },
        ],
    },
    {
        title: 'FINANCE',
        items: [
            { label: 'Payroll', to: '/payroll', icon: CreditCard },
        ],
    },
    {
        title: 'ANALYTICS',
        items: [
            { label: 'Reports', to: '/reports', icon: TrendingUp },
        ],
    },
]
</script>

<template>
    <div class="grid grid-cols-1 md:grid-cols-12 grid-rows-[48px_1fr_36px] gap-1.5 h-screen p-1.5 bg-gray-100">
        <header class="md:col-span-10 bg-primary text-white px-4 flex items-center font-semibold rounded">
            {{ appName }}
        </header>

        <aside class="md:col-span-2 bg-secondary text-white px-4 flex items-center justify-center text-sm font-medium rounded">
            Ads
        </aside>

        <nav class="md:col-span-3 md:row-span-2 bg-white border border-gray-200 p-4 rounded overflow-y-auto flex flex-col gap-6">
            <div v-for="group in menuGroups" :key="group.title">
                <h3 class="px-3 mb-2 text-xs font-semibold tracking-wider text-gray-400 uppercase">
                    {{ group.title }}
                </h3>
                <div class="flex flex-col gap-1">
                    <RouterLink
                        v-for="item in group.items"
                        :key="item.to"
                        :to="item.to"
                        active-class="bg-primary/10 text-primary font-semibold"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors"
                    >
                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ item.label }}</span>
                    </RouterLink>
                </div>
            </div>
        </nav>

        <main class="md:col-span-9 bg-white border border-gray-200 p-5 overflow-y-auto rounded">
            <RouterView />
        </main>

        <footer class="md:col-span-9 bg-secondary text-white px-4 flex items-center justify-center text-xs rounded">
            © {{ new Date().getFullYear() }} {{ appName }}
        </footer>
    </div>
</template>
