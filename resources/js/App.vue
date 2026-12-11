<script setup>
import DefaultLayout from '@/Layouts/DefaultLayout.vue'

defineProps({
    pageComponent: {
        type: [Object, Function],
        required: true,
    },
    requiresLayout: {
        type: Boolean,
        required: true,
    },
})
</script>

<template>
    <DefaultLayout v-if="requiresLayout">
        <component :is="pageComponent" />
    </DefaultLayout>
    <component v-else :is="pageComponent" />
</template>
