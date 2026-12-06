<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import axios from 'axios'
import ChangePasswordModal from './ChangePasswordModal.vue'
import {
    LayoutDashboard,
    Users, KeyRound, Building2, BadgeCheck,
    Clock, CalendarDays, CalendarCheck, CreditCard, TrendingUp,
    ChevronDown, Power, UserCircle2,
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
    <div class="grid grid-cols-1 md:grid-cols-12 grid-rows-[48px_1fr_36px] gap-1.5 h-screen p-1.5 bg-gray-100">
        <header class="md:col-span-9 bg-primary text-white px-4 flex items-center font-semibold rounded">
            <span>{{ appName }}</span>
        </header>

        <aside class="md:col-span-3 bg-primary  px-2.5 flex items-center justify-between gap-2 text-xs font-medium rounded">
            <button
                type="button"
                @click="isPasswordModalOpen = true"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-white bg-primary   hover:bg-secondary transition-colors min-w-0 font-semibold cursor-pointer shrink"
                title="Click to change password"
            >
                <UserCircle2 class="w-4 h-4 shrink-0 text-gray-900" :stroke-width="2" />
                <span class="truncate">
                    {{ currentUserName }}
                </span>
            </button>

            <button
                type="button"
                @click="signOut"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-white bg-primary   hover:bg-secondary transition-colors min-w-0 font-semibold cursor-pointer shrink"
                title="Log out"
            >
                <Power class="w-3.5 h-3.5 shrink-0 text-gray-900" :stroke-width="2.2" />
                <span>Logout</span>
            </button>
        </aside>

        <nav class="md:col-span-3 md:row-span-2 bg-white border border-gray-200 p-4 rounded overflow-y-auto flex flex-col gap-6">
            <div v-for="group in visibleMenuGroups" :key="group.title">
                <h3 class="px-3 mb-2 text-xs font-semibold tracking-wider text-gray-400 uppercase">
                    {{ group.title }}
                </h3>
                <div class="flex flex-col gap-1">
                    <template v-for="item in group.items" :key="item.label">
                        <div v-if="item.children">
                            <button
                                @click="toggleMenu(item.label)"
                                type="button"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer"
                            >
                                <div class="flex items-center gap-3">
                                    <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                    <span>{{ item.label }}</span>
                                </div>
                                <ChevronDown
                                    :class="{ 'rotate-180': openMenus[item.label] }"
                                    class="w-4 h-4 text-gray-400 transition-transform duration-200"
                                />
                            </button>

                            <div v-if="openMenus[item.label]" class="mt-1 ml-7 flex flex-col gap-1 border-l border-gray-200 pl-3">
                                <RouterLink
                                    v-for="sub in item.children"
                                    :key="sub.to"
                                    :to="sub.to"
                                    exact-active-class="text-primary font-semibold bg-primary/10"
                                    class="px-2.5 py-1.5 rounded-md text-xs font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-colors"
                                >
                                    {{ sub.label }}
                                </RouterLink>
                            </div>
                        </div>

                        <RouterLink
                            v-else
                            :to="item.to"
                            active-class="bg-primary/10 text-primary font-semibold"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors"
                        >
                            <component :is="item.icon" class="w-4 h-4 shrink-0" />
                            <span>{{ item.label }}</span>
                        </RouterLink>
                    </template>
                </div>
            </div>
        </nav>

        <main class="md:col-span-9 bg-white border border-gray-200 p-5 overflow-y-auto rounded">
            <RouterView />
        </main>

        <footer class="md:col-span-9 bg-accent text-white px-4 flex items-center justify-center text-xs rounded">
            © {{ new Date().getFullYear() }} {{ appName }}
        </footer>

        <ChangePasswordModal
            :show="isPasswordModalOpen"
            :user="currentUser"
            @close="isPasswordModalOpen = false"
        />
    </div>
</template>
