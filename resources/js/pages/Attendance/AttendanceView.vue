<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseTable from '@/Layouts/TableLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import ModalErrorSummary from '@/components/ModalErrorSummary.vue'
import CsvImportReport from './CsvImportReport.vue'
import { parseApiError } from '@/utils/apiErrors'
import { useAuth } from '@/composables/useAuth'
import { Plus, Upload, Pencil, Trash2, FileSpreadsheet, X } from 'lucide-vue-next'

const { user, isAdmin } = useAuth()

const columns = [
    { key: 'emp_id', label: 'Emp ID' },
    { key: 'employee_name', label: 'Employee Name' },
    { key: 'date', label: 'Date' },
    { key: 'in_time', label: 'In Time' },
    { key: 'out_time', label: 'Out Time' },
]

const attendances = ref([])
const employees = ref([])
const searchQuery = ref('')
const isLoading = ref(false)

const isModalOpen = ref(false)
const isSaving = ref(false)
const editingId = ref(null)
const errors = ref({})
const generalModalError = ref('')

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)
const attendanceToDelete = ref(null)

const defaultForm = () => ({
    employee_id: '',
    date: new Date().toISOString().slice(0, 10),
    in_time: '08:30',
    out_time: '17:30',
})

const form = ref(defaultForm())

const isCsvModalOpen = ref(false)
const csvFile = ref(null)
const isDragging = ref(false)
const isUploading = ref(false)
const csvFieldErrors = ref({})
const csvGeneralError = ref('')
const activeImportReport = ref(null)
const importUploadErrors = ref([])
let pollTimeout = null

const visibleAttendances = computed(() => {
    if (isAdmin.value) return attendances.value

    const currentEmpId = user.value?.employee_id || user.value?.employee?.id
    const currentEmpCode = user.value?.employee?.employee_id

    if (!currentEmpId && !currentEmpCode) return []

    return attendances.value.filter((att) => {
        const attEmpId = att.employee_id || att.employee?.id
        const attEmpCode = att.employee?.employee_id || att.emp_id
        return (
            (currentEmpId && attEmpId && Number(attEmpId) === Number(currentEmpId)) ||
            (currentEmpCode && attEmpCode && String(attEmpCode) === String(currentEmpCode))
        )
    })
})

const fetchAttendance = async (search = '') => {
    isLoading.value = true
    try {
        const response = await axios.get('/api/attendance', {
            params: { search },
        })
        attendances.value = response.data.attendances?.data || response.data.attendances || response.data.data || []
        if (response.data.employees) {
            employees.value = response.data.employees
        }
    } catch (error) {
        console.error('Error fetching attendance:', error)
    } finally {
        isLoading.value = false
    }
}

const fetchEmployeesDropdown = async () => {
    if (employees.value.length > 0) return
    try {
        const response = await axios.get('/api/employees')
        employees.value = response.data.employees?.data || response.data.employees || []
    } catch (error) {
        console.error('Error fetching employees:', error)
    }
}

const openAddModal = async () => {
    if (!isAdmin.value) return
    editingId.value = null
    errors.value = {}
    generalModalError.value = ''
    form.value = defaultForm()
    isModalOpen.value = true
    await fetchEmployeesDropdown()
}

const openEditModal = async (item) => {
    if (!isAdmin.value) return
    editingId.value = item.id
    errors.value = {}
    generalModalError.value = ''
    const rawIn = item.in_time || item.check_in || ''
    const rawOut = item.out_time || item.check_out || ''
    form.value = {
        employee_id: item.employee_id || item.employee?.id || '',
        date: item.date ? item.date.slice(0, 10) : '',
        in_time: rawIn ? rawIn.slice(0, 5) : '',
        out_time: rawOut ? rawOut.slice(0, 5) : '',
    }
    isModalOpen.value = true
    await fetchEmployeesDropdown()
}

const saveAttendance = async () => {
    if (!isAdmin.value) return
    isSaving.value = true
    errors.value = {}
    generalModalError.value = ''
    try {
        const payload = {
            employee_id: form.value.employee_id,
            date: form.value.date,
            in_time: form.value.in_time,
            out_time: form.value.out_time || null,
        }
        if (editingId.value) {
            await axios.put(`/api/attendance/${editingId.value}`, payload)
        } else {
            await axios.post('/api/attendance', payload)
        }
        isModalOpen.value = false
        fetchAttendance(searchQuery.value)
    } catch (error) {
        const parsed = parseApiError(error, 'Unable to save attendance. Please check your inputs.')
        errors.value = parsed.errors
        generalModalError.value = parsed.message
    } finally {
        isSaving.value = false
    }
}

