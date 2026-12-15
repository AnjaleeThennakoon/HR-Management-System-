<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'
import { Plus, Pencil, Trash2, CheckCircle, Loader2, ShieldCheck } from 'lucide-vue-next'

const columns = [
    { key: 'emp_id', label: 'Emp ID' },
    { key: 'employee_name', label: 'Employee Name' },
    { key: 'type', label: 'Type' },
    { key: 'reason', label: 'Reason' },
    { key: 'start_date', label: 'Start Date' },
    { key: 'end_date', label: 'End Date' },
    { key: 'status', label: 'Status' },
    { key: 'approved_at', label: 'Approved At' },
    { key: 'approved_user', label: 'Approved User' },
]

const currentUser = ref(null)

const loadStoredUser = () => {
    try {
        const raw = localStorage.getItem('user')
        currentUser.value = raw ? JSON.parse(raw) : null
    } catch {
        currentUser.value = null
    }
}

loadStoredUser()

const isAdmin = computed(() => {
    const u = currentUser.value
    if (!u) return false
    const hasAdminRole = Array.isArray(u.roles) && u.roles.some((r) => (r.name || r) === 'admin')
    return hasAdminRole || u.role === 'admin'
})

const toIntegerId = (value) => {
    if (value === null || value === undefined || value === '') return null
    const parsed = Number(value)
    return Number.isInteger(parsed) && parsed > 0 ? parsed : null
}

const normalizeCode = (value) => {
    if (value === null || value === undefined) return ''
    return String(value).trim().toLowerCase()
}

const leaves = ref([])
const employees = ref([])
const leaveCounts = ref({ Annual: 14, Medical: 7, casual: 7 })
const searchQuery = ref('')
const isLoading = ref(false)

const matchedEmployeeRecord = computed(() => {
    const u = currentUser.value
    if (!u || !Array.isArray(employees.value) || employees.value.length === 0) return null

    const userEmpCode = normalizeCode(u.employee_id || u.employee?.employee_id || u.data?.employee_id)
    const userEmpNumericId = toIntegerId(u.employee_id) ?? toIntegerId(u.employee?.id) ?? toIntegerId(u.data?.employee_id)
    const userId = toIntegerId(u.id)
    const userEmail = normalizeCode(u.email)
    const userName = normalizeCode(u.name)

    return (
        employees.value.find((emp) => {
            if (userId && toIntegerId(emp.user_id) === userId) return true
            if (userEmpNumericId && toIntegerId(emp.id) === userEmpNumericId) return true
            if (userEmpCode && normalizeCode(emp.employee_id) === userEmpCode) return true
            if (userEmail && normalizeCode(emp.email) === userEmail) return true
            const fullName = normalizeCode(`${emp.first_name || ''} ${emp.last_name || ''}`)
            if (userName && fullName && fullName === userName) return true
            return false
        }) || null
    )
})

const currentEmployeeId = computed(() => {
    const u = currentUser.value
    if (!u) return null

    return (
        toIntegerId(matchedEmployeeRecord.value?.id) ??
        toIntegerId(u.employee?.id) ??
        toIntegerId(u.data?.employee?.id) ??
        toIntegerId(u.employee_id) ??
        toIntegerId(u.data?.employee_id) ??
        null
    )
})

const currentEmployeeCode = computed(() => {
    const u = currentUser.value
    return normalizeCode(
        matchedEmployeeRecord.value?.employee_id ||
        u?.employee_id ||
        u?.employee?.employee_id ||
        u?.data?.employee_id ||
        ''
    )
})

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const editingItem = ref(null)
const errors = ref({})
const generalModalError = ref('')

const balances = ref(null)
const isBalanceLoading = ref(false)

const defaultForm = (employeeId = '') => ({
    employee_id: employeeId || (!isAdmin.value && currentEmployeeId.value ? currentEmployeeId.value : ''),
    leave_type: '',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: new Date().toISOString().slice(0, 10),
    reason: '',
})

const form = ref(defaultForm())

