<!-- resources/js/pages/Designations/DesignationView.vue -->
<script setup>
    import { ref, computed, onMounted } from 'vue'
    import axios from 'axios'
    import PageContainer from '@/Layouts/PageContainerLayout.vue'
    import BaseTable from '@/Layouts/TableLayout.vue'
    import BaseModal from '@/Layouts/FormModalLayout.vue'
    import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

    const columns = [
        { key: 'id', label: '#' },
        { key: 'name', label: 'Designation' },
        { key: 'upper_level', label: 'Reports to' },
        { key: 'level', label: 'Level' },
    ]

    const designations = ref([])
    const allDesignations = ref([]) // Dropdown එකට (Reports to) සියලුම designations ගන්න
    const searchQuery = ref('')
    const isLoading = ref(false)

    // Modal & Form State
    const isModalOpen = ref(false)
    const isSaving = ref(false)
    const editingId = ref(null)
    const errors = ref({})

    const form = ref({
        name: '',
        upper_level: '',
        level: '',
    })

    const fetchDesignations = async () => {
        isLoading.value = true
        try {
            const response = await axios.get('/api/designations')
            const list = response.data.designations?.data || response.data.designations || []
            designations.value = list
            allDesignations.value = response.data.allDesignations || list
        } catch (error) {
            console.error('Error fetching designations:', error)
        } finally {
            isLoading.value = false
        }
    }

    // Client-side search (Blade එකේ filterDesignations() වගේම)
    const filteredDesignations = computed(() => {
        if (!searchQuery.value.trim()) return designations.value
        const q = searchQuery.value.toLowerCase()
        return designations.value.filter(
            (d) =>
                d.name?.toLowerCase().includes(q) ||
                d.upper_level_rel?.name?.toLowerCase().includes(q) ||
                d.upperLevel?.name?.toLowerCase().includes(q) ||
                `l${d.level}`.includes(q)
        )
    })

    const openAddModal = () => {
        editingId.value = null
        errors.value = {}
        form.value = { name: '', upper_level: '', level: '' }
        isModalOpen.value = true
    }

    const openEditModal = (item) => {
        editingId.value = item.id
        errors.value = {}
        form.value = {
            name: item.name || '',
            upper_level: item.upper_level || '',
            level: item.level || '',
        }
        isModalOpen.value = true
    }

    const saveDesignation = async () => {
        isSaving.value = true
        errors.value = {}
        try {
            const payload = {
                ...form.value,
                upper_level: form.value.upper_level || null,
            }
            if (editingId.value) {
                await axios.put(`/api/designations/${editingId.value}`, payload)
            } else {
                await axios.post('/api/designations', payload)
            }
            isModalOpen.value = false
            fetchDesignations()
        } catch (error) {
            if (error.response?.status === 422) {
                errors.value = error.response.data.errors || {}
            } else {
                console.error('Error saving designation:', error)
            }
        } finally {
            isSaving.value = false
        }
    }

    const deleteDesignation = async (id) => {
        if (!confirm('Are you sure you want to delete this designation?')) return
        try {
            await axios.delete(`/api/designations/${id}`)
            fetchDesignations()
        } catch (error) {
            console.error('Error deleting designation:', error)
        }
    }

    onMounted(fetchDesignations)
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
            :items="filteredDesignations"
            :loading="isLoading"
            empty-message="No designations yet. Click 'Add Designation' to create your first one."
        >
            <!-- Designation Name + Initials Badge -->
            <template #cell(name)="{ item }">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-50 border border-indigo-100 text-[11px] font-bold text-indigo-700">
                        {{ (item.name || '').slice(0, 2).toUpperCase() }}
                    </div>
                    <span class="font-semibold text-gray-900">{{ item.name }}</span>
                </div>
            </template>

            <!-- Reports to (upperLevel relationship) -->
            <template #cell(upper_level)="{ item }">
                <span class="inline-flex items-center rounded-full bg-gray-100 border border-gray-200/60 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                    {{ item.upper_level_rel?.name || item.upperLevel?.name || '-' }}
                </span>
            </template>

            <!-- Level Badge (e.g. L1, L2) -->
            <template #cell(level)="{ value }">
                <span class="inline-flex items-center rounded-full bg-indigo-50 border border-indigo-100 px-2.5 py-0.5 text-xs font-bold text-indigo-700">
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
                        @click="deleteDesignation(item.id)"
                        class="p-1.5 text-secondary hover:text-red-600 cursor-pointer"
                        title="Delete"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </BaseTable>

        <!-- Add / Edit Designation Modal -->
        <BaseModal
            :show="isModalOpen"
            :title="editingId ? 'Edit Designation' : 'Add Designation'"
            :subtitle="editingId ? 'Update designation details below.' : 'Enter details for the new designation.'"
            :submit-text="editingId ? 'Update Designation' : 'Save Designation'"
            :loading="isSaving"
            @close="isModalOpen = false"
            @submit="saveDesignation"
        >
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Designation Name *</label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="e.g., Senior Software Engineer"
                    required
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Reports To (Upper Level)</label>
                <select
                    v-model="form.upper_level"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:border-primary"
                >
                    <option value="">None (Top Level)</option>
                    <option
                        v-for="desig in allDesignations.filter(d => d.id !== editingId)"
                        :key="desig.id"
                        :value="desig.id"
                    >
                        {{ desig.name }} (L{{ desig.level }})
                    </option>
                </select>
                <p v-if="errors.upper_level" class="mt-1 text-xs text-red-600">{{ errors.upper_level[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Job Level *</label>
                <input
                    v-model="form.level"
                    type="number"
                    min="1"
                    placeholder="e.g., 1"
                    required
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary"
                />
                <p v-if="errors.level" class="mt-1 text-xs text-red-600">{{ errors.level[0] }}</p>
            </div>
        </BaseModal>
    </PageContainer>
</template>
