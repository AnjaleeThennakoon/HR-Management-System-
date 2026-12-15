<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import { useAuth } from '@/composables/useAuth'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const { isAdmin } = useAuth()

const columns = [
    { key: 'employee_id', label: 'Emp ID' },
    { key: 'full_name', label: 'Name' },
    { key: 'nic', label: 'NIC' },
    { key: 'date_of_birth', label: 'DOB' },
    { key: 'phone', label: 'Phone' },
    { key: 'address', label: 'Address' },
    { key: 'department', label: 'Department' },
    { key: 'designation', label: 'Designation' },
    { key: 'shift_in', label: 'Shift In' },
    { key: 'shift_out', label: 'Shift Out' },
    { key: 'salary', label: 'Salary', align: 'right' },
]

const employees = ref([])
const departments = ref([])
const designations = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const employeeToDelete = ref(null)

const visibleEmployees = computed(() => {
    return employees.value
})

const defaultForm = () => ({
    employee_id: '',
    first_name: '',
    last_name: '',
    date_of_birth: '',
    gender: 'Male',
    nic: '',
    phone: '',
    address: '',
    salary: '',
    shift_in: '08:30',
    shift_out: '17:30',
    department_id: '',
    designation_id: '',
})

const form = ref(defaultForm())

const fetchEmployees = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/employees', {
            params: { search },
        })

        employees.value = response.data.employees?.data || response.data.employees || []
        departments.value = response.data.departments || []
        designations.value = response.data.designations || []
    } catch (error) {
        console.error('Error fetching employees:', error)
    } finally {
        isLoading.value = false
    }
}

const openAddModal = () => {
    if (!isAdmin.value) return
    editingId.value = null
    errors.value = {}
    form.value = defaultForm()
    isModalOpen.value = true
}

const openEditModal = (item) => {
    editingId.value = item.id
    errors.value = {}
    form.value = {
        id: item.id,
        employee_id: item.employee_id || '',
        first_name: item.first_name || '',
        last_name: item.last_name || '',
        date_of_birth: item.date_of_birth || '',
        gender: item.gender || 'Male',
        nic: item.nic || '',
        phone: item.phone || '',
        address: item.address || '',
        salary: item.salary || '',
        shift_in: item.shift_in ? item.shift_in.slice(0, 5) : '08:30',
        shift_out: item.shift_out ? item.shift_out.slice(0, 5) : '17:30',
        department_id: item.department_id || '',
        designation_id: item.designation_id || '',
    }
    isModalOpen.value = true
}

const saveEmployee = async () => {
    isSaving.value = true
    errors.value = {}
    try {
        if (editingId.value) {
            await axios.put(`/api/employees/${editingId.value}`, form.value)
        } else if (isAdmin.value) {
            await axios.post('/api/employees', form.value)
        }
        isModalOpen.value = false
        fetchEmployees(searchQuery.value)
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
        } else {
            console.error('Error saving employee:', error)
        }
    } finally {
        isSaving.value = false
    }
}

const openDeleteModal = (item) => {
    if (!isAdmin.value) return
    employeeToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    employeeToDelete.value = null
}