const openDeleteModal = (item) => {
    if (!isAdmin.value) return
    attendanceToDelete.value = item
    isDeleteModalOpen.value = true
}

const closeDeleteModal = () => {
    if (isDeleting.value) return
    isDeleteModalOpen.value = false
    attendanceToDelete.value = null
}

const confirmDeleteAttendance = async () => {
    if (!isAdmin.value || !attendanceToDelete.value) return
    isDeleting.value = true
    try {
        await axios.delete(`/api/attendance/${attendanceToDelete.value.id}`)
        isDeleteModalOpen.value = false
        attendanceToDelete.value = null
        fetchAttendance(searchQuery.value)
    } catch (error) {
        console.error('Error deleting attendance:', error)
    } finally {
        isDeleting.value = false
    }
}

const openCsvModal = () => {
    if (!isAdmin.value) return
    csvFile.value = null
    csvFieldErrors.value = {}
    csvGeneralError.value = ''
    isCsvModalOpen.value = true
}

const validateSelectedFile = (file) => {
    if (!file) return false
    if (!file.name.toLowerCase().endsWith('.csv')) {
        csvFieldErrors.value = { csv_file: ['Invalid file format. Please upload a .csv file.'] }
        csvGeneralError.value = ''
        return false
    }
    if (file.size === 0) {
        csvFieldErrors.value = { csv_file: ['The selected CSV file is empty. Please add attendance records and try again.'] }
        csvGeneralError.value = ''
        return false
    }
    csvFile.value = file
    csvFieldErrors.value = {}
    csvGeneralError.value = ''
    return true
}

const handleFileSelect = (event) => {
    const file = event.target.files?.[0]
    validateSelectedFile(file)
    event.target.value = ''
}

const handleDrop = (event) => {
    isDragging.value = false
    const file = event.dataTransfer.files?.[0]
    validateSelectedFile(file)
}

const downloadSampleCsv = () => {
    const csvContent = 'employee_id,date,in_time,out_time\nEMP01,2026-12-03,08:30,17:30\n'
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', 'attendance_sample.csv')
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
}

const normalizeImportPayload = (data) => {
    const importObj = data?.import || data?.attendanceImport || data?.data || data || {}
    const importId = importObj.id || data?.attendance_import_id || data?.import_id

    return {
        ...importObj,
        id: importId,
        status: importObj.status || (importId ? 'queued' : ''),
        rows: importObj.rows || data?.rows || data?.import_rows || [],
        summary: importObj.summary || data?.summary || data?.import_summary || data?.message || '',
        error_message: importObj.error_message || data?.error_message || '',
    }
}

const uploadCsv = async () => {
    if (!isAdmin.value) return
    if (!csvFile.value) {
        csvFieldErrors.value = { csv_file: ['The csv file field is required.'] }
        csvGeneralError.value = ''
        return
    }

    isUploading.value = true
    csvFieldErrors.value = {}
    csvGeneralError.value = ''
    importUploadErrors.value = []

    const formData = new FormData()
    formData.append('csv_file', csvFile.value)

    try {
        const response = await axios.post('/api/attendance/upload', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        })

        isCsvModalOpen.value = false
        csvFile.value = null

        const normalized = normalizeImportPayload(response.data)
        activeImportReport.value = normalized

        if (normalized.id && ['queued', 'processing'].includes(normalized.status)) {
            pollImportStatus(normalized.id)
        } else {
            fetchAttendance(searchQuery.value)
        }
    } catch (error) {
        const resData = error.response?.data || {}
        const parsed = parseApiError(error, 'Failed to upload CSV file. Please check the file format and data.')

        if (resData.rows || resData.import || resData.attendanceImport) {
            isCsvModalOpen.value = false
            csvFile.value = null
            activeImportReport.value = normalizeImportPayload(resData)
            importUploadErrors.value = Object.values(parsed.errors).flat()
            fetchAttendance(searchQuery.value)
            return
        }

        csvFieldErrors.value = parsed.errors
        csvGeneralError.value = parsed.message
    } finally {
        isUploading.value = false
    }
}

const pollImportStatus = async (importId) => {
    clearTimeout(pollTimeout)
    try {
        const response = await axios.get(`/api/attendance/imports/${importId}/status`)
        const normalized = normalizeImportPayload(response.data)
        activeImportReport.value = normalized

        if (normalized.status === 'completed' || normalized.status === 'failed') {
            fetchAttendance(searchQuery.value)
            return
        }

        pollTimeout = setTimeout(() => pollImportStatus(importId), 2000)
    } catch (error) {
        console.error('Error checking import status:', error)
        pollTimeout = setTimeout(() => pollImportStatus(importId), 5000)
    }
}

