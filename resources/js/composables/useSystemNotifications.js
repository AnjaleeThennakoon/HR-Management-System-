import { onUnmounted, ref, toValue, watch } from 'vue'
import axios from 'axios'

export function useSystemNotifications(userIdSource) {
    const latestNotification = ref(null)
    const notifications = ref([])
    const unreadCount = ref(0)

    let activeChannel = null

    const normalizeNotification = (raw) => {
        const payload = raw?.data && typeof raw.data === 'object' ? raw.data : raw || {}
        const nestedData = payload?.data && typeof payload.data === 'object' ? payload.data : {}

        return {
            id: raw?.id ?? payload?.id ?? `${Date.now()}-${Math.random()}`,
            type: raw?.type ?? payload?.type ?? 'system_notification',
            title: payload?.title ?? 'Notification',
            message: payload?.message ?? payload?.reason ?? '',
            url: payload?.url ?? nestedData?.url ?? null,
            data: nestedData,
            readAt: raw?.read_at ?? null,
            createdAt: raw?.created_at ?? new Date().toISOString(),
        }
    }

    const fetchExistingNotifications = async () => {
        try {
            const response = await axios.get('/api/notifications')
            const list = Array.isArray(response.data)
                ? response.data
                : (response.data.notifications || response.data.data || [])

            notifications.value = list.map(normalizeNotification)
            unreadCount.value = response.data.unread_count
                ?? list.filter((n) => !n.read_at).length
        } catch {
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

        if (!id) {
            notifications.value = []
            unreadCount.value = 0
            latestNotification.value = null
            return
        }

        fetchExistingNotifications()

        if (!window.Echo) {
            return
        }

        const channelName = `App.Models.User.${id}`
        activeChannel = channelName

        window.Echo.private(channelName).notification((payload) => {
            const item = normalizeNotification(payload)

            latestNotification.value = item
            if (!notifications.value.some((existing) => existing.id === item.id)) {
                notifications.value.unshift(item)
            }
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
        const previousCount = unreadCount.value
        unreadCount.value = 0
        try {
            await axios.post('/api/notifications/read-all')
        } catch {
            unreadCount.value = previousCount
        }
    }

    return {
        latestNotification,
        notifications,
        unreadCount,
        markAllAsRead,
        refreshNotifications: fetchExistingNotifications,
    }
}
