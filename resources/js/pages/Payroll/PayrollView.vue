<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'
import { Plus, Eye, Printer, ClipboardCheck } from 'lucide-vue-next'

const columns = [
    { key: 'employee', label: 'Employee' },
    { key: 'pay_period', label: 'Pay Period' },
    { key: 'basic_salary', label: 'Basic Salary', align: 'right' },
    { key: 'allowances', label: 'Allowances', align: 'right' },
    { key: 'deductions', label: 'Deductions', align: 'right' },
    { key: 'epf', label: 'EPF', align: 'right' },
    { key: 'net_salary', label: 'Net Salary', align: 'right' },
]

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
]

const currentYear = new Date().getFullYear()
const currentMonth = new Date().getMonth() + 1
const yearOptions = Array.from({ length: 5 }, (_, idx) => currentYear - 3 + idx)
const modalYearOptions = Array.from({ length: 4 }, (_, idx) => currentYear - 2 + idx)

const getStoredUser = () => {
    try {
        const raw = localStorage.getItem('user')
        return raw ? JSON.parse(raw) : null
    } catch {
        return null
    }
}

const currentUser = ref(getStoredUser())

const isAdmin = computed(() => {
    const u = currentUser.value
    if (!u) return false
    if (Array.isArray(u.roles)) {
        return u.roles.some((r) => (r.name || r) === 'admin')
    }
    return u.role === 'admin'
})

const payrolls = ref([])
const totalRecords = ref(0)
const employees = ref([])
const searchQuery = ref('')
const filterMonth = ref('')
const filterYear = ref('')
const isLoading = ref(false)

const isGenerateModalOpen = ref(false)
const isGenerating = ref(false)
const errors = ref({})
const generalModalError = ref('')

const defaultForm = () => ({
    employee_id: '',
    month: currentMonth,
    year: currentYear,
})

const form = ref(defaultForm())

const isPayslipModalOpen = ref(false)
const selectedPayroll = ref(null)

const formatCurrency = (amount) => {
    if (amount === null || amount === undefined) return '0.00'
    return Number(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })
}

const formatPeriod = (item) => {
    if (item.pay_period) return item.pay_period
    if (!item.month || !item.year) return '-'
    return `${String(item.month).padStart(2, '0')}/${item.year}`
}

const payslipData = computed(() => {
    const p = selectedPayroll.value
    if (!p) return null
    const emp = p.employee
    const firstName = emp?.first_name || 'Employee'
    const lastName = emp?.last_name || ''
    const basic = Number(p.basic_salary || 0)
    const allowances = Number(p.allowances ?? p.total_allowances ?? 0)
    const deductions = Number(p.deductions ?? p.total_deductions ?? 0)
    const epf = Number(p.EPF ?? p.epf ?? p.epf_employee ?? 0)
    const attendanceDeductions = Math.max(0, deductions - epf)
    const gross = basic + allowances
    const net = Number(p.net_salary || 0)
    const monthLabel = p.month ? monthNames[Number(p.month) - 1] : ''
    return {
        employeeName: `${firstName} ${lastName}`.trim(),
        employeeCode: emp?.employee_id || p.employee_id || '',
        department: emp?.department?.name || 'General',
        designation: emp?.designation?.name || 'Staff',
        period: `${monthLabel} ${p.year || ''}`.trim(),
        basic,
        allowances,
        gross,
        attendanceDeductions,
        epf,
        deductions,
        net,
    }
})

const fetchCurrentUser = async () => {
    try {
        const res = await axios.get('/api/profile')
        const userData = res.data?.user || res.data?.data || res.data
        if (userData && typeof userData === 'object') {
            currentUser.value = userData
            localStorage.setItem('user', JSON.stringify(userData))
        }
    } catch {
    }
}

const fetchPayrolls = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/payrolls', {
            params: {
                search: searchQuery.value || undefined,
                month: filterMonth.value || undefined,
                year: filterYear.value || undefined,
            },
        })
        const raw = response.data.payrolls
        payrolls.value = raw?.data || raw || []
        totalRecords.value = raw?.total ?? payrolls.value.length
        if (response.data.employees) {
            employees.value = response.data.employees
        }
    } catch (error) {
        console.error('Error fetching payrolls:', error)
    } finally {
        isLoading.value = false
    }
}

const fetchEmployeesDropdown = async () => {
    if (!isAdmin.value || employees.value.length > 0) return
    try {
        const response = await axios.get('/api/employees')
        employees.value = response.data.employees?.data || response.data.employees || []
    } catch (error) {
        console.error('Error fetching employees:', error)
    }
}

const openGenerateModal = async () => {
    if (!isAdmin.value) return
    errors.value = {}
    generalModalError.value = ''
    form.value = defaultForm()
    isGenerateModalOpen.value = true
    await fetchEmployeesDropdown()
}

const generatePayroll = async () => {
    if (!isAdmin.value) return
    isGenerating.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        await axios.post('/api/payrolls', form.value)
        isGenerateModalOpen.value = false
        fetchPayrolls()
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to process payroll.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isGenerating.value = false
    }
}

