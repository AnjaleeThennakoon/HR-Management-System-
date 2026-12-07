<script setup>
import { useSlots } from 'vue'
import SearchLayout from '@/Layouts/SearchLayout.vue'

const search = defineModel('search', { type: String, default: '' })
const slots = useSlots()

const props = defineProps({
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
    <div class="w-full">
        <div
            v-if="searchable"
            class="bg-surface p-2 rounded-lg border border-blue-200/80 mb-3 inline-block"
        >
            <SearchLayout
                v-model="search"
                :placeholder="searchPlaceholder"
            />
        </div>

        <div class="w-full overflow-x-auto border border-blue-200/90 rounded-lg bg-surface shadow-2xs">
            <table class="w-full text-left border-collapse text-sm bg-surface">
                <thead class="bg-ice/80 border-b border-blue-200 text-xs uppercase text-primary">
                <tr>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                            col.width || ''
                        ]"
                        class="py-1.5 px-3 font-semibold whitespace-nowrap bg-ice/80"
                    >
                        {{ col.label }}
                    </th>
                    <th
                        v-if="$slots.actions"
                        class="py-1.5 px-3 font-semibold text-right whitespace-nowrap bg-ice/80"
                    >
                        Actions
                    </th>
                </tr>
                </thead>

                <tbody class="divide-y divide-blue-100 bg-surface">
                <tr v-if="loading">
                    <td
                        :colspan="columns.length + ($slots.actions ? 1 : 0)"
                        class="py-4 px-3 text-center text-primary/60 bg-surface"
                    >
                        Loading data...
                    </td>
                </tr>

                <tr v-else-if="items.length === 0">
                    <td
                        :colspan="columns.length + ($slots.actions ? 1 : 0)"
                        class="py-4 px-3 text-center text-primary/60 bg-surface"
                    >
                        {{ emptyMessage }}
                    </td>
                </tr>

                <tr
                    v-else
                    v-for="(item, index) in items"
                    :key="item.id || index"
                    class="bg-surface hover:bg-ice/45 transition-colors"
                >
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left',
                            col.width || ''
                        ]"
                        class="py-1.5 px-3 text-primary/85 whitespace-nowrap"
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

                    <td
                        v-if="$slots.actions"
                        class="py-1.5 px-3 text-right whitespace-nowrap"
                    >
                        <slot name="actions" :item="item" />
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
