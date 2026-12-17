<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import Avatar from 'primevue/avatar'
import Divider from 'primevue/divider'
import { usePendingLeavesCount } from '@/composables/usePendingLeavesCount'
import {usePendingSalaryAdvancesCount} from "@/composables/usePendingSalaryAdvancesCount.js";
import {
    LayoutDashboard,
    Users, KeyRound, Building2, BadgeCheck,
    Clock, CalendarDays, CalendarCheck, CreditCard, TrendingUp,
    ChevronDown, LogOut, Banknote,
} from 'lucide-vue-next'

const props = defineProps({
    user: {
        type: Object,
        default: null,
    },
})

const emit = defineEmits(['open-password-modal', 'logged-out'])

const { pendingCount } = usePendingLeavesCount()
const { pendingSalaryAdvancesCount } = usePendingSalaryAdvancesCount()

const openMenus = ref({
    Attendance: true,
    Reports: false,
})

const isAdmin = computed(() => {
    const u = props.user
    if (!u) return false
    return u.role === 'admin' || (Array.isArray(u.roles) && u.roles.some((r) => (r.name || r) === 'admin'))
})

const currentUserName = computed(() => {
    const u = props.user
    if (!u) return 'User'
    if (u.name) return u.name
    if (u.first_name) return `${u.first_name} ${u.last_name || ''}`.trim()
    if (u.email) return u.email
    return 'User'
})

const currentUserRole = computed(() => {
    const u = props.user
    if (!u) return ''
    if (Array.isArray(u.roles) && u.roles.length) {
        const r = u.roles[0]
        return r.name || r
    }
    return u.role || ''
})

const userInitial = computed(() => currentUserName.value.charAt(0).toUpperCase())

const menuGroups = computed(() => [
    {
        title: 'OVERVIEW',
        items: [
            { label: 'Dashboard', to: '/dashboard', icon: LayoutDashboard },
        ],
    },
    {
        title: 'PEOPLE',
        items: [
            {
                label: isAdmin.value ? 'Employees' : 'My Profile',
                to: '/employees',
                icon: Users,
            },
            { label: 'Departments', to: '/departments', icon: Building2, adminOnly: true },
            { label: 'Designations', to: '/designations', icon: BadgeCheck, adminOnly: true },
            { label: 'User Accounts', to: '/user-accounts', icon: KeyRound, adminOnly: true },
        ],
    },
    {
        title: 'TIME & LEAVE',
        items: [
            {
                label: 'Attendance',
                icon: Clock,
                children: [
                    { label: 'Daily Attendance', to: '/attendance' },
                    { label: 'Monthly Attendance', to: '/attendance/monthly-report', adminOnly: true },
                ],
            },
            { label: 'Leaves', to: '/leaves', icon: CalendarDays },
            { label: 'Holidays', to: '/holidays', icon: CalendarCheck },
        ],
    },
    {
        title: 'FINANCE',
        items: [
            { label: 'Payroll', to: '/payroll', icon: CreditCard },
            { label: 'Salary Advances', to: '/salaryAdvanced', icon: Banknote },
        ],
    },
    {
        title: 'ANALYTICS',
        adminOnly: true,
        items: [
            {
                label: 'Reports',
                icon: TrendingUp,
                adminOnly: true,
                children: [
                    { label: 'Daily Report', to: '/reports/daily', adminOnly: true },
                    { label: 'Monthly Report', to: '/reports/monthly', adminOnly: true },
                    { label: 'Monthly Leave', to: '/reports/monthly-leave', adminOnly: true },
                    { label: 'Late Hours', to: '/reports/late-hours', adminOnly: true },
                ],
            },
        ],
    },
])

const visibleMenuGroups = computed(() => {
    return menuGroups.value
        .filter((group) => !group.adminOnly || isAdmin.value)
        .map((group) => ({
            ...group,
            items: group.items
                .filter((item) => !item.adminOnly || isAdmin.value)
                .map((item) => {
                    if (!item.children) return item
                    return {
                        ...item,
                        children: item.children.filter((sub) => !sub.adminOnly || isAdmin.value),
                    }
                }),
        }))
        .filter((group) => group.items.length > 0)
})

const toggleMenu = (label) => {
    openMenus.value[label] = !openMenus.value[label]
}

const signOut = async () => {
    try {
        await axios.post('/api/logout')
    } catch {
    } finally {
        localStorage.removeItem('token')
        localStorage.removeItem('user')
        delete axios.defaults.headers.common['Authorization']
        emit('logged-out')
        window.location.assign('/login')
    }
}
</script>

