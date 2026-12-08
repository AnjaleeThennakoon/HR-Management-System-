import { ref, onMounted, onUnmounted } from 'vue'
import axios from 'axios'

export function usePendingLeavesCount() {
    const pendingCount = ref(0)

    const fetchPendingCount = async () => {
        try {
            const { data } = await axios.get('/api/leaves')

            const raw = Array.isArray(data?.leaves)
                ? data.leaves
                : Array.isArray(data?.leaves?.data)
                    ? data.leaves.data
                    : Array.isArray(data)
                        ? data
                        : Array.isArray(data?.data)
                            ? data.data
                            : Array.isArray(data?.data?.data)
                                ? data.data.data
                                : []

            pendingCount.value = raw.filter(
                (item) => String(item?.status ?? '').trim().toLowerCase() === 'pending'
            ).length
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
