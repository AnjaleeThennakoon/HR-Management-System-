<!-- resources/js/components/PageContainer.vue -->
<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
})
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <h1 class="text-2xl font-bold text-primary">{{ title }}</h1>
                <p v-if="subtitle" class="text-secondary text-sm mt-1">{{ subtitle }}</p>
            </div>

            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </div>


        <div>
            <slot />
        </div>
    </div>
</template>
