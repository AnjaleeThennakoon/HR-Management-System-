import { ref, onMounted, onUnmounted } from 'vue'
import axios from 'axios'

export function usePendingLeavesCount() {
    const pendingCount = ref(0)

    const fetchPendingCount = async () => {
        try {
            const { data } = await axios.get('/api/leaves/pending-count')
            pendingCount.value = Number(data?.pendingCount ?? 0)
        } catch (error) {
            console.error('Error fetching pending leave count:', error)
        }
    }

    onMounted(() => {
        fetchPendingCount()
        window.addEventListener('leaves-updated', fetchPendingCount)
    })

    onUnmounted(() => {
        window.removeEventListener('leaves-updated', fetchPendingCount)
    })

    return {
        pendingCount,
        refreshPendingCount: fetchPendingCount,
    }
}
