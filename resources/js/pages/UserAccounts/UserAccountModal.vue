<script setup>
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingUser: {
        type: Object,
        default: null,
    },
    employees: {
        type: Array,
        default: () => [],
    },
    assignedEmployeeIds: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits(['close', 'saved'])

const localEmployees = ref([])
const localAssignedIds = ref([])
const isSaving = ref(false)
const errors = ref({})
const generalModalError = ref('')

const form = ref({
    employee_id: '',
    email: '',
    password: '',
})

const effectiveEmployees = computed(() => {
    return props.employees.length > 0 ? props.employees : localEmployees.value
})

const effectiveAssignedIds = computed(() => {
    return props.assignedEmployeeIds.length > 0 ? props.assignedEmployeeIds : localAssignedIds.value
})

const isEditMode = computed(() => Boolean(props.editingUser?.id))

const loadEmployeeOptions = async () => {
    if (props.employees.length > 0 || isEditMode.value) return
    try {
        const response = await axios.get('/api/users')
        localEmployees.value = response.data.employees || []
        localAssignedIds.value = response.data.assignedEmployeeIds || []
    } catch {
        try {
            const empResponse = await axios.get('/api/employees')
            localEmployees.value = empResponse.data.employees?.data || empResponse.data.employees || []
        } catch {
            localEmployees.value = []
        }
    }
}

watch(
    () => props.show,
    async (isOpen) => {
        if (!isOpen) return
        errors.value = {}
        generalModalError.value = ''
        if (props.editingUser) {
            form.value = {
                employee_id: props.editingUser.employee_id || '',
                email: props.editingUser.email || '',
                password: '',
            }
        } else {
            form.value = {
                employee_id: '',
                email: '',
                password: '',
            }
            await loadEmployeeOptions()
        }
    }
)

watch(
    () => form.value.employee_id,
    (newEmployeeId) => {
        if (!isEditMode.value && newEmployeeId && !form.value.email) {
            form.value.email = String(newEmployeeId).toLowerCase()
        }
    }
)

const isEmployeeAssigned = (empId) => {
    return effectiveAssignedIds.value.includes(empId)
}

const editingDisplayName = computed(() => {
    if (!props.editingUser) return ''
    const match = effectiveEmployees.value.find((e) => e.employee_id === props.editingUser.employee_id)
    if (match) return `${match.first_name} ${match.last_name}`.trim()
    return props.editingUser.name || props.editingUser.email || ''
})

const saveUser = async () => {
    isSaving.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        if (isEditMode.value) {
            const payload = {
                email: form.value.email,
                ...(form.value.password ? { password: form.value.password } : {}),
            }
            await axios.put(`/api/users/${props.editingUser.id}`, payload)
        } else {
            await axios.post('/api/users', {
                employee_id: form.value.employee_id,
                email: form.value.email,
                password: form.value.password,
            })
        }
        emit('saved')
        emit('close')
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to save user account.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="isEditMode ? 'Edit User Account' : 'Add User Account'"
        :subtitle="isEditMode ? 'Update username or set a new password for this account.' : 'Assign an employee to a login account with username and password.'"
        :submit-text="isEditMode ? 'Update Account' : 'Create Account'"
        :loading="isSaving"
        max-width="max-w-md"
        @close="emit('close')"
        @submit="saveUser"
    >
        <ModalErrorSummary :errors="errors" :message="generalModalError" />

        <div v-if="!isEditMode">
            <label class="block text-xs font-medium text-gray-700 mb-1">
                Employee <span class="text-red-500">*</span>
            </label>
            <select
                v-model="form.employee_id"
                required
                :class="errors.employee_id ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                class="w-full border rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-primary"
            >
                <option value="">— Select Employee —</option>
                <option
                    v-for="emp in effectiveEmployees"
                    :key="emp.id"
                    :value="emp.employee_id"
                    :disabled="isEmployeeAssigned(emp.employee_id)"
                >
                    {{ emp.employee_id }} — {{ emp.first_name }} {{ emp.last_name }}{{ isEmployeeAssigned(emp.employee_id) ? ' (Assigned)' : '' }}
                </option>
            </select>
            <p v-if="errors.employee_id" class="mt-1 text-xs text-red-600">{{ errors.employee_id[0] }}</p>
        </div>

        <div v-else class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2.5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-900 truncate">{{ editingDisplayName }}</p>
                <p v-if="editingUser?.employee_id" class="text-xs text-gray-500">Employee ID: {{ editingUser.employee_id }}</p>
            </div>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-800">
                Employee
            </span>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">
                Username <span class="text-red-500">*</span>
            </label>
            <input
                v-model="form.email"
                type="text"
                required
                placeholder="e.g. john.doe or emp001"
                :class="errors.email ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
            />
            <p class="mt-1 text-[11px] text-gray-400">The username or email used to sign in.</p>
            <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email[0] }}</p>
        </div>

        <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">
                {{ isEditMode ? 'New Password (Optional)' : 'Password' }}
                <span v-if="!isEditMode" class="text-red-500">*</span>
            </label>
            <input
                v-model="form.password"
                type="password"
                minlength="8"
                :required="!isEditMode"
                autocomplete="new-password"
                :placeholder="isEditMode ? 'Leave blank to keep existing password' : 'Minimum 8 characters'"
                :class="errors.password ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
            />
            <p class="mt-1 text-[11px] text-gray-400">
                {{ isEditMode ? 'Leave empty to keep the current password, or enter at least 8 characters.' : 'Must be at least 8 characters long.' }}
            </p>
            <p v-if="errors.password" class="mt-1 text-xs text-red-600">{{ errors.password[0] }}</p>
        </div>
    </BaseModal>
</template>
