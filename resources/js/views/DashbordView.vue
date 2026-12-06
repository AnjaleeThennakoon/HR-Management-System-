<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import axios from 'axios'
import {
    Users, Clock, CalendarDays, CalendarCheck,
    CreditCard, ClipboardList, ArrowRight,
} from 'lucide-vue-next'

const currentUser = ref(null)
const stats = ref({
    employees: 0,
    presentToday: 0,
    pendingLeaves: 0,
    holidays: 0,
    payrolls: 0,
})
const recentLeaves = ref([])
const upcomingHolidays = ref([])
const isLoading = ref(true)

const isAdmin = computed(() => {
    const u = currentUser.value
    if (!u) return false
    if (Array.isArray(u.roles)) {
        return u.roles.some((r) => (r.name || r) === 'admin')
    }
    return u.role === 'admin'
})

const loadDashboardData = async () => {
    isLoading.value = true
    try {
        const rawUser = localStorage.getItem('user')
        if (rawUser) {
            currentUser.value = JSON.parse(rawUser)
        }
    } catch {
        currentUser.value = null
    }

    const todayStr = new Date().toISOString().slice(0, 10)

    const [empRes, attRes, leaveRes, holRes, payRes] = await Promise.allSettled([
        axios.get('/api/employees'),
        axios.get('/api/attendance', { params: { date: todayStr } }),
        axios.get('/api/leaves'),
        axios.get('/api/holidays'),
        axios.get('/api/payrolls'),
    ])

    if (empRes.status === 'fulfilled') {
        const list = empRes.value.data?.employees?.data || empRes.value.data?.employees || empRes.value.data?.data || []
        stats.value.employees = empRes.value.data?.employees?.total ?? list.length
    }

    if (attRes.status === 'fulfilled') {
        const list = attRes.value.data?.attendances?.data || attRes.value.data?.attendances || attRes.value.data?.data || []
        stats.value.presentToday = Array.isArray(list)
            ? list.filter((a) => Boolean(a.in_time)).length
            : 0
    }

    if (leaveRes.status === 'fulfilled') {
        const list = leaveRes.value.data?.leaves?.data || leaveRes.value.data?.leaves || leaveRes.value.data?.data || []
        const arr = Array.isArray(list) ? list : []
        stats.value.pendingLeaves = arr.filter((l) => String(l.status).toLowerCase() === 'pending').length
        recentLeaves.value = arr.slice(0, 5)
    }

    if (holRes.status === 'fulfilled') {
        const list = holRes.value.data?.holidays?.data || holRes.value.data?.holidays || holRes.value.data?.data || []
        const arr = Array.isArray(list) ? list : []
        stats.value.holidays = arr.length
        upcomingHolidays.value = arr
            .filter((h) => String(h.date || '').slice(0, 10) >= todayStr)
            .slice(0, 5)
    }

    if (payRes.status === 'fulfilled') {
        const list = payRes.value.data?.payrolls?.data || payRes.value.data?.payrolls || payRes.value.data?.data || []
        stats.value.payrolls = payRes.value.data?.payrolls?.total ?? (Array.isArray(list) ? list.length : 0)
    }

    isLoading.value = false
}

const kpiCards = computed(() => {
    const all = [
        {
            label: 'Total Employees',
            value: stats.value.employees,
            to: '/employees',
            icon: Users,
            adminOnly: true,
        },
        {
            label: 'Present Today',
            value: stats.value.presentToday,
            to: '/attendance',
            icon: Clock,
            adminOnly: false,
        },
        {
            label: 'Pending Leaves',
            value: stats.value.pendingLeaves,
            to: '/leaves',
            icon: CalendarDays,
            adminOnly: false,
        },
        {
            label: 'Payroll Records',
            value: stats.value.payrolls,
            to: '/payroll',
            icon: CreditCard,
            adminOnly: false,
        },
    ]
    return all.filter((item) => !item.adminOnly || isAdmin.value)
})

