<script setup>
import { ref, watch } from 'vue';
import { Bell } from 'lucide-vue-next';
import { useAdminLeaveNotifications } from '../composables/useAdminLeaveNotifications';

const props = defineProps({
    userId: {
        type: [Number, String],
        default: null,
    },
});

const emit = defineEmits(['new-notification']);

const isOpen = ref(false);

const { latestNotification, notifications, unreadCount, markAllAsRead } =
    useAdminLeaveNotifications(() => props.userId);

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        markAllAsRead();
    }
};

watch(latestNotification, (item) => {
    if (!item) return;
    console.log('New leave request:', item);

    const empLabel = item.employeeName || `Emp #${item.employeeId || ''}`.trim();
    const leaveLabel = item.leaveId ? `Leave #${item.leaveId}` : 'New Leave';

    emit('new-notification', {
        title: `${leaveLabel} • ${empLabel}`,
        message: item.reason || 'An employee submitted a new leave request.',
    });
});
</script>

<template>
    <div class="relative">
        <button
            type="button"
            @click="toggleDropdown"
            class="relative flex items-center justify-center rounded-md p-1.5 text-blue-50 hover:bg-white/15 transition-colors cursor-pointer"
            aria-label="Notifications"
        >
            <Bell class="w-4 h-4" />
            <span
                v-if="unreadCount > 0"
                class="-top-1 -right-1 absolute flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"
            >
                {{ unreadCount }}
            </span>
        </button>

        <div
            v-if="isOpen"
            class="absolute right-0 mt-2 w-72 rounded-lg border border-blue-200 bg-white p-3 text-gray-800 shadow-lg z-50"
        >
            <div class="mb-2 flex items-center justify-between border-b pb-1.5">
                <span class="text-xs font-semibold text-primary">Leave Notifications</span>
                <button
                    type="button"
                    @click="isOpen = false"
                    class="text-[11px] text-gray-500 hover:text-gray-700 cursor-pointer"
                >
                    Close
                </button>
            </div>

            <div v-if="notifications.length === 0" class="py-3 text-center text-xs text-gray-500">
                No new notifications
            </div>

            <ul v-else class="max-h-60 space-y-2 overflow-y-auto">
                <li
                    v-for="(item, index) in notifications"
                    :key="item.id || index"
                    class="rounded-md bg-blue-50/70 p-2 text-xs border border-blue-100"
                >
                    <p class="font-medium text-primary">
                        Leave #{{ item.leaveId }} (Emp #{{ item.employeeId }})
                    </p>
                    <p class="mt-0.5 text-gray-600">{{ item.reason }}</p>
                </li>
            </ul>
        </div>
    </div>
</template>