const isApprovalModalOpen = ref(false)
const isApproving = ref(false)
const approvalErrors = ref({})
const approvalGeneralError = ref('')
const selectedLeaveForApproval = ref(null)
const approvalForm = ref({
    leave_id: '',
    employee_id: '',
    remarks: '',
})

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const leaveToDelete = ref(null)

const isLeaveOwnedByCurrentUser = (item) => {
    const empId = toIntegerId(item.employee_id) ?? toIntegerId(item.employee?.id)
    const empCode = normalizeCode(item.employee?.employee_id || item.emp_id || item.employee_id)
    const itemUserId = toIntegerId(item.user_id) ?? toIntegerId(item.employee?.user_id)
    const currentUserId = toIntegerId(currentUser.value?.id)

    if (currentEmployeeId.value && empId && empId === currentEmployeeId.value) return true
    if (currentEmployeeCode.value && empCode && empCode === currentEmployeeCode.value) return true
    if (currentUserId && itemUserId && itemUserId === currentUserId) return true
    return false
}

const filteredLeaves = computed(() => {
    const baseList = isAdmin.value
        ? leaves.value
        : leaves.value.filter(isLeaveOwnedByCurrentUser)

    const query = searchQuery.value.trim().toLowerCase()
    if (!query) return baseList

    return baseList.filter((item) => {
        const empName = item.employee
            ? `${item.employee.first_name || ''} ${item.employee.last_name || ''}`.toLowerCase()
            : ''
        const empCode = String(item.employee?.employee_id || item.emp_id || '').toLowerCase()
        const leaveType = String(item.leave_type || item.type || '').toLowerCase()
        const reason = String(item.reason || '').toLowerCase()
        const status = String(item.status || '').toLowerCase()

        return (
            empName.includes(query) ||
            empCode.includes(query) ||
            leaveType.includes(query) ||
            reason.includes(query) ||
            status.includes(query)
        )
    })
})

const leaveDaysCount = computed(() => {
    if (!form.value.start_date) return 0
    const start = new Date(`${form.value.start_date}T00:00:00`)
    const end = form.value.end_date ? new Date(`${form.value.end_date}T00:00:00`) : start
    if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0
    return Math.round((end - start) / (1000 * 60 * 60 * 24)) + 1
})

const balanceCards = computed(() => {
    return [
        { key: 'Annual', label: 'Annual' },
        { key: 'Medical', label: 'Medical' },
        { key: 'casual', label: 'Casual' },
    ].map((item) => {
        const raw = balances.value?.[item.key] || {}
        const max = Number(raw.max_days ?? raw.max ?? leaveCounts.value[item.key] ?? 0)
        const used = Number(raw.used_days ?? raw.used ?? 0)
        const remaining = raw.remaining_days !== undefined
            ? Number(raw.remaining_days)
            : (raw.remaining !== undefined ? Number(raw.remaining) : Math.max(0, max - used))
        return {
            ...item,
            max,
            used,
            remaining,
        }
    })
})

const selectedTypeBalance = computed(() => {
    if (!balances.value || !form.value.leave_type) return null
    return balanceCards.value.find((card) => card.key === form.value.leave_type) || null
})

const fetchLeaves = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/leaves', {
            params: { search },
        })
        const res = response.data
        leaves.value = Array.isArray(res)
            ? res
            : (res.leaves?.data || res.leaves || res.leaveRequests?.data || res.leaveRequests || res.data || [])

        if (res.employees) {
            employees.value = res.employees
        }
        if (res.leaveCounts) {
            leaveCounts.value = { ...leaveCounts.value, ...res.leaveCounts }
        }
    } catch (error) {
        console.error('Error fetching leaves:', error)
    } finally {
        isLoading.value = false
    }
}

const fetchEmployeesDropdown = async () => {
    if (employees.value.length > 0) return
    try {
        const response = await axios.get('/api/employees')
        employees.value = response.data.employees?.data || response.data.employees || []
    } catch (error) {
        console.error('Error fetching employees:', error)
    }
}

