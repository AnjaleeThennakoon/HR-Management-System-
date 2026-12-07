<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import axios from 'axios'
import Avatar from 'primevue/avatar'
import Divider from 'primevue/divider'
import ChangePasswordModal from './ChangePasswordModal.vue'
import {
    LayoutDashboard,
    Users, KeyRound, Building2, BadgeCheck,
    Clock, CalendarDays, CalendarCheck, CreditCard, TrendingUp,
    ChevronDown, LogOut,
} from 'lucide-vue-next'

const router = useRouter()
const appName = import.meta.env.VITE_APP_NAME || 'WorkForce Pro'
const openMenus = ref({
    Attendance: true,
    Reports: false,
})

const getStoredUser = () => {
    try {
        const raw = localStorage.getItem('user')
        return raw ? JSON.parse(raw) : null
    } catch {
        return null
    }
}

const currentUser = ref(getStoredUser())
const isPasswordModalOpen = ref(false)

const isAdmin = computed(() => {
    const u = currentUser.value
    if (!u) return false
    if (Array.isArray(u.roles)) {
        return u.roles.some((r) => (r.name || r) === 'admin')
    }
    return u.role === 'admin'
})

const currentUserName = computed(() => {
    const u = currentUser.value
    if (!u) return 'User'
    if (u.name) return u.name
    if (u.first_name) return `${u.first_name} ${u.last_name || ''}`.trim()
    if (u.email) return u.email
    return 'User'
})

const currentUserRole = computed(() => {
    const u = currentUser.value
    if (!u) return ''
    if (Array.isArray(u.roles) && u.roles.length) {
        const r = u.roles[0]
        return r.name || r
    }
    return u.role || ''
})

const userInitial = computed(() => currentUserName.value.charAt(0).toUpperCase())

const menuGroups = [
    {
        title: 'OVERVIEW',
        items: [
            { label: 'Dashboard', to: '/dashboard', icon: LayoutDashboard },
        ],
    },
    {
        title: 'PEOPLE',
        adminOnly: true,
        items: [
            { label: 'Employees', to: '/employees', icon: Users, adminOnly: true },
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
]

const visibleMenuGroups = computed(() => {
    return menuGroups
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

const fetchCurrentUser = async () => {
    try {
        const response = await axios.get('/api/profile')
        const userData = response.data.user || response.data.data || response.data
        if (userData && typeof userData === 'object') {
            currentUser.value = userData
            localStorage.setItem('user', JSON.stringify(userData))
        }
    } catch {
    }
}

const signOut = async () => {
    try {
        await axios.post('/api/logout')
    } catch {
    } finally {
        localStorage.removeItem('token')
        localStorage.removeItem('user')
        delete axios.defaults.headers.common['Authorization']
        currentUser.value = null
        router.push('/login')
    }
}

onMounted(fetchCurrentUser)
</script>

<template>
    <div
        class="grid grid-cols-1 md:grid-cols-[195px_1fr] grid-rows-[40px_1fr_26px] gap-2 h-screen p-2 bg-gradient-to-br from-slate-100 to-white"
    >
        <header
            class="md:col-span-2 bg-primary text-white px-3 flex items-center font-semibold rounded-lg shadow-sm"
        >
            <span class="tracking-wide">{{ appName }}</span>
        </header>

        <nav
            class="row-span-2 bg-ice border border-slate-200 rounded-lg shadow-sm flex flex-col min-h-0"
        >
            <div class="flex-1 overflow-y-auto px-1.5 py-1.5 flex flex-col gap-1">
                <div v-for="(group, gi) in visibleMenuGroups" :key="group.title">
                    <Divider v-if="gi > 0" class="!my-1" />
                    <h3
                        class="px-1.5 mb-0.5 text-[11px] font-semibold tracking-wider text-slate-400 uppercase"
                    >
                        {{ group.title }}
                    </h3>

                    <div class="flex flex-col gap-0.5">
                        <template v-for="item in group.items" :key="item.label">
                            <div v-if="item.children">
                                <button
                                    type="button"
                                    @click="toggleMenu(item.label)"
                                    class="w-full flex items-center justify-between px-1.5 py-1 rounded-md text-[13px] font-medium text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                                >
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                        <span class="truncate">{{ item.label }}</span>
                                    </div>
                                    <ChevronDown
                                        :class="{ 'rotate-180': openMenus[item.label] }"
                                        class="w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0"
                                    />
                                </button>

                                <div
                                    v-if="openMenus[item.label]"
                                    class="mt-0.5 ml-3 flex flex-col gap-0.5 border-l border-slate-200 pl-1.5"
                                >
                                    <RouterLink
                                        v-for="sub in item.children"
                                        :key="sub.to"
                                        :to="sub.to"
                                        exact-active-class="text-primary font-semibold bg-primary/10"
                                        class="px-1.5 py-1 rounded-md text-[12.5px] font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors truncate"
                                    >
                                        {{ sub.label }}
                                    </RouterLink>
                                </div>
                            </div>

                            <RouterLink
                                v-else
                                :to="item.to"
                                active-class="bg-primary/10 text-primary font-semibold"
                                class="flex items-center gap-1.5 px-1.5 py-1 rounded-md text-[13px] font-medium text-slate-700 hover:bg-slate-100 transition-colors"
                            >
                                <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                <span class="truncate">{{ item.label }}</span>
                            </RouterLink>
                        </template>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-200 px-1.5 py-1.5 flex flex-col gap-1 bg-white rounded-b-lg">
                <button
                    type="button"
                    @click="signOut"
                    title="Log out"
                    class="w-full flex items-center gap-1.5 px-1.5 py-1 rounded-md text-[13px] font-medium text-slate-700 hover:bg-red-50 hover:text-red-600 transition-colors cursor-pointer"
                >
                    <LogOut class="w-4 h-4 shrink-0" />
                    <span>Logout</span>
                </button>

                <Divider class="!my-0" />

                <button
                    type="button"
                    @click="isPasswordModalOpen = true"
                    title="Click to change password"
                    class="w-full flex items-center gap-2 px-1.5 py-1 rounded-md hover:bg-slate-100 transition-colors cursor-pointer text-left min-w-0"
                >
                    <Avatar
                        :label="userInitial"
                        shape="circle"
                        class="!w-8 !h-8 !text-sm !bg-primary !text-white shrink-0"
                    />
                    <span class="flex flex-col min-w-0 leading-tight">
                        <span class="text-[13px] font-bold text-slate-800 truncate">{{ currentUserName }}</span>
                        <span class="text-[11px] text-slate-500 capitalize truncate">{{ currentUserRole }}</span>
                    </span>
                </button>
            </div>
        </nav>

        <main
            class="bg-ice-soft border border-ice p-3 overflow-y-auto rounded-lg shadow-sm"
        >
            <RouterView />
        </main>

        <footer
            class="bg-accent text-white px-3 flex items-center justify-center text-xs rounded-lg"
        >
            © {{ new Date().getFullYear() }} {{ appName }}
        </footer>

        <ChangePasswordModal
            :show="isPasswordModalOpen"
            :user="currentUser"
            @close="isPasswordModalOpen = false"
        />
    </div>
</template>
