<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'

const columns = [
    { key: 'date', label: 'Date' },
    { key: 'employee_id', label: 'Emp ID' },
    { key: 'employee', label: 'Name' },
    { key: 'scheduled_in', label: 'Shift In' },
    { key: 'actual_in', label: 'In Time' },
    { key: 'late_minutes', label: 'Late Hours', align: 'right' },
]

const today = new Date()
const thirtyDaysAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000)

const startDate = ref(thirtyDaysAgo.toISOString().split('T')[0])
const endDate = ref(today.toISOString().split('T')[0])
const lateHoursData = ref([])
const isLoading = ref(false)

const sortedReport = computed(() => {
    return [...lateHoursData.value].sort((a, b) => (a.date || '').localeCompare(b.date || ''))
})

const formatLateDuration = (minutes) => {
    const mins = Number(minutes || 0)
    const hours = Math.floor(mins / 60)
    const remMins = mins % 60
    if (hours > 0) {
        return `${hours} hours${remMins > 0 ? ` ${remMins} min` : ''}`
    }
    return `${mins} min`
}

const fetchLateHoursReport = async () => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/reports/late-hours', {
            params: {
                start: startDate.value,
                end: endDate.value,
            },
        })
        lateHoursData.value = response.data.report || []
    } catch (error) {
        console.error('Error fetching late hours report:', error)
    } finally {
        isLoading.value = false
    }
}

onMounted(fetchLateHoursReport)
</script>

<template>
    <PageContainer
        title="Late Hours Report"
        subtitle="Review late arrivals during a selected date range."
    >
        <template #actions>
            <div class="inline-flex items-center gap-2">
                <input
                    v-model="startDate"
                    @change="fetchLateHoursReport"
                    type="date"
                    class="border border-blue-200 rounded-lg bg-surface px-3 py-1.5 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <span class="text-xs text-primary/65">to</span>
                <input
                    v-model="endDate"
                    @change="fetchLateHoursReport"
                    type="date"
                    class="border border-blue-200 rounded-lg bg-surface px-3 py-1.5 text-sm text-primary focus:outline-none focus:border-secondary"
                />
            </div>
        </template>

        <BaseTable
            :searchable="false"
            :columns="columns"
            :items="sortedReport"
            :loading="isLoading"
            empty-message="No late arrivals found for this date range."
        >
            <template #cell(late_minutes)="{ value }">
                <span class="font-medium text-amber-700">
                    {{ formatLateDuration(value) }}
                </span>
            </template>
        </BaseTable>
    </PageContainer>
</template>
