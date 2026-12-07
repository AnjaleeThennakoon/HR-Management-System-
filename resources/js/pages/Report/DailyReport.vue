<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'

const columns = [
    { key: 'employee_id', label: 'Employee ID' },
    { key: 'employee_name', label: 'Employee Name' },
    { key: 'in_time', label: 'In Time' },
    { key: 'out_time', label: 'Out Time' },
    { key: 'work_hours', label: 'Work Hours', align: 'right' },
    { key: 'ot_minutes', label: 'OT (mins)', align: 'right' },
    { key: 'late_minutes', label: 'LT (mins)', align: 'right' },
    { key: 'status', label: 'Status' },
]

const selectedDate = ref(new Date().toISOString().split('T')[0])
const attendances = ref([])
const isLoading = ref(false)

const fetchDailyReport = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/reports/daily', {
            params: { date: selectedDate.value },
        })
        attendances.value = response.data.attendances || []
    } catch (error) {
        console.error('Error fetching daily report:', error)
    } finally {
        isLoading.value = false
    }
}

onMounted(fetchDailyReport)
</script>

<template>
    <PageContainer
        title="Daily Attendance Report"
        subtitle="View daily attendance summary by date."
    >
        <template #actions>
            <input
                v-model="selectedDate"
                @change="fetchDailyReport"
                type="date"
                :max="new Date().toISOString().split('T')[0]"
                class="border border-blue-200 rounded-lg bg-surface px-3 py-1.5 text-sm text-primary focus:outline-none focus:border-secondary"
            />
        </template>

        <BaseTable
            :searchable="false"
            :columns="columns"
            :items="attendances"
            :loading="isLoading"
            empty-message="No employees found."
        >
            <template #cell(employee_name)="{ item }">
                <span class="font-medium text-gray-900">
                    {{ `${item.first_name || ''} ${item.last_name || ''}`.trim() || '-' }}
                </span>
            </template>

            <template #cell(work_hours)="{ value }">
                {{ value ?? 0 }}
            </template>

            <template #cell(ot_minutes)="{ value }">
                {{ value ?? 0 }}
            </template>

            <template #cell(late_minutes)="{ value }">
                {{ value ?? 0 }}
            </template>

            <template #cell(status)="{ value }">
                {{ !value || value === 'Incomplete' ? '-' : value }}
            </template>
        </BaseTable>
    </PageContainer>
</template>
