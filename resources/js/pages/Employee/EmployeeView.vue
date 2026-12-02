<!-- resources/js/pages/Employee/EmployeeView.vue -->
<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'

const columns = [
    { key: 'employee_id', label: 'Emp ID' },
    { key: 'full_name', label: 'Name' },
    { key: 'phone', label: 'Phone' },
    { key: 'department', label: 'Department' },
    { key: 'designation', label: 'Designation' },
    { key: 'salary', label: 'Salary', align: 'right' },
]

const employees = ref([])
const isLoading = ref(false)

// 2. ඔයාගේ Laravel Backend API එකෙන් data ගන්න
const fetchEmployees = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/employees')
        employees.value = response.data.data || response.data
    } catch (error) {
        console.error('Error fetching employees:', error)
    } finally {
        isLoading.value = false
    }
}

onMounted(fetchEmployees)
</script>

<template>
    <PageContainer title="Employees" subtitle="Manage your team members here.">
        <template #actions>
            <button class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">
                <Plus class="w-4 h-4" />
                <span>Add Employee</span>
            </button>
        </template>

        <BaseTable :columns="columns" :items="employees" :loading="isLoading">
            <!-- Status column එකට විතරක් Badge එකක් දාන විදිය -->
            <template #cell(status)="{ value }">
                <span
                    :class="value === 'Active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                    class="px-2.5 py-0.5 rounded-full text-xs font-medium"
                >
                    {{ value }}
                </span>
            </template>

            <!-- Actions column එක -->
            <template #actions="{ item }">
                <div class="inline-flex items-center gap-2">
                    <button @click="console.log('Edit', item)" class="p-1.5 text-secondary hover:text-primary cursor-pointer">
                        <Pencil class="w-4 h-4" />
                    </button>
                    <button @click="console.log('Delete', item.id)" class="p-1.5 text-secondary hover:text-red-600 cursor-pointer">
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </BaseTable>
    </PageContainer>
</template>
