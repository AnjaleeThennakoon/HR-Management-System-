<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'

const columns = [
    { key: 'employee_id', label: 'Employee ID' },
    { key: 'employee_name', label: 'Employee Name' },
    { key: 'present_count', label: 'Present Days', align: 'right' },
    { key: 'absent_count', label: 'Absent Days', align: 'right' },
    { key: 'ot_hours', label: 'OT Hours', align: 'right' },
    { key: 'late_minutes', label: 'Late Time', align: 'right' },
    { key: 'leave_days', label: 'Leave Days', align: 'right' },
]

const selectedMonth = ref(new Date().toISOString().slice(0, 7))
const reportData = ref([])
const isLoading = ref(false)

const formatLateTime = (minutes) => {
    const mins = Number(minutes || 0)
    const h = Math.floor(mins / 60)
    const m = mins % 60
    return `${h > 0 ? `${h}h ` : ''}${m}m`
}

const fetchMonthlyReport = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/reports/monthly', {
            params: { month: selectedMonth.value },
        })
        reportData.value = response.data.report || []
    } catch (error) {
        console.error('Error fetching monthly report:', error)
    } finally {
        isLoading.value = false
    }
}

onMounted(fetchMonthlyReport)
</script>

<template>
    <PageContainer
        title="Monthly Attendance Report"
        subtitle="Monthly attendance breakdown per employee."
    >
        <template #actions>
            <input
                v-model="selectedMonth"
                @change="fetchMonthlyReport"
                type="month"
                class="border border-blue-200 rounded-lg bg-surface px-3 py-1.5 text-sm text-primary focus:outline-none focus:border-secondary"
            />
        </template>

        <BaseTable
            :searchable="false"
            :columns="columns"
            :items="reportData"
            :loading="isLoading"
            empty-message="No employees found."
        >
            <template #cell(employee_name)="{ item }">
                <span class="font-medium text-gray-900">
                    {{ `${item.first_name || ''} ${item.last_name || ''}`.trim() || '-' }}
                </span>
            </template>

            <template #cell(ot_hours)="{ value }">
                {{ Number(value || 0).toFixed(2) }}
            </template>

            <template #cell(late_minutes)="{ value }">
                {{ formatLateTime(value) }}
            </template>
        </BaseTable>
    </PageContainer>
</template>
