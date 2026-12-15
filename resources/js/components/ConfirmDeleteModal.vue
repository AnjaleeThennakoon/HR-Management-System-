<script setup>
import Message from 'primevue/message'
import { AlertTriangle } from 'lucide-vue-next'
import FormModalLayout from '@/Layouts/FormModalLayout.vue'

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Confirm Delete',
    },
    subtitle: {
        type: String,
        default: 'This action cannot be undone.',
    },
    message: {
        type: String,
        default: 'Are you sure you want to delete this item?',
    },
    confirmText: {
        type: String,
        default: 'Delete',
    },
    cancelText: {
        type: String,
        default: 'Cancel',
    },
    severity: {
        type: String,
        default: 'warn',
    },
})

const emit = defineEmits(['close', 'confirm'])
</script>

<template>
    <FormModalLayout
        :show="show"
        :title="title"
        :subtitle="subtitle"
        :loading="loading"
        max-width="max-w-md"
        @close="emit('close')"
        @submit="emit('confirm')"
    >
        <div class="py-1">
            <Message
                :severity="severity"
                :closable="false"
                class="!rounded-xl !px-4 !py-3.5"
            >
                <template #icon>
                    <AlertTriangle class="w-5 h-5 shrink-0 mt-0.5" />
                </template>
                <div class="text-sm font-medium leading-relaxed">
                    {{ message }}
                </div>
            </Message>
        </div>

        <template #footer>
            <button
                type="button"
                @click="emit('close')"
                :disabled="loading"
                class="px-4 py-2 rounded-lg border border-blue-200 bg-surface text-sm font-medium text-primary hover:bg-ice disabled:opacity-50 transition-colors cursor-pointer"
            >
                {{ cancelText }}
            </button>
            <button
                type="submit"
                :disabled="loading"
                class="px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700 disabled:opacity-50 transition-colors cursor-pointer"
            >
                {{ loading ? 'Deleting...' : confirmText }}
            </button>
        </template>
    </FormModalLayout>
</template>
