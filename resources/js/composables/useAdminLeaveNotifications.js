import { onUnmounted, ref, toValue, watch } from 'vue'
import axios from 'axios'

export function useAdminLeaveNotifications(userIdSource) {
    const latestNotification = ref(null)
    const notifications = ref([])
    const unreadCount = ref(0)

    let activeChannel = null

    const mapNotificationItem = (raw) => {
        const data = raw?.data && typeof raw.data === 'object' ? raw.data : raw
        return {
            id: raw?.id || data?.id || `${Date.now()}-${Math.random()}`,
            leaveId: data?.leave_id ?? data?.leaveId ?? '',
            employeeId: data?.employee_id ?? data?.employeeId ?? '',
            employeeName: data?.employee_name ?? data?.employeeName ?? '',
            reason: data?.reason || 'New leave request submitted.',
            createdAt: raw?.created_at || new Date().toISOString(),
        }
    }

    const fetchExistingNotifications = async () => {
        try {
            const response = await axios.get('/api/notifications')
            const list = Array.isArray(response.data)
                ? response.data
                : (response.data.notifications || response.data.data || [])

            notifications.value = list.map(mapNotificationItem)
            unreadCount.value = response.data.unread_count
                ?? list.filter((n) => !n.read_at).length
        } catch {
            // /api/notifications route එක නැත්නම් live Echo channel එක විතරක් වැඩ කරයි
        }
    }

    const cleanup = () => {
        if (activeChannel && window.Echo) {
            window.Echo.leave(activeChannel)
            activeChannel = null
        }
    }

    const subscribe = (id) => {
        cleanup()

        console.log('[NOTIF DEBUG] userId:', id, '| window.Echo exists:', !!window.Echo)

        if (!id) {
            return
        }

        fetchExistingNotifications()

        if (!window.Echo) {
            console.warn('[NOTIF DEBUG] window.Echo is not defined!')
            return
        }

        const channelName = `App.Models.User.${id}`
        activeChannel = channelName
        console.log('[NOTIF DEBUG] Subscribing to private channel:', channelName)

        window.Echo.private(channelName).notification((payload) => {
            console.log('[NOTIF DEBUG] LIVE ECHO PAYLOAD RECEIVED:', payload)
            const item = mapNotificationItem(payload)

            latestNotification.value = item
            notifications.value.unshift(item)
            unreadCount.value += 1
        })
    }

    watch(
        () => toValue(userIdSource),
        (newId) => {
            subscribe(newId)
        },
        { immediate: true }
    )

    onUnmounted(() => {
        cleanup()
    })

    const markAllAsRead = async () => {
        unreadCount.value = 0
        try {
            await axios.post('/api/notifications/read-all')
        } catch {
        }
    }

    return {
        latestNotification,
        notifications,
        unreadCount,
        markAllAsRead,
    }
}
