import { createRouter, createWebHistory } from 'vue-router'
import DefaultLayout from '@/Layouts/DefaultLayout.vue'

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: [
        {
            path: '/login',
            name: 'login',
            component: () => import('@/pages/Auth/LoginView.vue'),
        },
        {
            path: '/',
            component: DefaultLayout,
            redirect: '/dashboard',
            meta: { requiresAuth: true },
            children: [
                {
                    path: 'dashboard',
                    name: 'dashboard',
                    component: () => import('@/views/DashbordView.vue'),
                },
                {
                    path: 'employees',
                    name: 'employees.index',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Employee/EmployeeView.vue'),
                },
                {
                    path: 'departments',
                    name: 'departments.index',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Departments/DepartmentsView.vue'),
                },
                {
                    path: 'designations',
                    name: 'designations.index',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Designations/DesignationView.vue'),
                },
                {
                    path: 'user-accounts',
                    name: 'useraccounts.index',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/UserAccounts/UserAccountsView.vue'),
                },
                {
                    path: 'attendance',
                    name: 'attendance.index',
                    component: () => import('@/pages/Attendance/AttendanceView.vue'),
                },
                {
                    path: 'attendance/monthly-report',
                    name: 'attendance.monthly-report',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Attendance/MonthlyAttendanceReport.vue'),
                },
                {
                    path: 'leaves',
                    name: 'leaves.index',
                    component: () => import('@/pages/Leaves/LeavesView.vue'),
                },
                {
                    path: 'holidays',
                    name: 'holidays.index',
                    component: () => import('@/pages/Holidays/HolidaysView.vue'),
                },
                {
                    path: 'payroll',
                    name: 'payroll.index',
                    component: () => import('@/pages/Payroll/PayrollView.vue'),
                },
                {
                    path: 'reports/daily',
                    name: 'reports.daily',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Report/DailyReport.vue'),
                },
                {
                    path: 'reports/monthly',
                    name: 'reports.monthly',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Report/MonthlyReport.vue'),
                },
                {
                    path: 'reports/monthly-leave',
                    name: 'reports.monthly-leave',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Report/MonthlyLeave.vue'),
                },
                {
                    path: 'reports/late-hours',
                    name: 'reports.late-hours',
                    meta: { adminOnly: true },
                    component: () => import('@/pages/Report/LateHours.vue'),
                },
            ],
        },
    ],
})

router.beforeEach((to, from, next) => {
    let user = null
    try {
        const rawUser = localStorage.getItem('user')
        user = rawUser ? JSON.parse(rawUser) : null
    } catch {
        user = null
    }

    if (to.matched.some((record) => record.meta.requiresAuth) && !user) {
        return next('/login')
    }

    if (to.matched.some((record) => record.meta.adminOnly)) {
        const isAdmin = Array.isArray(user?.roles)
            ? user.roles.some((r) => (r.name || r) === 'admin')
            : user?.role === 'admin'

        if (!isAdmin) {
            return next('/dashboard')
        }
    }

    next()
})

export default router
