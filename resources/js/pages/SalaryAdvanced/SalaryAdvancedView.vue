<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import axios from 'axios'
import { Plus } from 'lucide-vue-next'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'

const columns = [
    { key: 'employee', label: 'Employee' },
    { key: 'month', label: 'Month' },
    { key: 'amount', label: 'Amount', align: 'right' },
    { key: 'reason', label: 'Reason' },
    { key: 'status', label: 'Status' },
    { key: 'rejectReason', label: 'Reject Reason' },
    { key: 'approved_user', label: 'Approved By' },
    { key: 'approved_at', label: 'Approved At' },
    { key: 'actions', label: 'Actions', align: 'right' },
]

const requests = ref([])
const currentUser = ref(null)
const search = ref('')
const isLoading = ref(false)
const actionLoadingId = ref(null)
const fetchError = ref('')

const isModalOpen = ref(false)
const isSaving = ref(false)
const errors = ref({})
const generalError = ref('')
const form = ref(defaultForm())

const isRejectModalOpen = ref(false)
const rejectingItem = ref(null)
const rejectReason = ref('')
const isRejecting = ref(false)
const rejectError = ref('')

const isAdmin = computed(() => {
    const user = currentUser.value
    return user?.role === 'admin'
        || (Array.isArray(user?.roles) && user.roles.some((r) => (r.name || r) === 'admin'))
})

const basicSalary = computed(() => {
    const raw = requests.value.find((r) => r.employee?.salary != null)?.employee?.salary
        ?? currentUser.value?.employee?.salary
        ?? currentUser.value?.salary
    return raw !== undefined && raw !== null && raw !== '' ? Number(raw) : null
})

function defaultForm() {
    const now = new Date()
    return {
        month: `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`,
        amount: '',
        reason: '',
    }
}

const notifySalaryAdvancesUpdated = () => {
    window.dispatchEvent(new Event('salary-advances-updated'))
}

const fetchRequests = async () => {
    isLoading.value = true
    fetchError.value = ''
    try {
        const { data } = await axios.get('/api/salaryAdvanced', {
            params: { search: search.value || undefined },
        })
        requests.value = Array.isArray(data.salary) ? data.salary : (data.salary?.data || [])
    } catch (error) {
        fetchError.value = error.response?.data?.message || 'Unable to load salary advance requests.'
    } finally {
        isLoading.value = false
    }
}

const openRequestModal = () => {
    form.value = defaultForm()
    errors.value = {}
    generalError.value = ''
    isModalOpen.value = true
}

const submitRequest = async () => {
    errors.value = {}
    generalError.value = ''

    const amount = Number(form.value.amount)
    if (basicSalary.value !== null && amount >= basicSalary.value) {
        errors.value = {
            amount: [`Advance amount must be less than your basic salary (${formatCurrency(basicSalary.value)}).`],
        }
        return
    }

    isSaving.value = true
    try {
        await axios.post('/api/salaryAdvanced', {
            month: `${form.value.month}-01`,
            year: Number(form.value.month.slice(0, 4)),
            amount,
            reason: form.value.reason.trim(),
        })
        isModalOpen.value = false
        notifySalaryAdvancesUpdated()
        await fetchRequests()
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to submit the salary advance request.')
        errors.value = parsed.errors
        generalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}

const approveRequest = async (item) => {
    actionLoadingId.value = item.id
    fetchError.value = ''
    try {
        await axios.put(`/api/salaryAdvanced/${item.id}`, {
            employee_id: item.employee_id,
            month: item.month,
            year: item.year,
            amount: item.amount,
            reason: item.reason,
            status: 'Approved',
        })
        notifySalaryAdvancesUpdated()
        await fetchRequests()
    } catch (error) {
        fetchError.value = error.response?.data?.message || 'Unable to approve request.'
    } finally {
        actionLoadingId.value = null
    }
}

const openRejectModal = (item) => {
    rejectingItem.value = item
    rejectReason.value = item.rejectReason || ''
    rejectError.value = ''
    isRejectModalOpen.value = true
}

const confirmReject = async () => {
    if (!rejectingItem.value) return
    isRejecting.value = true
    rejectError.value = ''
    actionLoadingId.value = rejectingItem.value.id

    try {
        const trimmedReason = rejectReason.value.trim()
        await axios.put(`/api/salaryAdvanced/${rejectingItem.value.id}`, {
            employee_id: rejectingItem.value.employee_id,
            month: rejectingItem.value.month,
            year: rejectingItem.value.year,
            amount: rejectingItem.value.amount,
            reason: rejectingItem.value.reason,
            status: 'Rejected',
            rejectReason: trimmedReason || null,
        })
        isRejectModalOpen.value = false
        rejectingItem.value = null
        notifySalaryAdvancesUpdated()
        await fetchRequests()
    } catch (error) {
        rejectError.value = error.response?.data?.message || 'Unable to reject request.'
    } finally {
        isRejecting.value = false
        actionLoadingId.value = null
    }
}

const deleteRequest = async (item) => {
    actionLoadingId.value = item.id
    fetchError.value = ''
    try {
        await axios.delete(`/api/salaryAdvanced/${item.id}`)
        notifySalaryAdvancesUpdated()
        await fetchRequests()
    } catch (error) {
        fetchError.value = error.response?.data?.message || 'Unable to delete salary advance request.'
    } finally {
        actionLoadingId.value = null
    }
}

const formatCurrency = (amount) => Number(amount || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
})

