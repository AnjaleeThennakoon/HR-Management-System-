import { ref, onMounted, onUnmounted } from 'vue'
import axios from 'axios'

export function usePendingSalaryAdvancesCount() {
    const pendingSalaryAdvancesCount = ref(0)

    const fetchPendingCount = async () => {
        try {
            const { data } = await axios.get('/api/salaryAdvanced')
            const list = Array.isArray(data?.salary) ? data.salary : (data?.salary?.data || [])
            pendingSalaryAdvancesCount.value = list.filter(
                (item) => !item.status || String(item.status).toLowerCase() === 'pending'
            ).length
        } catch (error) {
            console.error('Error fetching pending salary advance count:', error)
        }
    }

    onMounted(() => {
        fetchPendingCount()
        window.addEventListener('salary-advances-updated', fetchPendingCount)
    })

    onUnmounted(() => {
        window.removeEventListener('salary-advances-updated', fetchPendingCount)
    })

    return {
        pendingSalaryAdvancesCount,
        refreshPendingSalaryAdvancesCount: fetchPendingCount,
    }
}
