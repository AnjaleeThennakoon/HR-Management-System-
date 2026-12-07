<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import UserAccountModal from '@/pages/UserAccounts/UserAccountModal.vue'
import { parseApiError } from '@/utils/apiErrors'
import { LogIn, CheckCircle2 } from 'lucide-vue-next'

const router = useRouter()
const appName = import.meta.env.VITE_APP_NAME || 'WorkForce Pro'

const form = ref({
    email: '',
    password: '',
})

const errors = ref({})
const generalError = ref('')
const successMessage = ref('')
const isSubmitting = ref(false)
const isAddUserModalOpen = ref(false)

const submitLogin = async () => {
    isSubmitting.value = true
    errors.value = {}
    generalError.value = ''
    successMessage.value = ''

    try {
        await axios.get('/sanctum/csrf-cookie')
        const response = await axios.post('/api/login', form.value)

        const token = response.data?.token || response.data?.access_token
        if (token) {
            localStorage.setItem('token', token)
            axios.defaults.headers.common['Authorization'] = `Bearer ${token}`
        }

        let userData = response.data?.user || response.data?.data?.user || response.data?.data
        if (!userData || typeof userData !== 'object' || (!userData.id && !userData.email && !userData.name)) {
            const profileRes = await axios.get('/api/profile').catch(() => axios.get('/api/user'))
            userData = profileRes.data?.user || profileRes.data?.data || profileRes.data
        }

        if (userData) {
            localStorage.setItem('user', JSON.stringify(userData))
        }

        await router.push('/dashboard')
    } catch (error) {
        const parsed = parseApiError(error, 'Invalid username or password.')
        errors.value = parsed.errors
        generalError.value = parsed.message
    } finally {
        isSubmitting.value = false
    }
}

const handleAccountCreated = () => {
    successMessage.value = 'User account created. You can now sign in with your credentials.'
}
</script>

<template>
    <main class="flex min-h-screen items-center justify-center bg-gradient-to-br from-[#c4dcff] via-[#d6e6ff] to-[#e8f1ff] px-4 py-8">
        <div class="w-full max-w-md bg-surface rounded-xl border border-blue-200/90 shadow-md p-6 space-y-5">
            <div>
                <h1 class="text-xl font-bold text-primary">Log in to {{ appName }}</h1>
                <p class="mt-1 text-xs text-primary/70">Welcome back! Please enter your details.</p>
            </div>

            <ModalErrorSummary :errors="errors" :message="generalError" />

            <div
                v-if="successMessage"
                class="flex items-center gap-2 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-700"
                role="status"
            >
                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ successMessage }}</span>
            </div>

            <form @submit.prevent="submitLogin" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">
                        Username or Email <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.email"
                        type="text"
                        required
                        autofocus
                        placeholder="Enter username or email"
                        :class="errors.email ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary focus:bg-surface"
                    />
                    <p v-if="errors.email" class="mt-1 text-xs text-red-600">{{ errors.email[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <input
                        v-model="form.password"
                        type="password"
                        required
                        placeholder="••••••••"
                        :class="errors.password ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary focus:bg-surface"
                    />
                    <p v-if="errors.password" class="mt-1 text-xs text-red-600">{{ errors.password[0] }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="isSubmitting"
                    class="w-full inline-flex items-center justify-center gap-2 h-10 bg-primary text-white text-sm font-medium rounded-lg hover:bg-accent disabled:opacity-50 transition-colors cursor-pointer"
                >
                    <LogIn class="w-4 h-4" />
                    <span>{{ isSubmitting ? 'Signing in...' : 'Log in' }}</span>
                </button>
            </form>
        </div>

        <UserAccountModal
            :show="isAddUserModalOpen"
            @close="isAddUserModalOpen = false"
            @saved="handleAccountCreated"
        />
    </main>
</template>