const dismissReport = () => {
    clearTimeout(pollTimeout)
    activeImportReport.value = null
    importUploadErrors.value = []
}

let searchTimeout = null
watch(searchQuery, (newValue) => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchAttendance(newValue)
    }, 400)
})

onMounted(() => fetchAttendance())
onUnmounted(() => {
    clearTimeout(searchTimeout)
    clearTimeout(pollTimeout)
})
</script>

<template>
    <PageContainer
        :title="isAdmin ? 'Attendance' : 'My Attendance'"
        :subtitle="isAdmin ? 'Track daily employee check-ins, check-outs, and bulk logs.' : 'View your daily check-in and check-out records.'"
    >
        <template #actions>
            <div v-if="isAdmin" class="inline-flex items-center gap-2.5">
                <button
                    @click="openCsvModal"
                    class="inline-flex items-center gap-2 bg-surface text-primary border border-blue-200 px-3.5 py-2 rounded-lg text-sm font-medium cursor-pointer hover:bg-ice transition-colors"
                >
                    <Upload class="w-4 h-4 text-secondary" />
                    <span>Import CSV</span>
                </button>

                <button
                    @click="openAddModal"
                    class="inline-flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer hover:opacity-90 transition-opacity"
                >
                    <Plus class="w-4 h-4" />
                    <span>Add Attendance</span>
                </button>
            </div>
        </template>

        <CsvImportReport
            v-if="isAdmin"
            :import-data="activeImportReport"
            :upload-errors="importUploadErrors"
            @dismiss="dismissReport"
        />

        <BaseTable
            v-model:search="searchQuery"
            search-placeholder="Search by employee name or ID..."
            :columns="columns"
            :items="visibleAttendances"
            :loading="isLoading"
            :show-actions="isAdmin"
            empty-message="No attendance records found."
        >
            <template #cell(emp_id)="{ item }">
                <span class="font-medium text-gray-700 whitespace-nowrap">
                    {{ item.employee?.employee_id || item.emp_id || '-' }}
                </span>
            </template>

            <template #cell(employee_name)="{ item }">
                <span class="font-medium text-gray-900 whitespace-nowrap">
                    {{ item.employee ? `${item.employee.first_name} ${item.employee.last_name}` : (item.employee_name || '-') }}
                </span>
            </template>

            <template #cell(date)="{ value }">
                <span class="whitespace-nowrap">{{ value ? value.slice(0, 10) : '-' }}</span>
            </template>

            <template #cell(in_time)="{ item }">
                <span class="whitespace-nowrap">
                    {{ (item.in_time || item.check_in) ? (item.in_time || item.check_in).slice(0, 5) : '-' }}
                </span>
            </template>

            <template #cell(out_time)="{ item }">
                <span
                    v-if="item.out_time || item.check_out"
                    class="whitespace-nowrap"
                >
                    {{ (item.out_time || item.check_out).slice(0, 5) }}
                </span>
                <span
                    v-else
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-ice text-primary/70 whitespace-nowrap"
                >
                    Not marked
                </span>
            </template>

            <template v-if="isAdmin" #actions="{ item }">
                <div class="inline-flex items-center gap-2">
                    <button
                        @click="openEditModal(item)"
                        class="p-1.5 text-secondary hover:text-primary cursor-pointer"
                        title="Edit"
                    >
                        <Pencil class="w-4 h-4" />
                    </button>
                    <button
                        @click="openDeleteModal(item)"
                        class="p-1.5 text-secondary hover:text-red-600 cursor-pointer"
                        title="Delete"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </BaseTable>

        <BaseModal
            v-if="isAdmin"
            :show="isModalOpen"
            :title="editingId ? 'Edit Attendance' : 'Add Attendance'"
            :subtitle="editingId ? 'Update employee attendance record.' : 'Record daily attendance for an employee.'"
            :submit-text="editingId ? 'Update Attendance' : 'Save Attendance'"
            :loading="isSaving"
            max-width="max-w-md"
            @close="isModalOpen = false"
            @submit="saveAttendance"
        >
            <ModalErrorSummary :errors="errors" :message="generalModalError" />

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">Employee *</label>
                <select
                    v-model="form.employee_id"
                    required
                    :class="errors.employee_id ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-ice-soft/60 text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="" disabled>Select Employee</option>
                    <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                        {{ emp.employee_id }} — {{ emp.first_name }} {{ emp.last_name }}
                    </option>
                </select>
                <p v-if="errors.employee_id" class="mt-1 text-xs text-red-600">{{ errors.employee_id[0] }}</p>
            </div>

            <div>
                <label class="block text-xs font-medium text-primary/85 mb-1">Date *</label>
                <input
                    v-model="form.date"
                    type="date"
                    required
                    :class="errors.date ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                    class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                />
                <p v-if="errors.date" class="mt-1 text-xs text-red-600">{{ errors.date[0] }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">In Time *</label>
                    <input
                        v-model="form.in_time"
                        type="time"
                        required
                        :class="errors.in_time ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.in_time" class="mt-1 text-xs text-red-600">{{ errors.in_time[0] }}</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-primary/85 mb-1">Out Time</label>
                    <input
                        v-model="form.out_time"
                        type="time"
                        :class="errors.out_time ? 'border-red-400 bg-red-50/30' : 'border-blue-200'"
                        class="w-full border rounded-lg bg-ice-soft/60 px-3 py-2 text-sm text-primary focus:outline-none focus:border-secondary"
                    />
                    <p v-if="errors.out_time" class="mt-1 text-xs text-red-600">{{ errors.out_time[0] }}</p>
                </div>
            </div>
        </BaseModal>

        <BaseModal
            v-if="isAdmin"
            :show="isCsvModalOpen"
            title="Import Attendance CSV"
            subtitle="Format: employee_id,date,in_time,out_time"
            submit-text="Upload CSV"
            :loading="isUploading"
            max-width="max-w-lg"
            @close="isCsvModalOpen = false"
            @submit="uploadCsv"
        >
            <ModalErrorSummary :errors="csvFieldErrors" :message="csvGeneralError" />

            <div class="flex items-center justify-between rounded-lg bg-ice/50 border border-blue-200/80 px-3.5 py-2.5">
                <span class="text-xs text-primary/75">Need the exact column format?</span>
                <button
                    type="button"
                    @click="downloadSampleCsv"
                    class="text-xs font-semibold text-secondary hover:underline cursor-pointer"
                >
                    Download Sample CSV
                </button>
            </div>

            <div>
                <div
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop"
                    :class="[
                        isDragging ? 'border-secondary bg-ice/70' : 'border-blue-300/80 bg-ice-soft/60 hover:bg-ice/50',
                        csvFieldErrors.csv_file ? 'border-red-400 bg-red-50/30' : '',
                    ]"
                    class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed p-6 text-center transition-colors"
                >
                    <input
                        type="file"
                        accept=".csv"
                        @change="handleFileSelect"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                    />

                    <div v-if="!csvFile" class="flex flex-col items-center">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-ice border border-blue-200 shadow-2xs mb-2.5">
                            <FileSpreadsheet class="w-5 h-5 text-secondary" />
                        </div>
                        <p class="text-sm font-medium text-primary">Choose CSV file or drag & drop</p>
                        <p class="mt-1 text-xs text-primary/55">Format: employee_id,date,in_time,out_time</p>
                    </div>

                    <div v-else class="relative z-10 flex items-center justify-between w-full bg-surface border border-blue-200 rounded-lg px-3.5 py-2.5">
                        <div class="flex items-center gap-2.5 text-left overflow-hidden">
                            <FileSpreadsheet class="w-5 h-5 text-secondary shrink-0" />
                            <div class="truncate">
                                <p class="text-xs font-semibold text-primary truncate">{{ csvFile.name }}</p>
                                <p class="text-[11px] text-primary/55">{{ (csvFile.size / 1024).toFixed(1) }} KB</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click.stop="csvFile = null"
                            class="p-1 text-primary/50 hover:text-red-600 cursor-pointer"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <p v-if="csvFieldErrors.csv_file" class="mt-1 text-xs text-red-600">
                    {{ csvFieldErrors.csv_file[0] }}
                </p>
            </div>
        </BaseModal>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeleting"
            title="Delete Attendance Record"
            subtitle="This action cannot be undone."
            :message="attendanceToDelete
                ? `Are you sure you want to delete the attendance record for ${attendanceToDelete.employee ? `${attendanceToDelete.employee.first_name} ${attendanceToDelete.employee.last_name}` : (attendanceToDelete.employee_name || `#${attendanceToDelete.id}`)}${attendanceToDelete.date ? ` on ${attendanceToDelete.date.slice(0, 10)}` : ''}?`
                : 'Are you sure you want to delete this attendance record?'"
            @close="closeDeleteModal"
            @confirm="confirmDeleteAttendance"
        />
    </PageContainer>
</template>
