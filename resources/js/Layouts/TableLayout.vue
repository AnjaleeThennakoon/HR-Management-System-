<script setup>
import SearchLayout from '@/Layouts/SearchLayout.vue'

const search = defineModel('search', { type: String, default: '' })

defineProps({
    columns: {
        type: Array,
        required: true,
    },
    items: {
        type: Array,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    emptyMessage: {
        type: String,
        default: 'No records found.',
    },
    searchable: {
        type: Boolean,
        default: true,
    },
    searchPlaceholder: {
        type: String,
        default: 'Search...',
    },
})
</script>

<template>
    <div>
        <SearchLayout
            v-if="searchable"
            v-model="search"
            :placeholder="searchPlaceholder"
        />

        <div class="overflow-x-auto border border-gray-200 rounded-lg bg-white">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase text-secondary">
                <tr>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="col.align === 'right' ? 'text-right' : 'text-left'"
                        class="py-3 px-4 font-semibold"
                    >
                        {{ col.label }}
                    </th>
                    <th v-if="$slots.actions" class="py-3 px-4 font-semibold text-right">
                        Actions
                    </th>
                </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                <tr v-if="loading">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-secondary">
                        Loading data...
                    </td>
                </tr>

                <tr v-else-if="items.length === 0">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-secondary">
                        {{ emptyMessage }}
                    </td>
                </tr>

                <tr
                    v-else
                    v-for="(item, index) in items"
                    :key="item.id || index"
                    class="hover:bg-gray-50 transition-colors"
                >
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        :class="col.align === 'right' ? 'text-right' : 'text-left'"
                        class="py-3 px-4 text-gray-700"
                    >
                        <slot
                            :name="`cell(${col.key})`"
                            :item="item"
                            :value="item[col.key]"
                            :index="index"
                        >
                            {{ item[col.key] ?? '-' }}
                        </slot>
                    </td>

                    <td v-if="$slots.actions" class="py-3 px-4 text-right">
                        <slot name="actions" :item="item" />
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
