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
        <Search class="w-4 h-4 text-secondary/70 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />

        <input
            v-model="model"
            type="text"
            :placeholder="placeholder"
            class="w-full pl-9 pr-8 py-2 bg-ice-soft/70 border border-blue-200 rounded-lg text-sm text-primary placeholder-primary/45 focus:outline-none focus:border-secondary focus:bg-surface transition-colors"
        />

        <button
            v-if="model"
            @click="clearSearch"
            type="button"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-primary/50 hover:text-primary cursor-pointer"
            title="Clear search"
        >
            <X class="w-4 h-4" />
        </button>
    </div>
</template>
