<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import UserAccountModal from './UserAccountModal.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'employee_name', label: 'Employee Name' },
    { key: 'email', label: 'Username' },
    { key: 'employee_id', label: 'Employee ID' },
    { key: 'created_at', label: 'Created Date' },
]

const users = ref([])
const employees = ref([])
const assignedEmployeeIds = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const editingUser = ref(null)

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const userToDelete = ref(null)

const employeeMap = computed(() => {
    const map = {}
    for (const emp of employees.value) {
        map[emp.employee_id] = emp
    }
    return map
})

const resolveEmployeeName = (user) => {
    const emp = employeeMap.value[user.employee_id] || user.employee
    if (emp) return `${emp.first_name} ${emp.last_name}`.trim()
    return user.name || user.email || '-'
}

const fetchUsers = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/users', {
            params: { search, per_page: 50 },
        })
        users.value = response.data.users?.data || response.data.users || []
        employees.value = response.data.employees || []
        assignedEmployeeIds.value = response.data.assignedEmployeeIds || []
    } catch (error) {
        console.error('Error fetching users:', error)
    } finally {
        isLoading.value = false
    }
}

const openAddModal = () => {
    editingUser.value = null
    isModalOpen.value = true
}

const openEditModal = (user) => {
    editingUser.value = user
    isModalOpen.value = true
}

const openDeleteModal = (user) => {
    userToDelete.value = user
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    userToDelete.value = null
}

const confirmDeleteUser = async () => {
    if (!userToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/users/${userToDelete.value.id}`)
        isDeleteModalOpen.value = false
        userToDelete.value = null
        fetchUsers(searchQuery.value)
    } catch (error) {
        console.error('Error deleting user:', error)
    } finally {
        isDeleting.value = false
    }
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchUsers(newValue)
    }, 400)
})

onMounted(() => fetchUsers())
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        title="User Accounts"
        subtitle="Manage employee login accounts, usernames, and passwords."
    >
        <template #actions>
            <button
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>Add User Account</span>
            </button>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search by employee name or username..."
            :columns="columns"
            :items="users"
            :loading="isLoading"
            empty-message="No user accounts yet. Click 'Add User Account' to create one."
        >
            <template #cell(employee_name)="{ item }">
                <div class="flex items-center gap-2.5">
                    <span class="font-semibold text-primary">{{ resolveEmployeeName(item) }}</span>
                </div>
            </template>

            <template #cell(email)="{ value }">
                <span class="font-mono text-xs text-primary/80">{{ value }}</span>
            </template>

            <template #cell(employee_id)="{ value }">
                <span class="inline-flex items-center rounded-full bg-ice border border-blue-200 px-2.5 py-0.5 text-xs font-medium text-secondary">
                    {{ value || '-' }}
                </span>
            </template>

            <template #cell(created_at)="{ value }">
                <span class="whitespace-nowrap text-xs text-primary/60">
                    {{ value ? value.slice(0, 10) : '-' }}
                </span>
            </template>

            <template #actions="{ item }">
                <div class="inline-flex items-center gap-2">
                    <button
                        @click="openEditModal(item)"
                        class="p-1.5 text-secondary hover:text-primary cursor-pointer"
                        title="Edit / Set Password"
                    >
                        <Pencil class="w-4 h-4" />
                    </button>
                    <button
                        @click="openDeleteModal(item)"
                        class="p-1.5 text-secondary hover:text-red-600 cursor-pointer"
                        title="Delete"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </BaseTable>

        <UserAccountModal
            :show="isModalOpen"
            :editing-user="editingUser"
            :employees="employees"
            :assigned-employee-ids="assignedEmployeeIds"
            @close="isModalOpen = false"
            @saved="fetchUsers(searchQuery)"
        />

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete User Account"
            subtitle="This action cannot be undone."
            :message="userToDelete
                ? `Are you sure you want to delete the user account for '${resolveEmployeeName(userToDelete)}' (${userToDelete.email})?`
                : 'Are you sure you want to delete this user account?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteUser"
        />
    </PageContainer>
</template>