<template>
    <nav
        class="row-span-2 bg-ice border border-blue-200/90 rounded-lg shadow-sm flex flex-col min-h-0"
    >
        <div class="flex-1 overflow-y-auto px-1.5 py-1.5 flex flex-col gap-1">
            <div v-for="(group, gi) in visibleMenuGroups" :key="group.title">
                <Divider v-if="gi > 0" class="!my-1" />
                <h3
                    class="px-1.5 mb-0.5 text-[11px] font-semibold tracking-wider text-primary/55 uppercase"
                >
                    {{ group.title }}
                </h3>

                <div class="flex flex-col gap-0.5">
                    <template v-for="item in group.items" :key="item.label">
                        <div v-if="item.children">
                            <button
                                type="button"
                                @click="toggleMenu(item.label)"
                                class="w-full flex items-center justify-between px-1.5 py-1 rounded-md text-[13px] font-medium text-primary/85 hover:bg-ice-soft/80 hover:text-primary transition-colors cursor-pointer"
                            >
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <component :is="item.icon" class="w-4 h-4 shrink-0 text-secondary" />
                                    <span class="truncate">{{ item.label }}</span>
                                </div>
                                <ChevronDown
                                    :class="{ 'rotate-180': openMenus[item.label] }"
                                    class="w-4 h-4 text-primary/50 transition-transform duration-200 shrink-0"
                                />
                            </button>

                            <div
                                v-if="openMenus[item.label]"
                                class="mt-0.5 ml-3 flex flex-col gap-0.5 border-l border-blue-300/70 pl-1.5"
                            >
                                <a
                                    v-for="sub in item.children"
                                    :key="sub.to"
                                    :href="sub.to"
                                    class="px-1.5 py-1 rounded-md text-[12.5px] font-medium text-primary/75 hover:text-primary hover:bg-ice-soft/80 transition-colors truncate"
                                >
                                    {{ sub.label }}
                                </a>
                            </div>
                        </div>

                        <a
                            v-else
                            :href="item.to"
                            class="flex items-center justify-between gap-1.5 px-1.5 py-1 rounded-md text-[13px] font-medium text-primary/85 hover:bg-ice-soft/80 hover:text-primary transition-colors"
                        >
                            <span class="flex items-center gap-1.5 min-w-0">
                                <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                <span class="truncate">{{ item.label }}</span>
                            </span>

                            <span
                                v-if="item.to === '/leaves' && isAdmin"
                                class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-full bg-emerald-500 px-2 text-xs font-semibold leading-none text-white"
                            >
                                {{ pendingCount }}
                            </span>
                            <span
                                v-else-if="item.to === '/salaryAdvanced' && isAdmin"
                                class="inline-flex h-7 min-w-7 shrink-0 items-center justify-center rounded-full bg-amber-500 px-2 text-xs font-semibold leading-none text-white"
                            >
                                {{ pendingSalaryAdvancesCount }}
                            </span>
                        </a>
                    </template>
                </div>
            </div>
        </div>

        <div class="border-t border-blue-200/90 px-1.5 py-1.5 flex flex-col gap-1 bg-ice-soft/90 rounded-b-lg">
            <button
                type="button"
                @click="signOut"
                title="Log out"
                class="w-full flex items-center gap-1.5 px-1.5 py-1 rounded-md text-[13px] font-medium text-primary/80 hover:bg-red-50 hover:text-red-600 transition-colors cursor-pointer"
            >
                <LogOut class="w-4 h-4 shrink-0" />
                <span>Logout</span>
            </button>

            <Divider class="!my-0" />

            <button
                type="button"
                @click="emit('open-password-modal')"
                title="Click to change password"
                class="w-full flex items-center gap-2 px-1.5 py-1 rounded-md hover:bg-ice/70 transition-colors cursor-pointer text-left min-w-0"
            >
                <Avatar
                    :label="userInitial"
                    shape="circle"
                    class="!w-8 !h-8 !text-sm !bg-secondary !text-white shrink-0"
                />
                <span class="flex flex-col min-w-0 leading-tight">
                    <span class="text-[13px] font-bold text-primary truncate">{{ currentUserName }}</span>
                    <span class="text-[11px] text-primary/65 capitalize truncate">{{ currentUserRole }}</span>
                </span>
            </button>
        </div>
    </nav>
</template>
