<script setup>
import { ref, onMounted } from 'vue'
import { RouterView } from 'vue-router'
import axios from 'axios'
import SidebarMenu from '../Components/SidebarMenu.vue'
import ChangePasswordModal from './ChangePasswordModal.vue'
const appName = import.meta.env.VITE_APP_NAME || 'WorkForce Pro'

const getStoredUser = () => {
    try {
        const raw = localStorage.getItem('user')
        return raw ? JSON.parse(raw) : null
    } catch {
        return null
    }
}

const currentUser = ref(getStoredUser())
const isPasswordModalOpen = ref(false)

const fetchCurrentUser = async () => {
    try {
        const response = await axios.get('/api/profile')
        const userData = response.data.user || response.data.data || response.data
        if (userData && typeof userData === 'object') {
            currentUser.value = userData
            localStorage.setItem('user', JSON.stringify(userData))
        }
    } catch {
    }
}

onMounted(fetchCurrentUser)
</script>

<template>
    <div
        class="grid grid-cols-1 md:grid-cols-[195px_1fr] grid-rows-[40px_1fr_26px] gap-2 h-screen p-2 bg-gradient-to-br from-[#c4dcff] via-[#d6e6ff] to-[#e8f1ff]"
    >
        <header
            class="md:col-span-2 bg-gradient-to-r from-primary to-accent text-blue-50 px-3 flex items-center font-semibold rounded-lg shadow-sm"
        >
            <span class="tracking-wide">{{ appName }}</span>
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
    </div>
</template>