const formatMonth = (month, year) => {
    if (!month) return year || '-'
    const date = new Date(`${String(month).slice(0, 10)}T00:00:00`)
    return Number.isNaN(date.getTime())
        ? `${month} ${year || ''}`.trim()
        : date.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
}

const formatDateTime = (value) => {
    if (!value) return '-'
    const date = new Date(value)
    return Number.isNaN(date.getTime())
        ? value
        : date.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        })
}

const formatApprover = (item) => {
    const approver = item.approved_user || item.approvedUser
    if (approver && typeof approver === 'object') {
        return approver.name || `${approver.first_name || ''} ${approver.last_name || ''}`.trim() || '-'
    }
    return typeof approver === 'string' && approver.trim()
        ? approver
        : (item.approved_user_name || '-')
}

let searchTimeout
watch(search, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(fetchRequests, 300)
})

onMounted(() => {
    try {
        currentUser.value = JSON.parse(localStorage.getItem('user') || 'null')
    } catch {
        currentUser.value = null
    }
    fetchRequests()
})

onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer title="Salary Advances" subtitle="View and submit salary advance requests.">
        <template #actions>
            <button
                v-if="!isAdmin"
                type="button"
                @click="openRequestModal"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white hover:bg-accent cursor-pointer"
            >
                <Plus class="h-4 w-4" />
                Request Advance
            </button>
        </template>

        <BaseTable
            v-model:search="search"
            :columns="columns"
            :items="requests"
            :loading="isLoading"
            search-placeholder="Search employee, reason, or status..."
            empty-message="No salary advance requests found."
        >
            <template #cell(employee)="{ item }">
                {{ item.employee ? `${item.employee.first_name} ${item.employee.last_name}` : '-' }}
            </template>

            <template #cell(month)="{ item }">
                {{ formatMonth(item.month, item.year) }}
            </template>

            <template #cell(amount)="{ value }">
                <span class="whitespace-nowrap">{{ formatCurrency(value) }}</span>
            </template>

            <template #cell(status)="{ value }">
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="{
                        'bg-emerald-100 text-emerald-700': value === 'Approved',
                        'bg-rose-100 text-rose-700': value === 'Rejected',
                        'bg-amber-100 text-amber-700': !value || value === 'Pending',
                    }"
                >
                    {{ value || 'Pending' }}
                </span>
            </template>

            <template #cell(rejectReason)="{ value }">
                {{ value || '-' }}
            </template>

            <template #cell(approved_user)="{ item }">
                <span class="whitespace-nowrap">{{ formatApprover(item) }}</span>
            </template>

            <template #cell(approved_at)="{ value }">
                <span class="whitespace-nowrap">{{ formatDateTime(value) }}</span>
            </template>

            <template #cell(actions)="{ item }">
                <div class="inline-flex items-center justify-end gap-2">
                    <template v-if="isAdmin && (!item.status || item.status === 'Pending')">
                        <button
                            type="button"
                            :disabled="actionLoadingId === item.id"
                            @click="approveRequest(item)"
                            class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer"
                        >
                            Approve
                        </button>
                        <button
                            type="button"
                            :disabled="actionLoadingId === item.id"
                            @click="openRejectModal(item)"
                            class="rounded-md bg-rose-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-rose-700 disabled:opacity-50 cursor-pointer"
                        >
                            Reject
                        </button>
                    </template>

                    <button
                        v-else-if="!isAdmin && (!item.status || item.status === 'Pending')"
                        type="button"
                        :disabled="actionLoadingId === item.id"
                        @click="deleteRequest(item)"
                        class="rounded-md bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer"
                    >
                        Delete
                    </button>

                    <span v-else class="text-xs text-gray-400">-</span>
                </div>
            </template>
        </BaseTable>

        <p v-if="fetchError" class="mt-3 text-sm text-red-600" role="alert">
            {{ fetchError }}
        </p>

        <BaseModal
            :show="isModalOpen"
            title="Request Salary Advance"
            submit-text="Submit Request"
            :loading="isSaving"
            @close="isModalOpen = false"
            @submit="submitRequest"
        >
            <ModalErrorSummary :errors="errors" :message="generalError" />

            <div>
                <label for="advance-month" class="mb-1 block text-sm font-medium text-primary">
                    Month
                </label>
                <input
                    id="advance-month"
                    v-model="form.month"
                    type="month"
                    required
                    class="w-full rounded-lg border border-blue-200 bg-surface px-3 py-2 text-sm text-primary"
                />
            </div>

            <div>
                <div class="mb-1 flex items-center justify-between gap-2">
                    <label for="advance-amount" class="block text-sm font-medium text-primary">
                        Amount
                    </label>
                    <span v-if="basicSalary !== null" class="text-xs text-gray-500">
                        Basic Salary: <strong class="text-primary">{{ formatCurrency(basicSalary) }}</strong>
                    </span>
                </div>

                <p v-if="basicSalary !== null" class="mb-1.5 text-xs text-amber-700">
                    You can only request an amount less than your basic salary ({{ formatCurrency(basicSalary) }}).
                </p>

                <input
                    id="advance-amount"
                    v-model="form.amount"
                    type="number"
                    min="0.01"
                    :max="basicSalary !== null ? basicSalary - 0.01 : undefined"
                    step="0.01"
                    required
                    class="w-full rounded-lg border border-blue-200 bg-surface px-3 py-2 text-sm text-primary"
                />
                <p v-if="errors.amount" class="mt-1 text-xs text-red-600">{{ errors.amount[0] }}</p>
            </div>

            <div>
                <label for="advance-reason" class="mb-1 block text-sm font-medium text-primary">
                    Reason
                </label>
                <textarea
                    id="advance-reason"
                    v-model="form.reason"
                    rows="3"
                    required
                    class="w-full rounded-lg border border-blue-200 bg-surface px-3 py-2 text-sm text-primary"
                />
                <p v-if="errors.reason" class="mt-1 text-xs text-red-600">{{ errors.reason[0] }}</p>
            </div>
        </BaseModal>

        <BaseModal
            :show="isRejectModalOpen"
            title="Reject Salary Advance"
            submit-text="Confirm Reject"
            :loading="isRejecting"
            @close="isRejectModalOpen = false"
            @submit="confirmReject"
        >
            <p v-if="rejectError" class="mb-2 text-xs text-red-600" role="alert">
                {{ rejectError }}
            </p>

            <div>
                <label for="reject-reason" class="mb-1 block text-sm font-medium text-primary">
                    Reject Reason (Optional)
                </label>
                <textarea
                    id="reject-reason"
                    v-model="rejectReason"
                    rows="3"
                    placeholder="Enter reason for rejection (optional)..."
                    class="w-full rounded-lg border border-blue-200 bg-surface px-3 py-2 text-sm text-primary"
                />
            </div>
        </BaseModal>
    </PageContainer>
</template>