const quickLinks = computed(() => {
    const links = [
        { label: 'Daily Attendance', desc: 'View & mark today attendance', to: '/attendance', icon: Clock, adminOnly: false },
        { label: 'Monthly Attendance', desc: 'Generate & finalize monthly report', to: '/attendance/monthly-report', icon: ClipboardList, adminOnly: true },
        { label: 'Leave Requests', desc: 'Apply or review employee leaves', to: '/leaves', icon: CalendarDays, adminOnly: false },
        { label: 'Holidays', desc: 'Upcoming company & public holidays', to: '/holidays', icon: CalendarCheck, adminOnly: false },
        { label: 'Payroll & Slips', desc: 'Process salary & view payslips', to: '/payroll', icon: CreditCard, adminOnly: false },
    ]
    return links.filter((l) => !l.adminOnly || isAdmin.value)
})

onMounted(loadDashboardData)
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4">
            <div>
                <h1 class="text-2xl font-bold text-primary">Dashboard</h1>
                <p class="text-secondary text-sm mt-0.5">Welcome back! Here is a quick overview of today.</p>
            </div>
            <span class="text-xs font-medium text-gray-500 bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-lg">
                {{ new Date().toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <RouterLink
                v-for="card in kpiCards"
                :key="card.label"
                :to="card.to"
                class="rounded-xl border border-gray-200 bg-white p-4 hover:border-gray-400 transition-colors flex items-center justify-between"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ card.label }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">
                        {{ isLoading ? '...' : card.value }}
                    </p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-800">
                    <component :is="card.icon" class="w-5 h-5" />
                </div>
            </RouterLink>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 rounded-xl border border-gray-200 bg-white overflow-hidden">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                    <h2 class="text-sm font-bold text-gray-900">Recent Leave Requests</h2>
                    <RouterLink to="/leaves" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                        <span>View all</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </RouterLink>
                </div>

                <div v-if="recentLeaves.length" class="divide-y divide-gray-100 text-xs">
                    <div
                        v-for="lv in recentLeaves"
                        :key="lv.id"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900 truncate">
                                {{ lv.employee ? `${lv.employee.first_name} ${lv.employee.last_name}` : (lv.employee_name || 'Employee') }}
                            </p>
                            <p class="text-gray-500 mt-0.5 capitalize">
                                {{ lv.leave_type }} • {{ String(lv.start_date || '').slice(0, 10) }}
                            </p>
                        </div>
                        <span
                            :class="{
                                'bg-amber-50 text-amber-800 border-amber-200': String(lv.status).toLowerCase() === 'pending',
                                'bg-emerald-50 text-emerald-800 border-emerald-200': String(lv.status).toLowerCase() === 'approved',
                                'bg-rose-50 text-rose-800 border-rose-200': String(lv.status).toLowerCase() === 'rejected',
                            }"
                            class="rounded-md border px-2 py-0.5 text-[11px] font-semibold capitalize shrink-0"
                        >
                            {{ lv.status || 'pending' }}
                        </span>
                    </div>
                </div>
                <div v-else class="p-6 text-center text-xs text-gray-400">
                    No leave records to display.
                </div>
            </div>

            <div class="lg:col-span-5 rounded-xl border border-gray-200 bg-white overflow-hidden">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                    <h2 class="text-sm font-bold text-gray-900">Upcoming Holidays</h2>
                    <RouterLink to="/holidays" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                        <span>View all</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </RouterLink>
                </div>

                <div v-if="upcomingHolidays.length" class="divide-y divide-gray-100 text-xs">
                    <div
                        v-for="hol in upcomingHolidays"
                        :key="hol.id"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <span class="font-semibold text-gray-900 truncate">{{ hol.name }}</span>
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 font-medium text-gray-700 shrink-0">
                            {{ String(hol.date || '').slice(0, 10) }}
                        </span>
                    </div>
                </div>
                <div v-else class="p-6 text-center text-xs text-gray-400">
                    No upcoming holidays scheduled.
                </div>
            </div>
        </div>

        <div>
            <h2 class="text-sm font-bold text-gray-900 mb-3">Quick Shortcuts</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <RouterLink
                    v-for="ql in quickLinks"
                    :key="ql.to"
                    :to="ql.to"
                    class="rounded-xl border border-gray-200 bg-white p-3.5 hover:border-gray-400 transition-colors flex items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-800">
                            <component :is="ql.icon" class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 truncate">{{ ql.label }}</p>
                            <p class="text-[11px] text-gray-500 truncate">{{ ql.desc }}</p>
                        </div>
                    </div>
                    <ArrowRight class="w-4 h-4 text-gray-400 shrink-0" />
                </RouterLink>
            </div>
        </div>
    </div>
</template>
