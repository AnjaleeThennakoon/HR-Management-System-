<script setup>
import { X } from 'lucide-vue-next'

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    submitText: {
        type: String,
        default: 'Save',
    },
    cancelText: {
        type: String,
        default: 'Cancel',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: 'max-w-lg',
    },
})

const emit = defineEmits(['close', 'submit'])
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-[1px] p-4"
                @click.self="emit('close')"
            >
                <div
                    :class="maxWidth"
                    class="w-full bg-white rounded-xl border border-gray-200 shadow-xl overflow-hidden"
                >
                    <div class="flex items-start justify-between px-6 py-4 border-b border-gray-100">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">
                                {{ title }}
                            </h3>
                            <p v-if="subtitle" class="mt-0.5 text-xs text-gray-500">
                                {{ subtitle }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="emit('close')"
                            class="p-1 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <form @submit.prevent="emit('submit')">
                        <div class="px-6 py-4 max-h-[75vh] overflow-y-auto space-y-4">
                            <slot />
                        </div>

                        <div class="flex items-center justify-end gap-2.5 px-6 py-3.5 bg-gray-50 border-t border-gray-100">
                            <slot name="footer">
                                <button
                                    type="button"
                                    @click="emit('close')"
                                    :disabled="loading"
                                    class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 cursor-pointer"
                                >
                                    {{ cancelText }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:opacity-90 disabled:opacity-50 transition-opacity cursor-pointer"
                                >
                                    {{ loading ? 'Saving...' : submitText }}
                                </button>
                            </slot>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
