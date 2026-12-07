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
                class="fixed inset-0 z-50 flex items-center justify-center bg-primary/40 backdrop-blur-[2px] p-4"
                @click.self="emit('close')"
            >
                <div
                    :class="maxWidth"
                    class="w-full bg-surface rounded-xl border border-blue-200 shadow-xl overflow-hidden"
                >
                    <div class="flex items-start justify-between px-6 py-4 bg-ice/60 border-b border-blue-200/80">
                        <div>
                            <h3 class="text-base font-semibold text-primary">
                                {{ title }}
                            </h3>
                            <p v-if="subtitle" class="mt-0.5 text-xs text-primary/70">
                                {{ subtitle }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="emit('close')"
                            class="p-1 text-primary/60 hover:text-primary rounded-lg hover:bg-ice transition-colors cursor-pointer"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <form @submit.prevent="emit('submit')">
                        <div class="px-6 py-4 max-h-[75vh] overflow-y-auto space-y-4">
                            <slot />
                        </div>

                        <div class="flex items-center justify-end gap-2.5 px-6 py-3.5 bg-ice/60 border-t border-blue-200/80">
                            <slot name="footer">
                                <button
                                    type="button"
                                    @click="emit('close')"
                                    :disabled="loading"
                                    class="px-4 py-2 rounded-lg border border-blue-200 bg-surface text-sm font-medium text-primary hover:bg-ice disabled:opacity-50 cursor-pointer"
                                >
                                    {{ cancelText }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium hover:bg-accent disabled:opacity-50 transition-colors cursor-pointer"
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
