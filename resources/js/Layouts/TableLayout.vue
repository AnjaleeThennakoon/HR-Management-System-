<script setup>
import { useSlots } from 'vue'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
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
    rows: {
        type: Number,
        default: 5,
    },
    rowsPerPageOptions: {
        type: Array,
        default: () => [5, 10, 20, 50],
    },
})
</script>

<template>
    <div>
        <div
            v-if="searchable"
            class="bg-surface p-2 rounded-lg border border-blue-200/80 mb-3 inline-block"
        >
            <SearchLayout
                v-model="search"
                :placeholder="searchPlaceholder"
            />
        </div>

        <div class="card overflow-x-auto border border-blue-200/90 rounded-lg bg-surface">
            <DataTable
                :value="items"
                :loading="loading"
                paginator
                :rows="rows"
                :rowsPerPageOptions="rowsPerPageOptions"
                tableStyle="min-width: 50rem"
            >
                <template #empty>
                    <div class="py-4 px-3 text-center text-primary/60">
                        {{ emptyMessage }}
                    </div>
                </template>

                <Column
                    v-for="col in columns"
                    :key="col.key"
                    :field="col.key"
                    :header="col.label"
                    :style="col.width ? { width: col.width } : undefined"
                >
                    <template #body="slotProps">
                        <slot
                            :name="`cell(${col.key})`"
                            :item="slotProps.data"
                            :value="slotProps.data[col.key]"
                            :index="slotProps.index"
                        >
                            {{ slotProps.data[col.key] ?? '-' }}
                        </slot>
                    </template>
                </Column>

                <Column v-if="slots.actions" header="Actions">
                    <template #body="slotProps">
                        <slot name="actions" :item="slotProps.data" />
                    </template>
                </Column>
            </DataTable>
        </div>
    </div>
</template>
