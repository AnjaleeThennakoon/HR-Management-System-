<!-- resources/js/components/BaseTable.vue -->
<script setup>
defineProps({
    columns: {
        type: Array,
        required: true,
        // Example: [{ key: 'name', label: 'Employee Name' }, { key: 'status', label: 'Status' }]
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
})
</script>

<template>
    <div class="overflow-x-auto border border-gray-200 rounded-lg bg-white">
        <table class="w-full text-left border-collapse text-sm">
            <!-- Table Header (Columns වලට අනුව auto හැදෙනවා) -->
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
                <!-- Actions column එකක් ඕන නම් විතරක් පෙන්වනවා -->
                <th v-if="$slots.actions" class="py-3 px-4 font-semibold text-right">
                    Actions
                </th>
            </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">
            <!-- Loading State (Laravel API එකෙන් data එනකම්) -->
            <tr v-if="loading">
                <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-secondary">
                    Loading data...
                </td>
            </tr>

            <!-- Empty State (Data නැති වෙලාවට) -->
            <tr v-else-if="items.length === 0">
                <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-secondary">
                    {{ emptyMessage }}
                </td>
            </tr>

            <!-- Data Rows -->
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
                    <!-- Specific column එකකට custom design (Badge, Avatar) දාන්න slot එකක් -->
                    <slot :name="`cell(${col.key})`" :item="item" :value="item[col.key]">
                        {{ item[col.key] ?? '-' }}
                    </slot>
                </td>

                <!-- Edit / Delete buttons දාන්න slot එක -->
                <td v-if="$slots.actions" class="py-3 px-4 text-right">
                    <slot name="actions" :item="item" />
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</template>
