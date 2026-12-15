<!-- resources/js/pages/Departments/DepartmentsView.vue -->
<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import { Pencil, Plus, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'name', label: 'Department Name' }
]

const departments = ref([])
const isLoading = ref(false)

// Modal & Form State
const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})

// Delete Modal State
const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const departmentToDelete = ref(null)

const form = ref({
    name: '',
})

const fetchDepartments = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/departments')
        departments.value = response.data.departments?.data || response.data.departments || []
    } catch (error) {
        console.error('Error fetching departments:', error)
    } finally {
        isLoading.value = false
    }
}

const openAddModal = () => {
    editingId.value = null
    errors.value = {}
    form.value = { name: '' }
    isModalOpen.value = true
}

const openEditModal = (item) => {
    editingId.value = item.id
    errors.value = {}
    form.value = { name: item.name || '' }
    isModalOpen.value = true
}

const saveDepartment = async () => {
    isSaving.value = true
    errors.value = {}
    try {
        if (editingId.value) {
            await axios.put(`/api/departments/${editingId.value}`, form.value)
        } else {
            await axios.post('/api/departments', form.value)
        }
        isModalOpen.value = false
        fetchDepartments()
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
        } else {
            console.error('Error saving department:', error)
        }
    } finally {
        isSaving.value = false
    }
}

const openDeleteModal = (item) => {
    departmentToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    departmentToDelete.value = null
}

const confirmDeleteDepartment = async () => {
    if (!departmentToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/departments/${departmentToDelete.value.id}`)
        isDeleteModalOpen.value = false
        departmentToDelete.value = null
        fetchDepartments()
    } catch (error) {
        console.error('Error deleting department:', error)
    } finally {
        isDeleting.value = false
    }
}

onMounted(fetchDepartments)
</script>

<template>
    <PageContainer
        title="Departments"
        subtitle="Organize company departments and teams."
    >
        <template #actions>
            <button
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>Add Department</span>
            </button>
        </template>

        <BaseTable :columns="columns" :items="departments" :loading="isLoading">
            <template #actions="{ item }">
                <div class="inline-flex items-center gap-2">
                    <button
                        @click="openEditModal(item)"
                        class="p-1.5 text-secondary hover:text-primary cursor-pointer"
                        title="Edit"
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

        <BaseModal
            :show="isModalOpen"
            :title="editingId ? 'Edit Department' : 'Add Department'"
            :subtitle="editingId ? 'Update the department name below.' : 'Enter a name for the new department.'"
            :submit-text="editingId ? 'Update Department' : 'Save Department'"
            :loading="isSaving"
            @close="isModalOpen = false"
            @submit="saveDepartment"
        >
            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">Department Name *</label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="e.g., Human Resources"
                    required
                    class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Department"
            subtitle="This action cannot be undone."
            :message="departmentToDelete
                ? `Are you sure you want to delete department '${departmentToDelete.name}'?`
                : 'Are you sure you want to delete this department?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteDepartment"
        />
    </PageContainer>
</template>
