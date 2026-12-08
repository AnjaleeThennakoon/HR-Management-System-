import { onUnmounted, ref, toValue, watch } from 'vue';

export function useAdminLeaveNotifications(userIdSource) {
    const latestNotification = ref(null);
    const notifications = ref([]);
    const unreadCount = ref(0);

    let activeChannel = null;

    const cleanup = () => {
        if (activeChannel && window.Echo) {
            window.Echo.leave(activeChannel);
            activeChannel = null;
        }
    };

    const subscribe = (id) => {
        cleanup();

        if (!id || !window.Echo) {
            return;
        }

        const channelName = `App.Models.User.${id}`;
        activeChannel = channelName;

        window.Echo.private(channelName).notification((payload) => {
            const item = {
                id: payload.id,
                leaveId: payload.leave_id,
                employeeId: payload.employee_id,
                reason: payload.reason,
                createdAt: new Date().toISOString(),
            };

            latestNotification.value = item;
            notifications.value.unshift(item);
            unreadCount.value += 1;
        });
    };

    watch(
        () => toValue(userIdSource),
        (newId) => {
            subscribe(newId);
        },
        { immediate: true }
    );

    onUnmounted(() => {
        cleanup();
    });

    const markAllAsRead = () => {
        unreadCount.value = 0;
    };

    return {
        latestNotification,
        notifications,
        unreadCount,
        markAllAsRead,
    };
}
