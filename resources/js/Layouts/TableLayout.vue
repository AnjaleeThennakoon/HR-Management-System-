<script setup>
import { computed, useSlots } from 'vue'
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

const isCompactTable = computed(() => {
    const totalCols = props.columns.length + (slots.actions ? 1 : 0)
    return totalCols <= 4
})
</script>

<template>
    <div>
        <div class="bg-white p-2 rounded-lg border border-slate-200 mb-3 inline-block">
            <SearchLayout
                v-if="searchable"
                v-model="search"
                :placeholder="searchPlaceholder"
            />
        </div>

        <div
            :class="isCompactTable ? 'w-fit min-w-[28rem] max-w-full' : 'w-full'"
            class="overflow-x-auto border border-slate-200 rounded-lg bg-white"
        >
            <table
                :class="isCompactTable ? 'w-auto min-w-full' : 'w-full'"
                class="text-left border-collapse text-sm bg-white"
            >
                <thead class="bg-white border-b border-slate-200 text-xs uppercase text-secondary">
                <tr>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            col.align === 'right' ? 'text-right' : 'text-left',
                            col.width || ''
                        ]"
                        class="py-1.5 px-3 font-semibold whitespace-nowrap bg-white"
                    >
                        {{ col.label }}
                    </th>
                    <th v-if="$slots.actions" class="py-1.5 px-3 font-semibold text-right whitespace-nowrap bg-white">
                        Actions
                    </th>
                </tr>
                </thead>

                <tbody class="divide-y divide-slate-200 bg-white">
                <tr v-if="loading">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-4 px-3 text-center text-slate-500 bg-white">
                        Loading data...
                    </td>
                </tr>

                <tr v-else-if="items.length === 0">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-4 px-3 text-center text-slate-500 bg-white">
                        {{ emptyMessage }}
                    </td>
                </tr>

                <tr
                    v-else
                    v-for="(item, index) in items"
                    :key="item.id || index"
                    class="bg-white hover:bg-slate-50 transition-colors"
                >
                    <td
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            col.align === 'right' ? 'text-right' : 'text-left',
                            col.width || ''
                        ]"
                        class="py-1.5 px-3 text-slate-700 whitespace-nowrap bg-white"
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

                    <td v-if="$slots.actions" class="py-1.5 px-3 text-right whitespace-nowrap bg-white">
                        <slot name="actions" :item="item" />
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
