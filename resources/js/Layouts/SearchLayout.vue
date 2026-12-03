<!-- resources/js/Layouts/SearchLayout.vue -->
<script setup>
import { Search, X } from 'lucide-vue-next'

const model = defineModel({ type: String, default: '' })

defineProps({
    placeholder: {
        type: String,
        default: 'Search...',
    },
})

const clearSearch = () => {
    model.value = ''
}
</script>

<template>
    <div class="mb-4 max-w-sm relative">
        <Search class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />

        <input
            v-model="model"
            type="text"
            :placeholder="placeholder"
            class="w-full pl-9 pr-8 py-2 bg-white border border-gray-200 rounded-lg text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-primary transition-colors"
        />

        <button
            v-if="model"
            @click="clearSearch"
            type="button"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 cursor-pointer"
            title="Clear search"
        >
            <X class="w-4 h-4" />
        </button>
    </div>
</template>
