<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'

const columns = [
    { key: 'start_date', label: 'Start Date' },
    { key: 'end_date', label: 'End Date' },
    { key: 'staff_name', label: 'Staff Name' },
    { key: 'reason', label: 'Reason' },
    { key: 'status', label: 'Leave Status' },
]

const selectedMonth = ref(new Date().toISOString().slice(0, 7))
const rawReport = ref([])
const isLoading = ref(false)

const flattenedLeaves = computed(() => {
    const rows = []
    for (const emp of rawReport.value) {
        const staffName = `${emp.first_name || ''} ${emp.last_name || ''}`.trim()
        for (const leave of emp.leaves || []) {
            rows.push({
                ...leave,
                staff_name: staffName || '-',
            })
        }
    }
    return rows
})

const fetchLeaveReport = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/reports/monthly-leave', {
            params: { month: selectedMonth.value },
        })
        rawReport.value = response.data.report || []
    } catch (error) {
        console.error('Error fetching monthly leave report:', error)
    } finally {
        isLoading.value = false
    }
}

onMounted(fetchLeaveReport)
</script>

<template>
    <PageContainer
        title="Monthly Leave Report"
        subtitle="Summary of employee leaves taken per month."
    >
        <template #actions>
            <input
                v-model="selectedMonth"
                @change="fetchLeaveReport"
                type="month"
                class="border border-blue-200 rounded-lg bg-surface px-3 py-1.5 text-sm text-primary focus:outline-none focus:border-secondary"
            />
        </template>

        <BaseTable
            :searchable="false"
            :columns="columns"
            :items="flattenedLeaves"
            :loading="isLoading"
            empty-message="No leave records found for this month."
        >
            <template #cell(staff_name)="{ value }">
                <span class="font-medium text-primary">{{ value }}</span>
            </template>

            <template #cell(status)="{ value }">
                <span class="inline-flex rounded-full bg-ice border border-blue-200 px-2.5 py-0.5 text-xs font-semibold capitalize text-secondary">
                    {{ value || '-' }}
                </span>
            </template>
        </BaseTable>
    </PageContainer>
</template>
