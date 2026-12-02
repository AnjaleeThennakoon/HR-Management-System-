import { createRouter, createWebHistory } from 'vue-router'
import DefaultLayout from "@/Layouts/DefaultLayout.vue";

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: [
        {
            path: '/',
            component: DefaultLayout,
            redirect: '/employees',
            children: [
                {
                    path: '/employees',
                    name: 'employees.index',
                    component: () => import('@/pages/Employee/EmployeeView.vue'),
                },
                {
                    path: '/dashboard',
                    name: 'dashboard',
                    component: () => import('@/views/DashbordView.vue'),
                },
                {
                    path: 'departments',
                    name: 'departments.index',
                    component: () => import('@/pages/Departments/DepartmentsView.vue'),
                },
                {
                    path: 'designations',
                    name: 'designations.index',
                    component: () => import('@/pages/Designations/DesignationView.vue'),
                },
                {
                    path: 'attendance',
                    name: 'attendance.index',
                    component: () => import('@/pages/Attendance/AttendanceView.vue'),
                },
                {
                    path: 'leaves',
                    name: 'leaves.index',
                    component: () => import('@/pages/Leaves/LeavesView.vue'),
                },
                {
                    path: 'payroll',
                    name: 'payroll.index',
                    component: () => import('@/pages/Payroll/PayrollView.vue'),
                },
                {
                    path: 'reports',
                    name: 'reports.index',
                    component: () => import('@/pages/Report/ReportView.vue'),
                },
                {
                    path: 'user-accounts',
                    name: 'useraccounts.index',
                    component: () => import('@/pages/UserAccounts/UserAccountsView.vue'),
                }
            ],
        },

    ],
})

export default router