const resolveEmployeeId = async () => {
    const existing = currentEmployeeId.value
    if (existing) return existing

    try {
        const response = await axios.get('/api/profile')
        const userData = response.data.user || response.data.data || response.data
        if (userData && typeof userData === 'object') {
            currentUser.value = userData
            localStorage.setItem('user', JSON.stringify(userData))
        }
    } catch {
        // Fallback to leaves/employees lookup below
    }

    if (leaves.value.length === 0) {
        await fetchLeaves(searchQuery.value)
    }

    return currentEmployeeId.value
}

const fetchEmployeeBalance = async (employeeId) => {
    const validId = toIntegerId(employeeId)
    if (!validId) {
        balances.value = null
        return
    }
    isBalanceLoading.value = true
    try {
        const params = { employee_id: validId }
        if (editingId.value) {
            params.exclude_leave_id = editingId.value
        }
        const response = await axios.get('/api/leaves/balance', { params })
        balances.value = response.data.balances || response.data
    } catch {
        balances.value = null
    } finally {
        isBalanceLoading.value = false
    }
}

watch(
    () => form.value.employee_id,
    (newEmpId) => {
        fetchEmployeeBalance(newEmpId)
    }
)

const selectLeaveType = (type) => {
    form.value.leave_type = type
}

const openAddModal = async () => {
    editingId.value = null
    editingItem.value = null
    errors.value = {}
    generalModalError.value = ''
    balances.value = null
    form.value = defaultForm()
    isModalOpen.value = true

    if (isAdmin.value) {
        await fetchEmployeesDropdown()
    } else {
        const resolvedId = await resolveEmployeeId()
        if (resolvedId) {
            form.value.employee_id = resolvedId
            await fetchEmployeeBalance(resolvedId)
        }
    }
}

const openEditModal = async (item) => {
    editingId.value = item.id
    editingItem.value = item
    errors.value = {}
    generalModalError.value = ''
    const rawType = item.leave_type || item.type || ''
    const normalizedType = rawType.toLowerCase() === 'casual'
        ? 'casual'
        : rawType.charAt(0).toUpperCase() + rawType.slice(1).toLowerCase()

    const itemEmployeeId = toIntegerId(item.employee_id) ?? toIntegerId(item.employee?.id) ?? currentEmployeeId.value ?? ''

    form.value = {
        employee_id: itemEmployeeId,
        leave_type: normalizedType,
        start_date: item.start_date ? item.start_date.slice(0, 10) : '',
        end_date: item.end_date ? item.end_date.slice(0, 10) : '',
        reason: item.reason || '',
    }
    isModalOpen.value = true
    if (isAdmin.value) {
        await fetchEmployeesDropdown()
    }
    if (form.value.employee_id) {
        await fetchEmployeeBalance(form.value.employee_id)
    }
}

const saveLeave = async () => {
    isSaving.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        const rawEmployeeId = !isAdmin.value && !editingId.value
            ? (toIntegerId(form.value.employee_id) ?? await resolveEmployeeId())
            : toIntegerId(form.value.employee_id)

        const payload = {
            employee_id: rawEmployeeId,
            leave_type: form.value.leave_type,
            start_date: form.value.start_date,
            end_date: form.value.end_date || null,
            reason: form.value.reason,
        }
        if (editingId.value) {
            await axios.put(`/api/leaves/${editingId.value}`, payload)
        } else {
            await axios.post('/api/leaves', payload)
        }
        window.dispatchEvent(new Event('leaves-updated'))
        isModalOpen.value = false
        fetchLeaves(searchQuery.value)
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to save leave request.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}

const openApprovalModal = (item) => {
    if (!isAdmin.value) return
    selectedLeaveForApproval.value = item
    approvalErrors.value = {}
    approvalGeneralError.value = ''
    approvalForm.value = {
        leave_id: item.id,
        employee_id: toIntegerId(item.employee_id) ?? toIntegerId(item.employee?.id) ?? '',
        remarks: item.remarks || '',
    }
    isApprovalModalOpen.value = true
}

