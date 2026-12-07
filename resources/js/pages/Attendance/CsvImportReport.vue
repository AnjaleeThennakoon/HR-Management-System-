<script setup>
import { ref, computed } from 'vue'
import { AlertCircle, CheckCircle2, ChevronDown, ChevronUp, Loader2, X } from 'lucide-vue-next'

const props = defineProps({
    importData: {
        type: Object,
        default: null,
    },
    uploadErrors: {
        type: Array,
        default: () => [],
    },
})

const emit = defineEmits(['dismiss'])

const showDetails = ref(true)

const rows = computed(() => props.importData?.rows || [])

const failedRowsCount = computed(() => {
    return rows.value.filter((r) => r.status === 'fail' || r.status === 'failed').length
})

const successRowsCount = computed(() => {
    return rows.value.filter((r) => r.status === 'success').length
})

const hasFailures = computed(() => {
    return (
        props.importData?.status === 'failed' ||
        props.uploadErrors.length > 0 ||
        failedRowsCount.value > 0
    )
})

const isProcessing = computed(() => {
    return ['queued', 'processing'].includes(props.importData?.status)
})

const isCompletedSuccess = computed(() => {
    return props.importData?.status === 'completed' && !hasFailures.value
})
</script>

<template>
    <div v-if="importData || uploadErrors.length > 0" class="mb-5 space-y-3">
        <div
            v-if="isProcessing"
            class="flex items-center justify-between rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-800 border border-blue-200"
            role="status"
            aria-live="polite"
        >
            <div class="flex items-center gap-2.5">
                <Loader2 class="w-4 h-4 animate-spin text-blue-600 shrink-0" />
                <span>
                    {{ importData.status === 'queued'
                    ? 'CSV import is queued and waiting to start...'
                    : 'CSV import is in progress. This table will update automatically when it finishes.' }}
                </span>
            </div>
        </div>

        <div
            v-else-if="isCompletedSuccess"
            class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 border border-emerald-200"
            role="status"
        >
            <div class="flex items-center gap-2.5">
                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ importData.summary || 'Attendance CSV imported successfully!' }}</span>
            </div>
            <button @click="emit('dismiss')" class="text-emerald-600 hover:text-emerald-800 cursor-pointer">
                <X class="w-4 h-4" />
            </button>
        </div>

        <div
            v-else-if="hasFailures"
            class="rounded-xl border border-red-200 bg-red-50/60 overflow-hidden"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4">
                <div class="flex items-start gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-100 shrink-0 mt-0.5">
                        <AlertCircle class="w-5 h-5 text-red-600" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-red-900">CSV Import Report</h3>
                            <span
                                v-if="rows.length > 0"
                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-surface border border-red-200 text-primary/80"
                            >
                                <span class="text-emerald-700 font-semibold">{{ successRowsCount }} Imported</span>
                                <span>•</span>
                                <span class="text-red-700 font-semibold">{{ failedRowsCount }} Failed</span>
                            </span>
                        </div>
                        <p class="text-xs text-red-700 mt-1">
                            {{ importData?.error_message || importData?.summary || 'Import completed with errors. Please review the row details below.' }}
                        </p>
                        <ul v-if="uploadErrors.length > 0" class="mt-1.5 space-y-0.5 text-xs text-red-700 list-disc list-inside">
                            <li v-for="(err, i) in uploadErrors" :key="i">{{ err }}</li>
                        </ul>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-center">
                    <button
                        v-if="rows.length > 0"
                        type="button"
                        @click="showDetails = !showDetails"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-surface text-red-700 text-xs font-medium rounded-lg border border-red-200 hover:bg-red-50 transition cursor-pointer whitespace-nowrap"
                    >
                        <ChevronUp v-if="showDetails" class="w-3.5 h-3.5" />
                        <ChevronDown v-else class="w-3.5 h-3.5" />
                        <span>{{ showDetails ? 'Hide details' : 'See details' }}</span>
                    </button>

                    <button
                        type="button"
                        @click="emit('dismiss')"
                        class="p-1.5 text-red-500 hover:text-red-700 rounded-lg hover:bg-red-100/60 cursor-pointer"
                        title="Dismiss report"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <div v-if="rows.length > 0 && showDetails" class="border-t border-red-200 bg-surface">
                <div class="max-h-72 overflow-y-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-ice/75 text-primary/75 border-b border-blue-200 sticky top-0">
                        <tr>
                            <th class="py-2.5 px-4 font-semibold w-16">Row</th>
                            <th class="py-2.5 px-4 font-semibold w-36">Employee ID / Name</th>
                            <th class="py-2.5 px-4 font-semibold w-28">Status</th>
                            <th class="py-2.5 px-4 font-semibold">Error / Details</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="(row, index) in rows"
                            :key="index"
                            :class="row.status === 'success' ? 'bg-emerald-50/30' : 'bg-red-50/40'"
                        >
                            <td class="py-2.5 px-4 text-gray-600 font-medium">
                                #{{ row.row_number ?? row.row ?? (index + 2) }}
                            </td>
                            <td class="py-2.5 px-4 font-medium text-gray-800">
                                <div>{{ row.employee_id || 'Missing ID' }}</div>
                                <div v-if="row.employee_name" class="text-[11px] text-gray-500 font-normal">
                                    {{ row.employee_name }}
                                </div>
                            </td>
                            <td class="py-2.5 px-4">
                                    <span
                                        v-if="row.status === 'success'"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold"
                                    >
                                        ✓ Success
                                    </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold"
                                >
                                        ✗ Failed
                                    </span>
                            </td>
                            <td class="py-2.5 px-4 text-gray-700">
                                <template v-if="row.status !== 'success'">
                                    <p
                                        v-for="(err, eIdx) in (Array.isArray(row.errors) ? row.errors : [row.error || row.message || 'Invalid row data'])"
                                        :key="eIdx"
                                        class="text-red-700"
                                    >
                                        • {{ err }}
                                    </p>
                                </template>
                                <span v-else class="text-emerald-700">Imported successfully</span>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
