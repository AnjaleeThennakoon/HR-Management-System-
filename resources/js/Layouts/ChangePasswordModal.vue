<script setup>
import { ref, watch } from 'vue'
import axios from 'axios'
import { X, Lock, CheckCircle2, AlertCircle, Loader2 } from 'lucide-vue-next'

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    user: {
        type: Object,
        default: null,
    },
})

const emit = defineEmits(['close', 'updated'])

const form = ref({
    current_password: '',
    new_password: '',
})

const errors = ref({})
const generalError = ref('')
const successMessage = ref('')
const isSubmitting = ref(false)

const resetState = () => {
    form.value = {
        current_password: '',
        new_password: '',
    }
    errors.value = {}
    generalError.value = ''
    successMessage.value = ''
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            resetState()
        }
    }
)

const closeModal = () => {
    if (!isSubmitting.value) {
        emit('close')
    }
}

const submitPasswordChange = async () => {
    errors.value = {}
    generalError.value = ''
    successMessage.value = ''

    if (!props.user?.id) {
        generalError.value = 'User account information not found.'
        return
    }

    isSubmitting.value = true

    try {
        await axios.put(`/api/users/${props.user.id}`, {
            email: props.user.email,
            current_password: form.value.current_password,
            password: form.value.new_password,
            new_password: form.value.new_password,
        })

        successMessage.value = 'Password updated successfully.'
        form.value = {
            current_password: '',
            new_password: '',
        }
        emit('updated')
    } catch (error) {
        const resData = error.response?.data
        if (resData?.errors) {
            errors.value = resData.errors
        }
        generalError.value = resData?.message || 'Unable to update password. Please check your current password.'
    } finally {
        isSubmitting.value = false
    }
}
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="closeModal"
        >
            <div class="w-full max-w-md rounded-xl border border-gray-900 bg-white shadow-xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-gray-900 bg-white text-gray-900">
                            <Lock class="h-4 w-4" :stroke-width="2" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Change Password</h3>
                            <p class="text-[11px] text-gray-500">Update your account password</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeModal"
                        class="rounded-lg border border-gray-300 bg-white p-1 text-gray-700 hover:border-gray-900 hover:text-gray-950 transition-colors cursor-pointer"
                        title="Close"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <form @submit.prevent="submitPasswordChange" class="p-5 space-y-4 text-xs">
                    <div
                        v-if="successMessage"
                        class="flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-emerald-800 font-medium"
                    >
                        <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{{ successMessage }}</span>
                    </div>

                    <div
                        v-if="generalError"
                        class="flex items-start gap-2 rounded-lg border border-red-300 bg-red-50 p-3 text-red-700 font-medium"
                    >
                        <AlertCircle class="h-4 w-4 shrink-0 text-red-600 mt-0.5" />
                        <span>{{ generalError }}</span>
                    </div>

                    <div v-if="user" class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-gray-700">
                        Account: <span class="font-bold text-gray-900">{{ user.name || user.email }}</span>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-800 mb-1">
                            Current Password <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter current password"
                            :class="errors.current_password ? 'border-red-400 bg-red-50/40' : 'border-gray-900'"
                            class="w-full rounded-lg border bg-white px-3 py-2 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                        />
                        <p v-if="errors.current_password" class="mt-1 text-xs text-red-600">
                            {{ errors.current_password[0] }}
                        </p>
                    </div>

                    <div>
                        <label class="block font-semibold text-gray-800 mb-1">
                            New Password <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.new_password"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Enter new password"
                            :class="errors.new_password || errors.password ? 'border-red-400 bg-red-50/40' : 'border-gray-900'"
                            class="w-full rounded-lg border bg-white px-3 py-2 text-sm text-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                        />
                        <p v-if="errors.new_password" class="mt-1 text-xs text-red-600">
                            {{ errors.new_password[0] }}
                        </p>
                        <p v-else-if="errors.password" class="mt-1 text-xs text-red-600">
                            {{ errors.password[0] }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                        <button
                            type="button"
                            @click="closeModal"
                            :disabled="isSubmitting"
                            class="rounded-lg border border-gray-900 bg-white px-3.5 py-2 text-xs font-semibold text-gray-900 hover:bg-gray-100 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-900 bg-white px-4 py-2 text-xs font-bold text-gray-900 hover:bg-gray-900 hover:text-white transition-colors cursor-pointer disabled:opacity-50"
                        >
                            <Loader2 v-if="isSubmitting" class="h-3.5 w-3.5 animate-spin" />
                            <span>{{ isSubmitting ? 'Updating...' : 'Update Password' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
