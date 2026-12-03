<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'name', label: 'Holiday Name' },
    { key: 'date', label: 'Date' },
    { key: 'type', label: 'Type' },
]

const holidays = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})
const generalModalError = ref('')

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
    editingId.value = null
    errors.value = {}
    generalModalError.value = ''
    form.value = defaultForm()
    isModalOpen.value = true
}

const openEditModal = (item) => {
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

const deleteHoliday = async (id) => {
    if (!confirm('Are you sure you want to delete this holiday?')) return
    try {
        await axios.delete(`/api/holidays/${id}`)
        fetchHolidays(searchQuery.value)
    } catch (error) {
        console.error('Error deleting holiday:', error)
    }
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchHolidays(newValue)
    }, 400)
})

onMounted(() => fetchHolidays())
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        title="Holidays"
        subtitle="Manage company holidays and calendar events."
    >
        <template #actions>
            <button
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
            <template #cell(name)="{ item }">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-50 border border-rose-100 text-[11px] font-bold text-rose-700">
                        {{ (item.name || '').slice(0, 2).toUpperCase() }}
                    </div>
                    <span class="font-semibold text-gray-900">{{ item.name }}</span>
                </div>
            </template>

            <template #cell(date)="{ value }">
                <span class="whitespace-nowrap">{{ value ? value.slice(0, 10) : '-' }}</span>
            </template>

            <template #cell(type)="{ value }">
                <span
                    :class="value === 'special' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-50 text-indigo-700'"
                    class="px-2.5 py-0.5 rounded-full text-xs font-medium capitalize whitespace-nowrap"
                >
                    {{ value || 'public' }}
                </span>
            </template>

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
                        @click="deleteHoliday(item.id)"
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
                <label class="block text-xs font-medium text-gray-700 mb-1">
                    Holiday Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="e.g. Independence Day"
                    :class="errors.name ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">
                    Date <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.date"
                    type="date"
                    required
                    :class="errors.date ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
                />
                <p v-if="errors.date" class="mt-1 text-xs text-red-600">{{ errors.date[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">
                    Type <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="form.type"
                    required
                    :class="errors.type ? 'border-red-400 bg-red-50/30' : 'border-gray-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-primary"
                >
                    <option value="public">Public</option>
                    <option value="special">Special</option>
                </select>
                <p v-if="errors.type" class="mt-1 text-xs text-red-600">{{ errors.type[0] }}</p>
            </div>
        </BaseModal>
    </PageContainer>
</template>