const confirmDeleteEmployee = async () => {
    if (!isAdmin.value || !employeeToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/employees/${employeeToDelete.value.id}`)
        isDeleteModalOpen.value = false
        employeeToDelete.value = null
        fetchEmployees(searchQuery.value)
    } catch (error) {
        console.error('Error deleting employee:', error)
    } finally {
        isDeleting.value = false
    }
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchEmployees(newValue)
    }, 400)
})

onMounted(() => fetchEmployees())
</script>

<template>
    <PageContainer
        :title="isAdmin ? 'Employees' : 'My Profile'"
        :subtitle="isAdmin ? 'Manage your team members here.' : 'View and update your personal details.'"
    >
        <template #actions>
            <button
                v-if="isAdmin"
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>Add Employee</span>
            </button>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search by employee name..."
            :columns="columns"
            :items="visibleEmployees"
            :loading="isLoading"
        >
            <template #cell(full_name)="{ item }">
                <span class="font-medium text-gray-900 whitespace-nowrap">
                    {{ item.first_name }} {{ item.last_name }}
                </span>
            </template>

            <template #cell(department)="{ item }">
                {{ item.department?.name || '-' }}
            </template>

            <template #cell(designation)="{ item }">
                {{ item.designation?.name || '-' }}
            </template>

            <template #cell(shift_in)="{ value }">
                <span class="whitespace-nowrap">
                    {{ value ? value.slice(0, 5) : '-' }}
                </span>
            </template>

            <template #cell(shift_out)="{ value }">
                <span class="whitespace-nowrap">
                    {{ value ? value.slice(0, 5) : '-' }}
                </span>
            </template>

            <template #cell(salary)="{ value }">
                <span class="whitespace-nowrap">
                    Rs. {{ Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                </span>
            </template>

            <template #actions="{ item }">
                <div class="inline-flex items-center gap-2">
                    <button @click="openEditModal(item)" class="p-1.5 text-secondary hover:text-primary cursor-pointer" title="Edit">
                        <Pencil class="w-4 h-4" />
                    </button>
                    <button
                        v-if="isAdmin"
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
            :title="editingId ? (isAdmin ? 'Edit Employee' : 'Edit My Details') : 'Add Employee'"
            :subtitle="editingId ? 'Update employee details below.' : 'Fill in the details to register a new employee.'"
            :submit-text="editingId ? 'Update' : 'Save Employee'"
            :loading="isSaving"
            max-width="max-w-2xl"
            @close="isModalOpen = false"
            @submit="saveEmployee"
        >
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Employee ID *</label>
                    <input
                        v-model="form.employee_id"
                        type="text"
                        placeholder="EMP001"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    />
                    <p v-if="errors.employee_id" class="mt-1 text-xs text-red-600">{{ errors.employee_id[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">NIC *</label>
                    <input
                        v-model="form.nic"
                        type="text"
                        placeholder="200012345678"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    />
                    <p v-if="errors.nic" class="mt-1 text-xs text-red-600">{{ errors.nic[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">First Name *</label>
                    <input
                        v-model="form.first_name"
                        type="text"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.first_name" class="mt-1 text-xs text-red-600">{{ errors.first_name[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Last Name *</label>
                    <input
                        v-model="form.last_name"
                        type="text"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.last_name" class="mt-1 text-xs text-red-600">{{ errors.last_name[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Date of Birth *</label>
                    <input
                        v-model="form.date_of_birth"
                        type="date"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.date_of_birth" class="mt-1 text-xs text-red-600">{{ errors.date_of_birth[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Gender *</label>
                    <select
                        v-model="form.gender"
                        required
                        class="w-full border border-blue-200 rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                    >
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                    <p v-if="errors.gender" class="mt-1 text-xs text-red-600">{{ errors.gender[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Phone *</label>
                    <input
                        v-model="form.phone"
                        type="text"
                        placeholder="0771234567"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.phone" class="mt-1 text-xs text-red-600">{{ errors.phone[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Basic Salary (Rs.) *</label>
                    <input
                        v-model="form.salary"
                        type="number"
                        step="0.01"
                        placeholder="50000.00"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    />
                    <p v-if="errors.salary" class="mt-1 text-xs text-red-600">{{ errors.salary[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Department *</label>
                    <select
                        v-model="form.department_id"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    >
                        <option value="" disabled>Select Department</option>
                        <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                            {{ dept.name }}
                        </option>
                    </select>
                    <p v-if="errors.department_id" class="mt-1 text-xs text-red-600">{{ errors.department_id[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Designation *</label>
                    <select
                        v-model="form.designation_id"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    >
                        <option value="" disabled>Select Designation</option>
                        <option v-for="desig in designations" :key="desig.id" :value="desig.id">
                            {{ desig.name }}
                        </option>
                    </select>
                    <p v-if="errors.designation_id" class="mt-1 text-xs text-red-600">{{ errors.designation_id[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Shift In *</label>
                    <input
                        v-model="form.shift_in"
                        type="time"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    />
                    <p v-if="errors.shift_in" class="mt-1 text-xs text-red-600">{{ errors.shift_in[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Shift Out *</label>
                    <input
                        v-model="form.shift_out"
                        type="time"
                        :disabled="!isAdmin"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary disabled:bg-ice/60 disabled:text-primary/55"
                    />
                    <p v-if="errors.shift_out" class="mt-1 text-xs text-red-600">{{ errors.shift_out[0] }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-primary/85 mb-1">Address *</label>
                    <input
                        v-model="form.address"
                        type="text"
                        placeholder="Colombo"
                        required
                        class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.address" class="mt-1 text-xs text-red-600">{{ errors.address[0] }}</p>
                </div>
            </div>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Employee"
            subtitle="This action cannot be undone."
            :message="employeeToDelete
                ? `Are you sure you want to delete ${employeeToDelete.first_name} ${employeeToDelete.last_name}?`
                : 'Are you sure you want to delete this employee?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteEmployee"
        />
    </PageContainer>
</template>