const submitApproval = async (status) => {
    if (!isAdmin.value) return
    isApproving.value = true
    approvalErrors.value = {}
    approvalGeneralError.value = ''
    try {
        await axios.post('/api/leaves/approval', {
            leave_id: approvalForm.value.leave_id,
            employee_id: toIntegerId(approvalForm.value.employee_id),
            status,
            remarks: approvalForm.value.remarks,
        })
        window.dispatchEvent(new Event('leaves-updated'))
        isApprovalModalOpen.value = false
        fetchLeaves(searchQuery.value)
    } catch (error) {
        const parsed = parseApiError(error, 'Failed to update leave approval.')
        approvalErrors.value = parsed.errors
        approvalGeneralError.value = parsed.message
    } finally {
        isApproving.value = false
    }
}

const openDeleteModal = (item) => {
    leaveToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    leaveToDelete.value = null
}

const confirmDeleteLeave = async () => {
    if (!leaveToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/leaves/${leaveToDelete.value.id}`)
        window.dispatchEvent(new Event('leaves-updated'))
        isDeleteModalOpen.value = false
        leaveToDelete.value = null
        fetchLeaves(searchQuery.value)
    } catch (error) {
        console.error('Error deleting leave:', error)
    } finally {
        isDeleting.value = false
    }
}

const isPending = (status) => {
    return !status || status.toLowerCase() === 'pending'
}

const formatApproverName = (item) => {
    if (!item) return '-'
    if (item.user) {
        if (item.user.name) return item.user.name
        if (item.user.employee) {
            return `${item.user.employee.first_name} ${item.user.employee.last_name}`.trim()
        }
        return item.user.email || '-'
    }
    if (typeof item.approved_user === 'string') return item.approved_user
    return item.approved_user?.name || item.approver?.name || '-'
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchLeaves(newValue)
    }, 400)
})

onMounted(() => fetchLeaves())
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        :title="isAdmin ? 'Leaves' : 'My Leaves'"
        :subtitle="isAdmin ? 'Manage employee leave requests and approvals.' : 'View your leave requests and apply for new leaves.'"
    >
        <template #actions>
            <button
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>{{ isAdmin ? 'Add Leave' : 'Apply Leave' }}</span>
            </button>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search by employee or type..."
            :columns="columns"
            :items="filteredLeaves"
            :loading="isLoading"
            empty-message="No leave requests found."
        >
            <template #cell(emp_id)="{ item }">
                <span class="font-medium text-primary/80 whitespace-nowrap">
                    {{ item.employee?.employee_id || item.emp_id || '-' }}
                </span>
            </template>

            <template #cell(employee_name)="{ item }">
                <span class="font-medium text-primary whitespace-nowrap">
                    {{ item.employee ? `${item.employee.first_name} ${item.employee.last_name}` : '-' }}
                </span>
            </template>

            <template #cell(type)="{ item }">
                <span class="capitalize whitespace-nowrap">
                    {{ item.leave_type || item.type || '-' }}
                </span>
            </template>

            <template #cell(reason)="{ value }">
                <span class="block max-w-xs truncate" :title="value">
                    {{ value || '-' }}
                </span>
            </template>

            <template #cell(start_date)="{ value }">
                <span class="whitespace-nowrap">{{ value ? value.slice(0, 10) : '-' }}</span>
            </template>

            <template #cell(end_date)="{ value }">
                <span class="whitespace-nowrap">{{ value ? value.slice(0, 10) : '-' }}</span>
            </template>

            <template #cell(status)="{ item, value }">
                <button
                    v-if="isAdmin"
                    type="button"
                    @click="openApprovalModal(item)"
                    :class="{
                        'bg-emerald-100 text-emerald-700 hover:bg-emerald-200': value?.toLowerCase() === 'approved',
                        'bg-rose-100 text-rose-700 hover:bg-rose-200': value?.toLowerCase() === 'rejected',
                        'bg-amber-100 text-amber-700 hover:bg-amber-200': isPending(value),
                    }"
                    class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize whitespace-nowrap cursor-pointer transition-colors"
                    title="Click to update approval status"
                >
                    {{ value || 'Pending' }}
                </button>
                <span
                    v-else
                    :class="{
                        'bg-emerald-100 text-emerald-700': value?.toLowerCase() === 'approved',
                        'bg-rose-100 text-rose-700': value?.toLowerCase() === 'rejected',
                        'bg-amber-100 text-amber-700': isPending(value),
                    }"
                    class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize whitespace-nowrap"
                >
                    {{ value || 'Pending' }}
                </span>
            </template>

            <template #cell(approved_at)="{ value }">
                <span class="whitespace-nowrap">
                    {{ value ? value.slice(0, 16).replace('T', ' ') : '-' }}
                </span>
            </template>

            <template #cell(approved_user)="{ item }">
                <span class="whitespace-nowrap">
                    {{ formatApproverName(item) }}
                </span>
            </template>

            <template #actions="{ item }">
                <div class="inline-flex items-center gap-1.5">
                    <button
                        v-if="isAdmin"
                        @click="openApprovalModal(item)"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-ice text-secondary border border-blue-200 hover:bg-blue-200/70 text-xs font-medium cursor-pointer whitespace-nowrap"
                        title="Approve / Reject Leave"
                    >
                        <ShieldCheck class="w-3.5 h-3.5" />
                        <span>Approval</span>
                    </button>

                    <button
                        v-if="isAdmin || isPending(item.status)"
                        @click="openEditModal(item)"
                        class="p-1.5 text-secondary hover:text-primary cursor-pointer"
                        title="Edit"
                    >
                        <Pencil class="w-4 h-4" />
                    </button>
                    <button
                        v-if="isAdmin || isPending(item.status)"
                        @click="openDeleteModal(item)"
                        class="p-1.5 text-secondary hover:text-red-600 cursor-pointer"
                        title="Delete"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </BaseTable>

        <BaseModal
            :show="isModalOpen"
            :title="editingId ? 'Edit Leave' : 'Add New Leave'"
            :submit-text="editingId ? 'Update Leave' : 'Add Leave'"
            :loading="isSaving"
            max-width="max-w-md"
            @close="isModalOpen = false"
            @submit="saveLeave"
        >
            <ModalErrorSummary :errors="errors" :message="generalModalError" />

            <div class="p-3.5 bg-ice/50 rounded-xl border border-blue-200/80 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-primary/65 uppercase tracking-wide">Approval Details</span>
                    <span
                        :class="{
                            'bg-emerald-50 text-emerald-700': editingItem?.status?.toLowerCase() === 'approved',
                            'bg-rose-50 text-rose-700': editingItem?.status?.toLowerCase() === 'rejected',
                            'bg-yellow-50 text-yellow-700': !editingItem || isPending(editingItem?.status),
                        }"
                        class="text-xs px-2.5 py-0.5 rounded-full font-medium capitalize"
                    >
                        {{ editingItem?.status || 'Pending' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-xs font-medium text-primary/65 mb-1">Approved At</label>
                        <input
                            type="text"
                            readonly
                            :value="editingItem?.approved_at ? editingItem.approved_at.slice(0, 16).replace('T', ' ') : '-'"
                            class="w-full px-2.5 py-1.5 text-xs border border-blue-200 bg-surface rounded-lg text-primary/85 font-medium cursor-default"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-primary/65 mb-1">Approved User</label>
                        <input
                            type="text"
                            readonly
                            :value="formatApproverName(editingItem)"
                            class="w-full px-2.5 py-1.5 text-xs border border-blue-200 bg-surface rounded-lg text-primary/85 font-medium cursor-default"
                        />
                    </div>
                </div>
            </div>

            <div v-if="isAdmin">
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Employee <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="form.employee_id"
                    required
                    :class="errors.employee_id ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="">Select Employee</option>
                    <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                        {{ emp.first_name }} {{ emp.last_name }} ({{ emp.employee_id || `ID: ${emp.id}` }})
                    </option>
                </select>
                <p v-if="errors.employee_id" class="mt-1 text-xs text-red-600">{{ errors.employee_id[0] }}</p>
            </div>

            <div v-if="form.employee_id" class="p-3 rounded-xl border border-blue-200/80 bg-ice/50 space-y-2">
                <div class="flex items-center justify-between text-xs text-primary/70 font-medium">
                    <span>Available Balances:</span>
                    <span v-if="isBalanceLoading" class="inline-flex items-center gap-1 text-secondary text-[11px]">
                        <Loader2 class="w-3 h-3 animate-spin" /> Loading...
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="card in balanceCards"
                        :key="card.key"
                        type="button"
                        @click="selectLeaveType(card.key)"
                        :class="form.leave_type === card.key ? 'border-secondary bg-ice' : 'border-blue-200 bg-surface'"
                        class="rounded-lg p-2.5 border text-center hover:border-secondary transition cursor-pointer"
                    >
                        <div class="text-[11px] font-semibold text-primary/65 uppercase">{{ card.label }}</div>
                        <div class="text-sm font-bold mt-0.5">
                            <span :class="card.remaining <= 0 ? 'text-red-500' : 'text-emerald-600'">
                                {{ card.remaining }}
                            </span>
                            <span class="text-primary/80">/{{ card.max }}d</span>
                        </div>
                    </button>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-medium text-primary/85">
                        Leave Type <span class="text-red-500">*</span>
                    </label>
                    <span v-if="form.leave_type" class="text-xs px-2 py-0.5 rounded-full font-medium bg-ice text-primary/80">
                        Allowed: {{ leaveCounts[form.leave_type] ?? 0 }} days/yr
                    </span>
                </div>
                <select
                    v-model="form.leave_type"
                    required
                    :class="errors.leave_type ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="">Select Type</option>
                    <option value="Annual">Annual ({{ leaveCounts.Annual ?? 0 }} days)</option>
                    <option value="Medical">Medical ({{ leaveCounts.Medical ?? 0 }} days)</option>
                    <option value="casual">Casual ({{ leaveCounts.casual ?? 0 }} days)</option>
                </select>
                <p v-if="errors.leave_type" class="mt-1 text-xs text-red-600">{{ errors.leave_type[0] }}</p>

                <div
                    v-if="selectedTypeBalance"
                    :class="selectedTypeBalance.remaining <= 0 ? 'border-red-200 bg-red-50 text-red-700' : 'border-blue-200 bg-ice/60'"
                    class="mt-2 p-2.5 rounded-lg text-xs border transition-all"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-primary/70">Max: <strong class="text-primary">{{ selectedTypeBalance.max }}</strong>d</span>
                        <span class="text-primary/70">Used: <strong class="text-primary">{{ selectedTypeBalance.used }}</strong>d</span>
                        <span
                            :class="selectedTypeBalance.remaining <= 0 ? 'text-red-700' : 'text-secondary'"
                            class="font-semibold"
                        >
                            Remaining: {{ selectedTypeBalance.remaining }}d
                        </span>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-primary/85 mb-1">
                            Start Date <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.start_date"
                            type="date"
                            required
                            :class="errors.start_date ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                            class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                        />
                        <p v-if="errors.start_date" class="mt-1 text-xs text-red-600">{{ errors.start_date[0] }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-primary/85 mb-1">End Date</label>
                        <input
                            v-model="form.end_date"
                            type="date"
                            :min="form.start_date"
                            :class="errors.end_date ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                            class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                        />
                        <p v-if="errors.end_date" class="mt-1 text-xs text-red-600">{{ errors.end_date[0] }}</p>
                    </div>
                </div>

                <div class="bg-ice/50 rounded-xl p-3 border border-blue-200/80 flex items-center justify-between">
                    <div>
                        <span class="block text-xs font-medium text-primary/65">Leave Count</span>
                        <span class="text-sm font-semibold text-primary">
                            {{ leaveDaysCount > 0 ? `${leaveDaysCount} ${leaveDaysCount === 1 ? 'day' : 'days'}` : 'Invalid date range' }}
                        </span>
                    </div>
                    <span
                        :class="leaveDaysCount > 0 ? 'bg-ice text-secondary border border-blue-200' : 'bg-red-50 text-red-700'"
                        class="text-xs px-2.5 py-1 rounded-full font-semibold"
                    >
                        Duration: {{ leaveDaysCount > 0 ? `${leaveDaysCount} ${leaveDaysCount === 1 ? 'day' : 'days'}` : 'Invalid' }}
                    </span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Reason <span class="text-red-500">*</span>
                </label>
                <textarea
                    v-model="form.reason"
                    rows="3"
                    required
                    placeholder="Enter reason for leave..."
                    :class="errors.reason ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                ></textarea>
                <p v-if="errors.reason" class="mt-1 text-xs text-red-600">{{ errors.reason[0] }}</p>
            </div>
        </BaseModal>

        <BaseModal
            v-if="isAdmin"
            :show="isApprovalModalOpen"
            title="Update Leave Approval"
            subtitle="Approve or reject this employee leave request."
            :loading="isApproving"
            max-width="max-w-md"
            @close="isApprovalModalOpen = false"
            @submit="submitApproval('approved')"
        >
            <ModalErrorSummary :errors="approvalErrors" :message="approvalGeneralError" />

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">Leave #</label>
                <input
                    type="text"
                    readonly
                    :value="`#${selectedLeaveForApproval?.id} — ${selectedLeaveForApproval?.employee ? `${selectedLeaveForApproval.employee.first_name} ${selectedLeaveForApproval.employee.last_name}` : ''} (${selectedLeaveForApproval?.leave_type || selectedLeaveForApproval?.type || ''})`"
                    class="w-full px-3 py-2 text-sm border border-blue-200 bg-ice/50 rounded-lg text-primary/80"
                />
            </div>

            <div class="p-3.5 bg-ice/50 rounded-xl border border-blue-200/80 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-primary/65 uppercase tracking-wide">Current Approval Status</span>
                    <span
                        :class="{
                            'bg-emerald-100 text-emerald-700': selectedLeaveForApproval?.status?.toLowerCase() === 'approved',
                            'bg-rose-100 text-rose-700': selectedLeaveForApproval?.status?.toLowerCase() === 'rejected',
                            'bg-amber-100 text-amber-700': isPending(selectedLeaveForApproval?.status),
                        }"
                        class="text-xs px-2.5 py-0.5 rounded-full font-medium capitalize"
                    >
                        {{ selectedLeaveForApproval?.status || 'Pending' }}
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-xs font-medium text-primary/65 mb-1">Approved At</label>
                        <input
                            type="text"
                            readonly
                            :value="selectedLeaveForApproval?.approved_at ? selectedLeaveForApproval.approved_at.slice(0, 16).replace('T', ' ') : '-'"
                            class="w-full px-2.5 py-1.5 text-xs border border-blue-200 bg-surface rounded-lg text-primary/85 font-medium cursor-default"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-primary/65 mb-1">Approved User</label>
                        <input
                            type="text"
                            readonly
                            :value="formatApproverName(selectedLeaveForApproval)"
                            class="w-full px-2.5 py-1.5 text-xs border border-blue-200 bg-surface rounded-lg text-primary/85 font-medium cursor-default"
                        />
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">Remarks</label>
                <textarea
                    v-model="approvalForm.remarks"
                    rows="3"
                    placeholder="Optional remarks..."
                    :class="approvalErrors.remarks ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                ></textarea>
                <p v-if="approvalErrors.remarks" class="mt-1 text-xs text-red-600">{{ approvalErrors.remarks[0] }}</p>
            </div>

            <template #footer>
                <button
                    type="button"
                    @click="isApprovalModalOpen = false"
                    :disabled="isApproving"
                    class="px-4 py-2 rounded-lg border border-blue-200 bg-surface text-sm font-medium text-primary hover:bg-ice disabled:opacity-50 cursor-pointer"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="submitApproval('rejected')"
                    :disabled="isApproving"
                    class="px-4 py-2 rounded-lg text-sm font-medium text-red-600 bg-red-50 border border-red-200 hover:bg-red-100 disabled:opacity-50 cursor-pointer"
                >
                    Reject
                </button>
                <button
                    type="button"
                    @click="submitApproval('approved')"
                    :disabled="isApproving"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90 disabled:opacity-50 transition-opacity cursor-pointer"
                >
                    <CheckCircle class="w-4 h-4" />
                    <span>Approve</span>
                </button>
            </template>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Leave Request"
            subtitle="This action cannot be undone."
            :message="leaveToDelete
                ? `Are you sure you want to delete leave #${leaveToDelete.id}?`
                : 'Are you sure you want to delete this leave request?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteLeave"
        />
    </PageContainer>
</template>
