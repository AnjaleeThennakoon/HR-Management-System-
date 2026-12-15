<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { useAuth } from '@/composables/useAuth'
import { parseApiError } from '@/utils/apiErrors'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'name', label: 'Holiday Name' },
    { key: 'date', label: 'Date' },
    { key: 'type', label: 'Type' },
]

const { isAdmin } = useAuth()

const holidays = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})
const generalModalError = ref('')

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const holidayToDelete = ref(null)

const defaultForm = () => ({
    name: '',
    date: new Date().toISOString().slice(0, 10),
    type: 'public',
})

const form = ref(defaultForm())

const fetchHolidays = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/holidays', {
            params: { search },
        })
        holidays.value = response.data.holidays?.data || response.data.holidays || []
    } catch (error) {
        console.error('Error fetching holidays:', error)
    } finally {
        isLoading.value = false
    }
}

const openAddModal = () => {
    if (!isAdmin.value) return
    editingId.value = null
    errors.value = {}
    generalModalError.value = ''
    form.value = defaultForm()
    isModalOpen.value = true
}

const openEditModal = (item) => {
    if (!isAdmin.value) return
    editingId.value = item.id
    errors.value = {}
    generalModalError.value = ''
    form.value = {
        name: item.name || '',
        date: item.date ? item.date.slice(0, 10) : '',
        type: item.type || 'public',
    }
    isModalOpen.value = true
}

const saveHoliday = async () => {
    if (!isAdmin.value) return
    isSaving.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        if (editingId.value) {
            await axios.put(`/api/holidays/${editingId.value}`, form.value)
        } else {
            await axios.post('/api/holidays', form.value)
        }
        isModalOpen.value = false
        fetchHolidays(searchQuery.value)
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to save holiday.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}

const openDeleteModal = (item) => {
    if (!isAdmin.value) return
    holidayToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    holidayToDelete.value = null
}

const confirmDeleteHoliday = async () => {
    if (!isAdmin.value || !holidayToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/holidays/${holidayToDelete.value.id}`)
        isDeleteModalOpen.value = false
        holidayToDelete.value = null
        fetchHolidays(searchQuery.value)
    } catch (error) {
        console.error('Error deleting holiday:', error)
    } finally {
        isDeleting.value = false
    }
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchHolidays(newValue)
    }, 400)
})

onMounted(fetchHolidays)
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        title="Holidays"
        subtitle="Manage company holidays and calendar events."
    >
        <template #actions>
            <button
                v-if="isAdmin"
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>Add Holiday</span>
            </button>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search holidays..."
            :columns="columns"
            :items="holidays"
            :loading="isLoading"
            empty-message="No holidays scheduled yet."
        >
            <template #cell(name)="{ value }">
                <span class="font-medium text-gray-900">{{ value }}</span>
            </template>

            <template #cell(date)="{ value }">
                <span class="whitespace-nowrap">{{ value ? value.slice(0, 10) : '-' }}</span>
            </template>

            <template #cell(type)="{ value }">
                <span class="capitalize">{{ value || 'public' }}</span>
            </template>

            <template #actions="{ item }">
                <div v-if="isAdmin" class="inline-flex items-center gap-2">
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
                <span v-else class="text-xs text-gray-300">-</span>
            </template>
        </BaseTable>

        <BaseModal
            v-if="isAdmin"
            :show="isModalOpen"
            :title="editingId ? 'Edit Holiday' : 'Add New Holiday'"
            :subtitle="editingId ? 'Update holiday details below.' : 'Enter details for the new company holiday.'"
            :submit-text="editingId ? 'Update Holiday' : 'Add Holiday'"
            :loading="isSaving"
            max-width="max-w-md"
            @close="isModalOpen = false"
            @submit="saveHoliday"
        >
            <ModalErrorSummary :errors="errors" :message="generalModalError" />

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Holiday Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="e.g., Independence Day"
                    class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Date <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.date"
                    type="date"
                    required
                    class="w-full border border-blue-200 rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <p v-if="errors.date" class="mt-1 text-xs text-red-600">{{ errors.date[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Type <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="form.type"
                    class="w-full border border-blue-200 rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="public">Public</option>
                    <option value="company">Company</option>
                    <option value="optional">Optional</option>
                </select>
                <p v-if="errors.type" class="mt-1 text-xs text-red-600">{{ errors.type[0] }}</p>
            </div>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Holiday"
            subtitle="This action cannot be undone."
            :message="holidayToDelete
                ? `Are you sure you want to delete holiday '${holidayToDelete.name}'?`
                : 'Are you sure you want to delete this holiday?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteHoliday"
        />
    </PageContainer>
</template>

