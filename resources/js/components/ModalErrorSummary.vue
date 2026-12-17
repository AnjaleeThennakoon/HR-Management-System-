<script setup>
import { computed } from 'vue'
import { AlertCircle } from 'lucide-vue-next'

const props = defineProps({
    errors: {
        type: Object,
        default: () => ({}),
    },
    message: {
        type: String,
        default: '',
    },
})

const errorMessages = computed(() => {
    const list = Object.values(props.errors || {}).flat().filter(Boolean)

    if (props.message && !list.includes(props.message)) {
        return [props.message, ...list]
    }

    return [...new Set(list)]
})
</script>

<template>
    <div
        v-if="errorMessages.length > 0"
        class="flex items-start gap-2.5 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700"
        role="alert"
    >
        <AlertCircle class="w-4 h-4 text-red-600 shrink-0 mt-0.5"></AlertCircle>
        <div class="space-y-1">
            <p v-for="(err, idx) in errorMessages" :key="idx">{{ err }}</p>
        </div>
    </div>
</template>
