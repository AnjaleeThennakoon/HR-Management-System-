<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import { parseApiError } from '@/utils/apiErrors'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'name', label: 'Designation' },
    { key: 'upper_level', label: 'Reports To' },
    { key: 'level', label: 'Level' },
]

const designations = ref([])
const allDesignations = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})
const generalModalError = ref('')

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const designationToDelete = ref(null)

const form = ref({
    name: '',
    upper_level: '',
})

const designationNameById = computed(() => {
    const map = {}
    for (const item of allDesignations.value) {
        map[item.id] = item.name
    }
    return map
})

const parentOptions = computed(() => {
    return allDesignations.value.filter((d) => d.id !== editingId.value)
})

const resolveUpperLevelName = (item) => {
    if (!item.upper_level) return '-'
    if (typeof item.upper_level === 'object') return item.upper_level.name || '-'
    return designationNameById.value[item.upper_level] || '-'
}

const fetchDesignations = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/designations', {
            params: { search, per_page: 100 },
        })
        const list = response.data.designations?.data || response.data.designations || []
        designations.value = list
        allDesignations.value = response.data.allDesignations || list
    } catch (error) {
        console.error('Error fetching designations:', error)
    } finally {
        isLoading.value = false
    }
}

const openAddModal = () => {
    editingId.value = null
    errors.value = {}
    generalModalError.value = ''
    form.value = { name: '', upper_level: '' }
    isModalOpen.value = true
}

const openEditModal = (item) => {
    editingId.value = item.id
    errors.value = {}
    generalModalError.value = ''
    const upperLevelId = typeof item.upper_level === 'object' ? item.upper_level?.id : item.upper_level
    form.value = {
        name: item.name || '',
        upper_level: upperLevelId ?? '',
    }
    isModalOpen.value = true
}

const saveDesignation = async () => {
    isSaving.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        const payload = {
            name: form.value.name,
            upper_level: form.value.upper_level || null,
        }
        if (editingId.value) {
            await axios.put(`/api/designations/${editingId.value}`, payload)
        } else {
            await axios.post('/api/designations', payload)
        }
        isModalOpen.value = false
        fetchDesignations(searchQuery.value)
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to save designation.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}

const openDeleteModal = (item) => {
    designationToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    designationToDelete.value = null
}

const confirmDeleteDesignation = async () => {
    if (!designationToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/designations/${designationToDelete.value.id}`)
        isDeleteModalOpen.value = false
        designationToDelete.value = null
        fetchDesignations(searchQuery.value)
    } catch (error) {
        console.error('Error deleting designation:', error)
    } finally {
        isDeleting.value = false
    }
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchDesignations(newValue)
    }, 400)
})

onMounted(() => fetchDesignations())
onUnmounted(() => clearTimeout(searchTimeout))
</script>

<template>
    <PageContainer
        title="Designations"
        subtitle="Manage your organization's designations & job levels."
    >
        <template #actions>
            <button
                @click="openAddModal"
                class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
            >
                <Plus class="w-4 h-4" />
                <span>Add Designation</span>
            </button>
        </template>

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search designations..."
            :columns="columns"
            :items="designations"
            :loading="isLoading"
            empty-message="No designations yet. Click 'Add Designation' to create your first one."
        >
            <template #cell(name)="{ item }">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-ice border border-blue-200 text-[11px] font-bold text-secondary">
                        {{ (item.name || '').slice(0, 2).toUpperCase() }}
                    </div>
                    <span class="font-semibold text-primary">{{ item.name }}</span>
                </div>
            </template>

            <template #cell(upper_level)="{ item }">
                <span class="inline-flex items-center rounded-full bg-ice-soft border border-blue-200/80 px-2.5 py-0.5 text-xs font-medium text-primary/80">
                    {{ resolveUpperLevelName(item) }}
                </span>
            </template>

            <template #cell(level)="{ value }">
                <span class="inline-flex items-center rounded-full bg-ice border border-blue-200 px-2.5 py-0.5 text-xs font-bold text-secondary">
                    L{{ value }}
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
            :title="editingId ? 'Edit Designation' : 'Add New Designation'"
            :subtitle="editingId ? 'Update designation hierarchy below. Levels recalculate automatically.' : 'Create a designation and optionally link its upper level.'"
            :submit-text="editingId ? 'Update Designation' : 'Add Designation'"
            :loading="isSaving"
            max-width="max-w-md"
            @close="isModalOpen = false"
            @submit="saveDesignation"
        >
            <ModalErrorSummary :errors="errors" :message="generalModalError" />

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Designation Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="e.g. Software Engineer"
                    :class="errors.name ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">
                    Upper Level
                </label>
                <select
                    v-model="form.upper_level"
                    :class="errors.upper_level ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="">— None (Top Level) —</option>
                    <option
                        v-for="d in parentOptions"
                        :key="d.id"
                        :value="d.id"
                    >
                        {{ d.name }} (L{{ d.level }})
                    </option>
                </select>
                <p v-if="errors.upper_level" class="mt-1 text-xs text-red-600">{{ errors.upper_level[0] }}</p>
            </div>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Designation"
            subtitle="This action cannot be undone."
            :message="designationToDelete
                ? `Are you sure you want to delete designation '${designationToDelete.name}'?`
                : 'Are you sure you want to delete this designation?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteDesignation"
        />
    </PageContainer>
</template>