const openPayslipModal = (item) => {
    selectedPayroll.value = item
    isPayslipModalOpen.value = true
}

const printPayslip = () => {
    window.print()
}

let searchTimeout = null
watch([searchQuery, filterMonth, filterYear], () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchPayrolls()
    }, 300)
})

onMounted(async () => {
    await fetchCurrentUser()
    await fetchPayrolls()
})
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        title="Monthly Salary"
        subtitle="Review generated payroll records and salary breakdowns."
    >
        <template #actions>
            <div class="flex items-center gap-3">
                <div
                    v-if="isAdmin"
                    class="rounded-xl bg-ice border border-blue-200 px-3.5 py-1.5 text-right"
                >
                    <p class="text-[10px] font-bold uppercase tracking-wider text-primary/65">Payroll records</p>
                    <p class="text-base font-bold text-primary leading-tight">{{ totalRecords }}</p>
                </div>

                <button
                    v-if="isAdmin"
                    @click="openGenerateModal"
                    class="inline-flex items-center gap-1.5 bg-primary text-white px-4 py-2.5 rounded-lg text-sm font-semibold shadow-sm hover:bg-accent active:scale-[0.98] transition-all whitespace-nowrap cursor-pointer"
                >
                    <Plus class="w-4 h-4" />
                    <span>Process Payment</span>
                </button>
            </div>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search records..."
            :columns="columns"
            :items="payrolls"
            :loading="isLoading"
            empty-message="No payroll records yet."
        >
            <template #filters>
                <select
                    v-model="filterMonth"
                    class="border border-blue-200 rounded-lg px-3 py-2 text-sm bg-surface text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="">All Months</option>
                    <option v-for="(label, idx) in monthNames" :key="label" :value="idx + 1">
                        {{ label }}
                    </option>
                </select>

                <select
                    v-model="filterYear"
                    class="border border-blue-200 rounded-lg px-3 py-2 text-sm bg-surface text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="">All Years</option>
                    <option v-for="y in yearOptions" :key="y" :value="y">
                        {{ y }}
                    </option>
                </select>
            </template>

            <template #cell(employee)="{ item }">
                <div>
                    <span class="font-medium text-primary whitespace-nowrap">
                        {{ item.employee ? `${item.employee.first_name} ${item.employee.last_name}` : (item.employee_name || '-') }}
                    </span>
                    <p class="text-xs text-primary/55">
                        ID: #{{ item.employee?.employee_id || item.employee_id || '-' }}
                    </p>
                </div>
            </template>

            <template #cell(pay_period)="{ item }">
                <span class="whitespace-nowrap text-primary/75">{{ formatPeriod(item) }}</span>
            </template>

            <template #cell(basic_salary)="{ value }">
                <span class="whitespace-nowrap text-primary/75">{{ formatCurrency(value) }}</span>
            </template>

            <template #cell(allowances)="{ item }">
                <span class="whitespace-nowrap text-primary/75">{{ formatCurrency(item.allowances ?? item.total_allowances) }}</span>
            </template>

            <template #cell(deductions)="{ item }">
                <span class="whitespace-nowrap text-primary/75">{{ formatCurrency(item.deductions ?? item.total_deductions) }}</span>
            </template>

            <template #cell(epf)="{ item }">
                <span class="whitespace-nowrap text-primary/75">{{ formatCurrency(item.EPF ?? item.epf ?? item.epf_employee) }}</span>
            </template>

            <template #cell(net_salary)="{ value }">
                <span class="font-semibold text-primary whitespace-nowrap">
                    {{ formatCurrency(value) }}
                </span>
            </template>

            <template #actions="{ item }">
                <button
                    @click="openPayslipModal(item)"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium bg-ice text-secondary border border-blue-200 hover:bg-blue-200/70 transition cursor-pointer whitespace-nowrap"
                    title="View Payslip"
                >
                    <Eye class="w-3.5 h-3.5" />
                    <span>View Slip</span>
                </button>
            </template>
        </BaseTable>

        <BaseModal
            v-if="isAdmin"
            :show="isGenerateModalOpen"
            title="Process Monthly Payment"
            subtitle="Calculate and save salary payment from finalized attendance."
            submit-text="Process Payment"
            :loading="isGenerating"
            max-width="max-w-lg"
            @close="isGenerateModalOpen = false"
            @submit="generatePayroll"
        >
            <ModalErrorSummary :errors="errors" :message="generalModalError" />

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Employee <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="form.employee_id"
                    required
                    :class="errors.employee_id ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="" disabled>Select an employee...</option>
                    <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                        {{ emp.first_name }} {{ emp.last_name }} (#{{ emp.employee_id || emp.id }})
                    </option>
                </select>
                <p v-if="errors.employee_id" class="mt-1 text-xs text-red-600">{{ errors.employee_id[0] }}</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">
                        Month <span class="text-red-500">*</span>
                    </label>
                    <select
                        v-model="form.month"
                        required
                        :class="errors.month ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                    >
                        <option v-for="(label, idx) in monthNames" :key="label" :value="idx + 1">
                            {{ label }}
                        </option>
                    </select>
                    <p v-if="errors.month" class="mt-1 text-xs text-red-600">{{ errors.month[0] }}</p>
                    <RouterLink
                        v-if="errors.month?.[0] === 'This month is not finalized yet.'"
                        to="/attendance/monthly-report"
                        class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 border border-amber-200 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100"
                    >
                        <ClipboardCheck class="w-3.5 h-3.5 shrink-0" />
                        <span>Go to Monthly Report</span>
                    </RouterLink>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">
                        Year <span class="text-red-500">*</span>
                    </label>
                    <select
                        v-model="form.year"
                        required
                        :class="errors.year ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                    >
                        <option v-for="y in modalYearOptions" :key="y" :value="y">
                            {{ y }}
                        </option>
                    </select>
                    <p v-if="errors.year" class="mt-1 text-xs text-red-600">{{ errors.year[0] }}</p>
                </div>
            </div>

            <div class="rounded-lg bg-ice/50 border border-blue-200/80 p-3 text-xs text-primary/80">
                <span class="font-medium text-primary">Notice:</span> Overtime allowances and late/no-pay deductions are automatically evaluated from finalized attendance.
            </div>
        </BaseModal>

        <BaseModal
            :show="isPayslipModalOpen"
            title="Salary Slip"
            :subtitle="payslipData ? `Pay period: ${payslipData.period}` : ''"
            max-width="max-w-2xl"
            @close="isPayslipModalOpen = false"
            @submit="printPayslip"
        >
            <div v-if="payslipData" id="printablePayslip" class="space-y-5 text-sm text-primary/85">
                <div class="grid gap-4 rounded-xl border border-blue-200 bg-ice/60 p-4 sm:grid-cols-2">
                    <div>
                        <h4 class="font-bold text-primary">{{ payslipData.employeeName }}</h4>
                        <p class="text-xs text-primary/65">Employee ID #{{ payslipData.employeeCode }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs sm:border-l sm:border-blue-200 sm:pl-4">
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-primary/55">Department</span>
                            <span class="font-semibold text-primary">{{ payslipData.department }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-primary/55">Designation</span>
                            <span class="font-semibold text-primary">{{ payslipData.designation }}</span>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-lg border border-blue-200 bg-surface">
                    <table class="w-full text-xs">
                        <thead class="bg-ice/70 text-left text-[11px] uppercase text-primary/75 border-b border-blue-200">
                        <tr>
                            <th class="px-4 py-2.5">Income Details</th>
                            <th class="px-4 py-2.5 text-right">Amount (Rs.)</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-100">
                        <tr>
                            <td class="px-4 py-2.5 font-medium">Basic Salary</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ formatCurrency(payslipData.basic) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium">Allowances / Overtime</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-emerald-700">{{ formatCurrency(payslipData.allowances) }}</td>
                        </tr>
                        <tr class="bg-ice/50 font-bold text-primary">
                            <td class="px-4 py-2.5">Total Income</td>
                            <td class="px-4 py-2.5 text-right">{{ formatCurrency(payslipData.gross) }}</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="overflow-hidden rounded-lg border border-blue-200 bg-surface">
                    <table class="w-full text-xs">
                        <thead class="bg-ice/70 text-left text-[11px] uppercase text-primary/75 border-b border-blue-200">
                        <tr>
                            <th class="px-4 py-2.5">Deduction Details</th>
                            <th class="px-4 py-2.5 text-right">Amount (Rs.)</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-100">
                        <tr>
                            <td class="px-4 py-2.5 font-medium">Late / No-Pay Deductions</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-red-600">{{ formatCurrency(payslipData.attendanceDeductions) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium">EPF Contribution (Employee 8%)</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-red-600">{{ formatCurrency(payslipData.epf) }}</td>
                        </tr>
                        <tr class="bg-ice/50 font-bold text-primary">
                            <td class="px-4 py-2.5">Total Deductions</td>
                            <td class="px-4 py-2.5 text-right text-red-600">{{ formatCurrency(payslipData.deductions) }}</td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between rounded-lg bg-primary px-4 py-3 text-white font-bold">
                    <span class="text-xs uppercase tracking-wide">Net Salary Received</span>
                    <span class="text-base">Rs. {{ formatCurrency(payslipData.net) }}</span>
                </div>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="isPayslipModalOpen = false"
                    class="px-4 py-2 rounded-lg border border-blue-200 bg-surface text-sm font-medium text-primary hover:bg-ice cursor-pointer"
                >
                    Close
                </button>
                <button
                    type="button"
                    @click="printPayslip"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:bg-accent cursor-pointer"
                >
                    <Printer class="w-4 h-4" />
                    <span>Print Slip</span>
                </button>
            </template>
        </BaseModal>
    </PageContainer>
</template>

<style scoped>
#printablePayslip {
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

@media print {
    body * {
        visibility: hidden;
    }
    #printablePayslip,
    #printablePayslip * {
        visibility: visible;
    }
    #printablePayslip {
        position: fixed;
        inset: 0;
        width: 100%;
        background: white;
        padding: 24px;
        z-index: 9999;
    }
}
</style>
