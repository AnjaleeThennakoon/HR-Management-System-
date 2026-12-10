<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { RouterView } from 'vue-router';
import axios from 'axios';
import SidebarMenu from '../Components/SidebarMenu.vue';
import ChangePasswordModal from './ChangePasswordModal.vue';
import NotificationBell from '../Components/NotificationBell.vue';

const appName = import.meta.env.VITE_APP_NAME || 'WorkForce Pro';

const getStoredUser = () => {
    try {
        const raw = localStorage.getItem('user');
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
};

const currentUser = ref(getStoredUser());
const isPasswordModalOpen = ref(false);
const popupNotification = ref(null);
let toastTimer = null;

const isAdmin = computed(() => {
    const user = currentUser.value;
    if (!user) return false;

    const hasAdminRole = Array.isArray(user.roles)
        && user.roles.some((r) => (typeof r === 'string' ? r === 'admin' : r?.name === 'admin'));

    return hasAdminRole || user.role === 'admin';
});

const triggerPopupNotification = (payload) => {
    if (!payload) return;
    const title = typeof payload === 'string'
        ? 'New Notification'
        : (payload.title || 'New Leave Request');
    const message = typeof payload === 'string'
        ? payload
        : (payload.message || payload.body || 'An employee submitted a new leave request.');

    popupNotification.value = {
        id: Date.now(),
        title,
        message,
    };

    if (toastTimer) {
        clearTimeout(toastTimer);
    }

    toastTimer = setTimeout(() => {
        popupNotification.value = null;
    }, 6000);
};

const dismissPopup = () => {
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
    popupNotification.value = null;
};

const handleWindowNotification = (event) => {
    if (isAdmin.value && event?.detail) {
        triggerPopupNotification(event.detail);
    }
};

const fetchCurrentUser = async () => {
    try {
        const response = await axios.get('/api/profile');
        const userData = response.data.user || response.data.data || response.data;
        if (userData && typeof userData === 'object') {
            currentUser.value = userData;
            localStorage.setItem('user', JSON.stringify(userData));
        }
    } catch {
    }
};

onMounted(() => {
    fetchCurrentUser();
    window.addEventListener('app-notification', handleWindowNotification);
});

onUnmounted(() => {
    window.removeEventListener('app-notification', handleWindowNotification);
    if (toastTimer) {
        clearTimeout(toastTimer);
    }
});
</script>

<template>
    <div
        class="grid grid-cols-1 md:grid-cols-[195px_1fr] grid-rows-[40px_1fr_26px] gap-2 h-screen p-2 bg-gradient-to-br from-[#c4dcff] via-[#d6e6ff] to-[#e8f1ff]"
    >
        <header
            class="md:col-span-2 bg-gradient-to-r from-primary to-accent text-blue-50 px-3 flex items-center justify-between font-semibold rounded-lg shadow-sm"
        >
            <span class="tracking-wide">{{ appName }}</span>

            <NotificationBell
                v-if="isAdmin && currentUser?.id"
                :user-id="currentUser.id"
                @new-notification="triggerPopupNotification"
            />
        </header>

        <SidebarMenu
            :user="currentUser"
            @open-password-modal="isPasswordModalOpen = true"
            @logged-out="currentUser = null"
        />

        <main
            class="bg-ice-soft border border-blue-200/90 p-3 overflow-y-auto rounded-lg shadow-sm"
        >
            <RouterView />
        </main>

        <footer
            class="bg-primary text-blue-100 px-3 flex items-center justify-center text-xs rounded-lg"
        >
            © {{ new Date().getFullYear() }} {{ appName }}
        </footer>

        <ChangePasswordModal
            :show="isPasswordModalOpen"
            :user="currentUser"
            @close="isPasswordModalOpen = false"
        />

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 opacity-0 scale-95"
                enter-to-class="translate-y-0 opacity-100 scale-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100 scale-100"
                leave-to-class="translate-y-2 opacity-0 scale-95"
            >
                <div
                    v-if="popupNotification && isAdmin"
                    :key="popupNotification.id"
                    class="fixed top-14 right-4 z-50 max-w-sm w-full bg-white border border-blue-200 rounded-xl shadow-lg p-3.5 flex items-start justify-between gap-3"
                >
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-primary uppercase tracking-wide">
                            {{ popupNotification.title }}
                        </p>
                        <p class="text-sm text-primary/85 mt-0.5 break-words">
                            {{ popupNotification.message }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="dismissPopup"
                        class="text-xs font-semibold text-primary/60 hover:text-primary px-1.5 py-0.5 rounded cursor-pointer shrink-0"
                        aria-label="Close notification"
                    >
                        ✕
                    </button>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
