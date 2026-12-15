<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageContainer from '@/Layouts/PageContainerLayout.vue'
import BaseModal from '@/Layouts/FormModalLayout.vue'
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue'
import {
    ArrowLeft, CheckCircle2, AlertCircle,
    Pencil, CalendarPlus, Trash2, Check, X, FileSpreadsheet, Loader2,
} from 'lucide-vue-next'

const currentYear = new Date().getFullYear()
const goToAttendance = () => window.location.assign('/attendance')
const years = Array.from({ length: 6 }, (_, i) => currentYear - 5 + i)
const months = [
    { value: 1, label: 'January' },
    { value: 2, label: 'February' },
    { value: 3, label: 'March' },
    { value: 4, label: 'April' },
    { value: 5, label: 'May' },
    { value: 6, label: 'June' },
    { value: 7, label: 'July' },
    { value: 8, label: 'August' },
    { value: 9, label: 'September' },
    { value: 10, label: 'October' },
    { value: 11, label: 'November' },
    { value: 12, label: 'December' },
]

const filters = ref({
    year: currentYear,
    month: new Date().getMonth() + 1,
    employee_id: '',
})

const isAdmin = ref(true)
const employees = ref([])
const reportData = ref(null)
const isLoading = ref(false)
const isFinalizing = ref(false)
const reportError = ref('')

const editingDate = ref(null)
const editForm = ref({ in_time: '', out_time: '' })
const savingRowDate = ref(null)

const isDeleteModalOpen = ref(false)
const isDeletingRow = ref(false)
const rowToDelete = ref(null)

const isMarkLeaveModalOpen = ref(false)
const isSavingLeave = ref(false)
const isCheckingBalance = ref(false)
const leaveBalanceInfo = ref(null)
const markLeaveError = ref('')
const leaveCounts = ref({ casual: 7, Annual: 14, Medical: 7 })
const markLeaveForm = ref({
    employee_id: '',
    employee_name: '',
    date: '',
    date_display: '',
    existing_attendance_id: '',
    leave_type: 'casual',
    status: 'approved',
    reason: 'Marked as leave',
})

const selectedMonthName = computed(() => {
    return months.find((m) => Number(m.value) === Number(filters.value.month))?.label || ''
})

const employee = computed(() => reportData.value?.employee || null)

const isFinalized = computed(() => Boolean(reportData.value?.isFinalized || reportData.value?.finalizedMonth))

const finalizedAtDisplay = computed(() => {
    const raw = reportData.value?.finalizedMonth?.finalized_at || reportData.value?.finalized_at
    if (!raw) return ''
    const d = new Date(raw)
    return isNaN(d.getTime()) ? raw : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
})

const allLeaveBalancesUsed = computed(() => Boolean(reportData.value?.allLeaveBalancesUsed))

const totalLateMinutes = computed(() => Number(reportData.value?.totalLateMinutes ?? 0))
const totalOtMinutes = computed(() => Number(reportData.value?.totalOtMinutes ?? 0))
const nonWorkingDays = computed(() => Number(reportData.value?.nonWorkingDays ?? reportData.value?.nonworkingDays ?? 0))
const nonPayDays = computed(() => Number(reportData.value?.nonPayDays ?? nonWorkingDays.value))
const totalRemainingLeaveDays = computed(() => Number(reportData.value?.totalRemainingLeaveDays ?? 0))

const hasEmptyDays = computed(() => {
    if (reportData.value?.hasEmptyDays !== undefined) return Boolean(reportData.value.hasEmptyDays)
    return nonWorkingDays.value > 0
})

const isSelectedLeaveExhausted = computed(() => {
    if (!leaveBalanceInfo.value) return false
    return Number(leaveBalanceInfo.value.remaining_days ?? leaveBalanceInfo.value.remaining ?? 0) <= 0
})

const deleteModalTitle = computed(() => {
    if (!rowToDelete.value) return 'Confirm Delete'
    return rowToDelete.value.leave?.id ? 'Delete Leave Record' : 'Delete Attendance Record'
})

const deleteModalMessage = computed(() => {
    if (!rowToDelete.value) return 'Are you sure you want to delete this record?'
    if (rowToDelete.value.leave?.id) {
        return `Are you sure you want to delete the leave record for ${rowToDelete.value.fullDateDisplay}?`
    }
    return `Are you sure you want to delete the attendance record for ${rowToDelete.value.fullDateDisplay}?`
})

const dailyRows = computed(() => {
    if (!employee.value) return []

    const year = Number(filters.value.year)
    const month = Number(filters.value.month)
    const totalDays = new Date(year, month, 0).getDate()

    const holidaysList = Array.isArray(reportData.value?.holidays) ? reportData.value.holidays : []
    const leavesList = Array.isArray(reportData.value?.leaves) ? reportData.value.leaves : []
    const attendancesMap = reportData.value?.attendances || {}

    const rows = []

    for (let day = 1; day <= totalDays; day++) {
        const dateObj = new Date(year, month - 1, day)
        const yyyy = dateObj.getFullYear()
        const mm = String(dateObj.getMonth() + 1).padStart(2, '0')
        const dd = String(dateObj.getDate()).padStart(2, '0')
        const dateStr = `${yyyy}-${mm}-${dd}`

        const dayOfWeek = dateObj.getDay()
        const isWeekend = dayOfWeek === 0 || dayOfWeek === 6

        const holiday = holidaysList.find((h) => String(h.date || '').slice(0, 10) === dateStr)
        const leave = leavesList.find((l) => {
            const start = String(l.start_date || '').slice(0, 10)
            const end = String(l.end_date || l.start_date || '').slice(0, 10)
            return dateStr >= start && dateStr <= end
        })

        const att = Array.isArray(attendancesMap)
            ? attendancesMap.find((a) => String(a.date || '').slice(0, 10) === dateStr)
            : attendancesMap[dateStr] || null

        const inTime = att?.in_time ? String(att.in_time).slice(0, 5) : ''
        const outTime = att?.out_time ? String(att.out_time).slice(0, 5) : ''
        const hasAttendance = Boolean(inTime || outTime)

        let rowType = 'normal'
        if (holiday) {
            rowType = 'holiday'
        } else if (leave) {
            rowType = 'leave'
        } else if (isWeekend) {
            rowType = 'weekend'
        } else if (!hasAttendance) {
            rowType = allLeaveBalancesUsed.value ? 'non_pay' : 'empty'
        }

        const dateLabel = dateObj.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' })
        const weekdayLabel = dateObj.toLocaleDateString('en-US', { weekday: 'short' })
        const fullDateDisplay = dateObj.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })

        rows.push({
            date: dateStr,
            dateLabel,
            weekdayLabel,
            fullDateDisplay,
            isWeekend,
            rowType,
            holiday,
            leave,
            attendance: att,
            hasAttendance,
            inTime,
            outTime,
            lateMinutes: Number(att?.late_minutes ?? 0),
            otMinutes: Number(att?.ot_minutes ?? 0),
        })
    }

    return rows
})

const fetchInitialData = async () => {
    try {
        const [profileRes, empRes] = await Promise.allSettled([
            axios.get('/api/profile'),
            axios.get('/api/employees'),
        ])

        if (profileRes.status === 'fulfilled') {
            const user = profileRes.value.data.user || profileRes.value.data
            if (user?.roles) {
                isAdmin.value = user.roles.some((r) => (r.name || r) === 'admin')
            } else if (user?.role) {
                isAdmin.value = user.role === 'admin'
            }
        }

        if (empRes.status === 'fulfilled') {
            const list = empRes.value.data.employees?.data || empRes.value.data.employees || empRes.value.data.data || []
            employees.value = list
        }
    } catch (error) {
        console.error('Error loading initial data:', error)
    }
}

const generateReport = async () => {
    if (!filters.value.employee_id) {
        reportError.value = 'Please select an employee first.'
        return
    }

    isLoading.value = true
    reportError.value = ''
    editingDate.value = null

    try {
        const response = await axios.get('/api/attendance/monthly-report', {
            params: {
                year: filters.value.year,
                month: filters.value.month,
                employee_id: filters.value.employee_id,
            },
        })
        reportData.value = response.data
        if (response.data.employees?.length) {
            employees.value = response.data.employees
        }
        if (response.data.leaveCounts) {
            leaveCounts.value = { ...leaveCounts.value, ...response.data.leaveCounts }
        }
    } catch (error) {
        reportError.value = error.response?.data?.message || 'Unable to generate monthly attendance report.'
    } finally {
        isLoading.value = false
    }
}

const finalizeMonth = async () => {
    if (!employee.value || hasEmptyDays.value || isFinalized.value) return
    if (!confirm("Are you sure you want to finalize this month? You won't be able to edit it later.")) return

    isFinalizing.value = true
    reportError.value = ''
    try {
        await axios.post('/api/attendance/finalize-month', {
            employee_id: employee.value.id,
            month: filters.value.month,
            year: filters.value.year,
            total_late_minutes: totalLateMinutes.value,
            total_ot_minutes: totalOtMinutes.value,
            total_no_pay_days: nonPayDays.value,
        })
        await generateReport()
    } catch (error) {
        reportError.value = error.response?.data?.message || 'Unable to finalize this month.'
    } finally {
        isFinalizing.value = false
    }
}

const startEditRow = (row) => {
    editingDate.value = row.date
    editForm.value = {
        in_time: row.inTime || '',
        out_time: row.outTime || '',
    }
}

const cancelEditRow = () => {
    editingDate.value = null
    editForm.value = { in_time: '', out_time: '' }
}

const saveRow = async (row) => {
    savingRowDate.value = row.date
    try {
        const payload = {
            employee_id: employee.value.id,
            date: row.date,
            in_time: editForm.value.in_time || null,
            out_time: editForm.value.out_time || null,
        }

        if (row.attendance?.id) {
            await axios.put(`/api/attendance/${row.attendance.id}`, payload)
        } else {
            await axios.post('/api/attendance', payload)
        }

        editingDate.value = null
        await generateReport()
    } catch (error) {
        alert(error.response?.data?.message || 'Unable to save attendance entry.')
    } finally {
        savingRowDate.value = null
    }
}

const openDeleteRowModal = (row) => {
    if (!row?.leave?.id && !row?.attendance?.id) return
    rowToDelete.value = row
    isDeleteModalOpen.value = true
}

const closeDeleteRowModal = () => {
    if (isDeletingRow.value) return
    isDeleteModalOpen.value = false
    rowToDelete.value = null
}

const confirmDeleteRowRecord = async () => {
    const row = rowToDelete.value
    if (!row) return

    isDeletingRow.value = true
    try {
        if (row.leave?.id) {
            await axios.delete(`/api/leaves/${row.leave.id}`)
        } else if (row.attendance?.id) {
            await axios.delete(`/api/attendance/${row.attendance.id}`)
        }
        isDeleteModalOpen.value = false
        rowToDelete.value = null
        await generateReport()
    } catch (error) {
        alert(error.response?.data?.message || 'Could not delete record.')
    } finally {
        isDeletingRow.value = false
    }
}

const checkLeaveBalance = async (empId, leaveType) => {
    if (!empId) return
    isCheckingBalance.value = true
    leaveBalanceInfo.value = null
    try {
        const res = await axios.get('/api/leaves/balance', {
            params: { employee_id: empId, leave_type: leaveType },
        })
        if (res.data.balance) {
            leaveBalanceInfo.value = res.data.balance
        } else if (res.data.balances) {
            const b = res.data.balances[leaveType] || res.data.balances[leaveType.toLowerCase()]
            if (b) {
                leaveBalanceInfo.value = {
                    remaining_days: b.remaining ?? 0,
                    max_days: b.max ?? 0,
                }
            }
        }
    } catch {
        leaveBalanceInfo.value = null
    } finally {
        isCheckingBalance.value = false
    }
}

const openMarkLeaveModal = async (row) => {
    markLeaveError.value = ''
    markLeaveForm.value = {
        employee_id: employee.value.id,
        employee_name: `${employee.value.first_name} ${employee.value.last_name}`,
        date: row.date,
        date_display: row.fullDateDisplay,
        existing_attendance_id: row.attendance?.id || '',
        leave_type: 'casual',
        status: 'approved',
        reason: 'Marked as leave',
    }
    isMarkLeaveModalOpen.value = true
    await checkLeaveBalance(employee.value.id, 'casual')
}

const onMarkLeaveTypeChange = () => {
    checkLeaveBalance(markLeaveForm.value.employee_id, markLeaveForm.value.leave_type)
}

const submitMarkLeave = async () => {
    isSavingLeave.value = true
    markLeaveError.value = ''

    try {
        const removeExistingAttendance = async () => {
            if (!markLeaveForm.value.existing_attendance_id) return
            await axios.delete(`/api/attendance/${markLeaveForm.value.existing_attendance_id}`).catch((err) => {
                if (err.response?.status !== 404) throw err
            })
        }

        if (isSelectedLeaveExhausted.value) {
            await removeExistingAttendance()
            isMarkLeaveModalOpen.value = false
            await generateReport()
            return
        }

        await axios.post('/api/leaves', {
            employee_id: markLeaveForm.value.employee_id,
            leave_type: markLeaveForm.value.leave_type,
            start_date: markLeaveForm.value.date,
            end_date: markLeaveForm.value.date,
            reason: markLeaveForm.value.reason,
            status: markLeaveForm.value.status,
        })

        await removeExistingAttendance()
        isMarkLeaveModalOpen.value = false
        await generateReport()
    } catch (error) {
        if (error.response?.data?.errors) {
            markLeaveError.value = Object.values(error.response.data.errors).flat().join(' ')
        } else {
            markLeaveError.value = error.response?.data?.message || 'Unable to save leave.'
        }
    } finally {
        isSavingLeave.value = false
    }
}

const getRowClass = (rowType) => {
    switch (rowType) {
        case 'holiday':
            return 'bg-rose-50/50'
        case 'leave':
            return 'bg-amber-50/50'
        case 'weekend':
            return 'bg-ice/75 hover:bg-ice'
        case 'non_pay':
            return 'bg-amber-50/70 hover:bg-amber-100/60'
        case 'empty':
            return 'bg-ice-soft/60'
        default:
            return 'hover:bg-ice/45'
    }
}

onMounted(fetchInitialData)
</script>

<template>
    <PageContainer
        title="Monthly Attendance"
        subtitle="Track daily attendance, late hours, overtime, and finalize monthly records."
    >
        <template #actions>
            <button
                type="button"
                @click="goToAttendance"
                class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-surface px-3 py-1.5 text-xs font-semibold text-primary hover:border-secondary hover:text-secondary transition-colors cursor-pointer"
            >
                <ArrowLeft class="w-3.5 h-3.5" />
                <span>Back to Attendance</span>
            </button>
        </template>

        <div
            v-if="reportError"
            class="flex items-center gap-2 p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700"
        >
            <AlertCircle class="w-4 h-4 text-red-600 shrink-0" />
            <span>{{ reportError }}</span>
        </div>

        <div class="rounded-xl border border-blue-200/90 bg-surface overflow-hidden">
            <div class="grid grid-cols-3 divide-x divide-blue-200/80">
                <form @submit.prevent="generateReport" class="p-3 flex flex-col justify-between gap-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-primary/65">
                        Report Filters
                    </div>

                    <div class="space-y-2">
                        <div class="grid grid-cols-2 gap-1.5">
                            <div>
                                <label class="mb-0.5 block text-[10px] font-semibold text-primary/65">Year</label>
                                <select
                                    v-model="filters.year"
                                    class="w-full rounded-md border border-blue-200 bg-ice-soft/60 px-2 py-1 text-xs text-primary focus:outline-none focus:border-secondary"
                                >
                                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-0.5 block text-[10px] font-semibold text-primary/65">Month</label>
                                <select
                                    v-model="filters.month"
                                    class="w-full rounded-md border border-blue-200 bg-ice-soft/60 px-2 py-1 text-xs text-primary focus:outline-none focus:border-secondary"
                                >
                                    <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="mb-0.5 block text-[10px] font-semibold text-primary/65">Employee</label>
                            <select
                                v-model="filters.employee_id"
                                required
                                class="w-full rounded-md border border-blue-200 bg-ice-soft/60 px-2 py-1 text-xs text-primary focus:outline-none focus:border-secondary"
                            >
                                <option value="">Select Employee</option>
                                <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                                    {{ emp.first_name }} {{ emp.last_name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="isLoading"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-accent disabled:opacity-50 cursor-pointer"
                    >
                        <Loader2 v-if="isLoading" class="w-3.5 h-3.5 animate-spin" />
                        <span>{{ isLoading ? 'Generating...' : 'Generate Report' }}</span>
                    </button>
                </form>

                <div class="p-3 flex flex-col justify-between gap-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-primary/65">
                        Employee Profile
                    </div>

                    <template v-if="employee">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 rounded-md bg-ice/50 px-2.5 py-1.5">
                                <span class="truncate text-xs font-bold text-primary">
                                    {{ employee.first_name }} {{ employee.last_name }}
                                </span>
                                <span class="shrink-0 rounded bg-ice border border-blue-200 px-1.5 py-0.5 text-[10px] font-bold text-secondary">
                                    {{ employee.employee_id || `ID: ${employee.id}` }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-1.5">
                                <div class="rounded-md bg-ice/50 px-2.5 py-1.5">
                                    <p class="text-[10px] text-primary/65">Shift In</p>
                                    <p class="text-xs font-bold text-primary">
                                        {{ employee.shift_in ? String(employee.shift_in).slice(0, 5) : '08:00' }}
                                    </p>
                                </div>
                                <div class="rounded-md bg-ice/50 px-2.5 py-1.5">
                                    <p class="text-[10px] text-primary/65">Shift Out</p>
                                    <p class="text-xs font-bold text-primary">
                                        {{ employee.shift_out ? String(employee.shift_out).slice(0, 5) : '17:00' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div
                            :class="allLeaveBalancesUsed
                                ? 'border-amber-200 bg-amber-50 text-amber-800'
                                : 'border-emerald-200 bg-emerald-50/70 text-emerald-800'"
                            class="flex items-center justify-between rounded-md border px-2.5 py-1.5 text-xs"
                        >
                            <span class="font-medium text-primary/75">Leave Balance</span>
                            <span v-if="allLeaveBalancesUsed" class="font-bold text-amber-700">0d (Exhausted)</span>
                            <span v-else class="font-bold text-emerald-700">{{ totalRemainingLeaveDays }}d remaining</span>
                        </div>
                    </template>

                    <div v-else class="flex flex-1 items-center justify-center text-xs text-primary/45">
                        Select an employee
                    </div>
                </div>

                <div class="p-3 flex flex-col justify-between gap-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-primary/65">
                        Monthly Totals
                    </div>

                    <template v-if="employee">
                        <div class="space-y-2">
                            <div class="grid grid-cols-2 gap-1.5">
                                <div class="rounded-md bg-rose-50 px-2.5 py-1.5 flex items-center justify-between">
                                    <span class="text-[11px] font-semibold text-rose-600">Late</span>
                                    <span class="text-xs font-extrabold text-rose-700">{{ totalLateMinutes }}m</span>
                                </div>
                                <div class="rounded-md bg-ice px-2.5 py-1.5 flex items-center justify-between">
                                    <span class="text-[11px] font-semibold text-secondary">OT</span>
                                    <span class="text-xs font-extrabold text-primary">{{ totalOtMinutes }}m</span>
                                </div>
                            </div>

                            <div
                                v-if="allLeaveBalancesUsed"
                                class="rounded-md bg-amber-50 border border-amber-200 px-2.5 py-1.5 flex items-center justify-between"
                            >
                                <span class="text-[11px] font-semibold text-amber-700">Non-Pay Days</span>
                                <span class="text-xs font-extrabold text-amber-800">{{ nonPayDays }}d</span>
                            </div>
                            <div
                                v-else
                                class="rounded-md bg-ice/50 border border-blue-200/80 px-2.5 py-1.5 flex items-center justify-between"
                            >
                                <span class="text-[11px] font-semibold text-primary/70">Empty Days</span>
                                <span class="text-xs font-extrabold text-primary">{{ nonWorkingDays }}d</span>
                            </div>
                        </div>

                        <template v-if="isAdmin">
                            <div
                                v-if="isFinalized"
                                class="flex items-center justify-between rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs"
                            >
                                <span class="inline-flex items-center gap-1 font-bold text-emerald-800">
                                    <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600 shrink-0" />
                                    Finalized {{ selectedMonthName }}
                                </span>
                                <span v-if="finalizedAtDisplay" class="text-[10px] text-emerald-600">
                                    {{ finalizedAtDisplay }}
                                </span>
                            </div>

                            <button
                                v-else-if="hasEmptyDays"
                                type="button"
                                disabled
                                title="All working days must have attendance, leave, or holiday before finalizing."
                                class="w-full cursor-not-allowed rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600"
                            >
                                This day is empty
                            </button>

                            <button
                                v-else
                                type="button"
                                @click="finalizeMonth"
                                :disabled="isFinalizing"
                                class="w-full rounded-md bg-secondary px-3 py-1.5 text-xs font-bold text-white transition hover:bg-primary disabled:opacity-50 cursor-pointer"
                            >
                                {{ isFinalizing ? 'Finalizing...' : `Finalize ${selectedMonthName}` }}
                            </button>
                        </template>
                    </template>

                    <div v-else class="flex flex-1 items-center justify-center text-xs text-primary/45">
                        No totals yet
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-blue-200/90 bg-surface overflow-hidden">
            <template v-if="employee">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-blue-200/80 bg-ice/45 px-4 py-2.5">
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-sm font-bold text-primary">{{ selectedMonthName }} {{ filters.year }}</h2>
                        <span class="text-xs text-primary/65">• {{ employee.first_name }} {{ employee.last_name }}</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[11px]">
                        <span class="rounded bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">On Time</span>
                        <span class="rounded bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">Late</span>
                        <span class="rounded bg-ice px-2 py-0.5 font-semibold text-secondary border border-blue-200">Overtime</span>
                        <span class="rounded bg-blue-200/70 px-2 py-0.5 font-semibold text-primary border border-blue-300/70">Weekend</span>
                        <span
                            v-if="allLeaveBalancesUsed"
                            class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 border border-amber-300"
                        >
                            Non-Pay Day
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[660px] table-fixed border-collapse text-left text-xs">
                        <thead class="bg-ice/75 text-[11px] uppercase tracking-wider text-primary/80">
                        <tr>
                            <th class="w-[17%] border-b border-blue-200 px-3 py-2.5 font-bold">Date</th>
                            <th class="w-[13%] border-b border-blue-200 px-2 py-2.5 font-bold">In Time</th>
                            <th class="w-[13%] border-b border-blue-200 px-2 py-2.5 font-bold">Out Time</th>
                            <th class="w-[15%] border-b border-blue-200 px-2 py-2.5 font-bold">Late Time</th>
                            <th class="w-[15%] border-b border-blue-200 px-2 py-2.5 font-bold">Over Time</th>
                            <th class="w-[27%] border-b border-blue-200 px-3 py-2.5 text-right font-bold">Actions</th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-blue-100">
                        <tr
                            v-for="row in dailyRows"
                            :key="row.date"
                            :class="getRowClass(row.rowType)"
                        >
                            <td
                                :class="row.rowType === 'weekend' ? 'text-primary' : 'text-primary/85'"
                                class="whitespace-nowrap px-3 py-2 font-semibold"
                            >
                                {{ row.dateLabel }}
                                <span
                                    :class="row.rowType === 'weekend'
                                            ? 'inline-flex items-center rounded bg-blue-200/80 px-1 py-0.5 text-[10px] font-extrabold text-primary'
                                            : 'text-primary/45'"
                                >
                                        ({{ row.weekdayLabel }})
                                    </span>
                            </td>

                            <td v-if="row.rowType === 'holiday'" colspan="4" class="px-2 py-2">
                                    <span class="rounded bg-rose-100 px-2 py-0.5 font-semibold text-rose-700">
                                        {{ row.holiday?.name || 'Public Holiday' }}
                                    </span>
                            </td>

                            <td v-else-if="row.rowType === 'leave'" colspan="4" class="px-2 py-2">
                                    <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-700 capitalize">
                                        {{ row.leave?.leave_type || 'On Leave' }}
                                    </span>
                                <span v-if="row.leave?.reason" class="ml-1.5 text-[11px] text-primary/65">
                                        ({{ row.leave.reason.length > 24 ? `${row.leave.reason.slice(0, 24)}...` : row.leave.reason }})
                                    </span>
                            </td>

                            <td v-else-if="row.rowType === 'weekend' && !row.hasAttendance" colspan="4" class="px-2 py-2">
                                    <span class="inline-flex items-center rounded bg-blue-200/80 px-2 py-0.5 text-[11px] font-bold text-primary border border-blue-300/70">
                                        Weekend
                                    </span>
                            </td>

                            <template v-else-if="row.rowType === 'weekend' && row.hasAttendance">
                                <td class="px-2 py-2">
                                        <span v-if="row.inTime" class="rounded bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700">
                                            {{ row.inTime }}
                                        </span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                                <td class="px-2 py-2">
                                        <span v-if="row.outTime" class="rounded bg-ice px-1.5 py-0.5 font-semibold text-secondary">
                                            {{ row.outTime }}
                                        </span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                                <td colspan="2" class="px-2 py-2">
                                        <span class="rounded bg-rose-100 px-2 py-0.5 font-semibold text-rose-700">
                                            Cannot add time for weekend
                                        </span>
                                </td>
                            </template>

                            <td v-else-if="row.rowType === 'non_pay'" colspan="4" class="px-2 py-2">
                                <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900 border border-amber-300">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-600"></span>
                                            Non-Pay Day
                                        </span>
                                    <span class="text-[11px] text-amber-700">(Leave balance exhausted)</span>
                                </div>
                            </td>

                            <td v-else-if="row.rowType === 'empty'" colspan="4" class="px-2 py-2">
                                    <span class="rounded bg-rose-100 px-2 py-0.5 font-semibold text-rose-700">
                                        This day is empty
                                    </span>
                            </td>

                            <template v-else>
                                <td class="px-2 py-2">
                                        <span v-if="row.inTime" class="rounded bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700">
                                            {{ row.inTime }}
                                        </span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                                <td class="px-2 py-2">
                                        <span v-if="row.outTime" class="rounded bg-ice px-1.5 py-0.5 font-semibold text-secondary">
                                            {{ row.outTime }}
                                        </span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                                <td class="px-2 py-2">
                                        <span v-if="row.lateMinutes > 0" class="rounded bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-700">
                                            {{ row.lateMinutes }} mins
                                        </span>
                                    <span v-else-if="row.inTime" class="font-semibold text-emerald-600">On Time</span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                                <td class="px-2 py-2">
                                        <span v-if="row.otMinutes > 0" class="rounded bg-ice px-1.5 py-0.5 font-semibold text-secondary">
                                            {{ row.otMinutes }} mins
                                        </span>
                                    <span v-else class="text-primary/30">-</span>
                                </td>
                            </template>

                            <td class="px-3 py-2 text-right">
                                <template v-if="isAdmin && !isFinalized">
                                    <div v-if="row.rowType === 'leave'" class="inline-flex items-center justify-end gap-1">
                                        <button
                                            type="button"
                                            @click="openDeleteRowModal(row)"
                                            class="rounded p-1 text-primary/45 hover:bg-rose-50 hover:text-rose-600 transition cursor-pointer"
                                            title="Delete leave record"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>

                                    <div
                                        v-else-if="['normal', 'empty', 'non_pay', 'weekend'].includes(row.rowType)"
                                        class="inline-flex items-center justify-end gap-1"
                                    >
                                        <template v-if="editingDate !== row.date">
                                            <button
                                                type="button"
                                                @click="startEditRow(row)"
                                                class="rounded p-1 text-primary/45 hover:bg-ice hover:text-secondary transition cursor-pointer"
                                                title="Edit attendance"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="openMarkLeaveModal(row)"
                                                class="rounded p-1 text-primary/45 hover:bg-amber-50 hover:text-amber-600 transition cursor-pointer"
                                                title="Mark as a leave"
                                            >
                                                <CalendarPlus class="h-3.5 w-3.5" />
                                            </button>

                                            <button
                                                type="button"
                                                @click="openDeleteRowModal(row)"
                                                :disabled="!row.attendance?.id"
                                                :class="row.attendance?.id
                                                        ? 'text-primary/45 hover:bg-rose-50 hover:text-rose-600 cursor-pointer'
                                                        : 'text-primary/25 opacity-40 cursor-not-allowed'"
                                                class="rounded p-1 transition"
                                                :title="row.attendance?.id ? 'Delete row' : 'No record to delete'"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </template>

                                        <template v-else>
                                            <input
                                                v-model="editForm.in_time"
                                                type="time"
                                                class="w-[76px] rounded border border-blue-200 bg-ice-soft/60 px-1 py-0.5 text-xs text-primary"
                                            />
                                            <input
                                                v-model="editForm.out_time"
                                                type="time"
                                                class="w-[76px] rounded border border-blue-200 bg-ice-soft/60 px-1 py-0.5 text-xs text-primary"
                                            />
                                            <button
                                                type="button"
                                                @click="saveRow(row)"
                                                :disabled="savingRowDate === row.date"
                                                class="rounded bg-emerald-100 p-1 text-emerald-700 hover:bg-emerald-200 cursor-pointer"
                                                title="Save"
                                            >
                                                <Check class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                @click="cancelEditRow"
                                                class="rounded bg-ice p-1 text-primary/70 hover:bg-blue-200 cursor-pointer"
                                                title="Cancel"
                                            >
                                                <X class="h-3.5 w-3.5" />
                                            </button>
                                        </template>
                                    </div>

                                    <span v-else class="text-primary/30 text-xs">-</span>
                                </template>
                                <span v-else class="text-primary/30 text-xs">-</span>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <div v-else class="flex min-h-[340px] flex-col items-center justify-center p-8 text-center">
                <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-ice text-secondary">
                    <FileSpreadsheet class="h-7 w-7" />
                </div>
                <h2 class="text-sm font-bold text-primary">No Report Generated</h2>
                <p class="mt-1 max-w-xs text-xs text-primary/65">
                    Select an employee, year, and month, then click Generate Report.
                </p>
            </div>
        </div>

        <ConfirmDeleteModal
            :show="isDeleteModalOpen"
            :loading="isDeletingRow"
            :title="deleteModalTitle"
            subtitle="This action cannot be undone."
            :message="deleteModalMessage"
            @close="closeDeleteRowModal"
            @confirm="confirmDeleteRowRecord"
        />

        <BaseModal
            :show="isMarkLeaveModalOpen"
            title="Mark as Leave"
            :subtitle="`Record leave on ${markLeaveForm.date_display}`"
            :submit-text="isCheckingBalance ? 'Checking Balance...' : (isSelectedLeaveExhausted ? 'Save as Non-Pay Day' : 'Save Leave')"
            :loading="isSavingLeave"
            max-width="max-w-md"
            @close="isMarkLeaveModalOpen = false"
            @submit="submitMarkLeave"
        >
            <div
                v-if="markLeaveError"
                class="flex items-start gap-2.5 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700"
            >
                <AlertCircle class="w-4 h-4 text-red-600 shrink-0 mt-0.5" />
                <p>{{ markLeaveError }}</p>
            </div>

            <div class="rounded-xl border border-blue-200/80 bg-ice/50 p-3 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-primary/65 font-medium">Employee:</span>
                    <span class="font-bold text-primary">{{ markLeaveForm.employee_name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-primary/65 font-medium">Date:</span>
                    <span class="font-bold text-primary">{{ markLeaveForm.date_display }}</span>
                </div>
                <div
                    v-if="markLeaveForm.existing_attendance_id"
                    class="mt-2 pt-2 border-t border-blue-200 text-amber-700 font-medium"
                >
                    Existing attendance on this date will be replaced by the leave record.
                </div>
            </div>

            <div
                v-if="isSelectedLeaveExhausted"
                class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 space-y-1"
            >
                <div class="flex items-center gap-1.5 font-bold">
                    <AlertCircle class="h-4 w-4 text-rose-600 shrink-0" />
                    <span>Non-Pay Day</span>
                </div>
                <p class="text-[11px] text-rose-700 leading-relaxed">
                    No days remain in this leave balance. Recording this will add 1 Non-Pay Day to the monthly report.
                </p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-primary/85">
                        Leave Type <span class="text-red-500">*</span>
                    </label>
                    <span v-if="isCheckingBalance" class="text-[11px] text-secondary">Checking balance...</span>
                    <span v-else-if="leaveBalanceInfo" class="text-[11px] font-medium text-secondary">
                        Remaining: {{ leaveBalanceInfo.remaining_days }} / {{ leaveBalanceInfo.max_days }}d
                    </span>
                </div>
                <select
                    v-model="markLeaveForm.leave_type"
                    @change="onMarkLeaveTypeChange"
                    class="w-full rounded-lg border border-blue-200 bg-ice-soft/60 px-3 py-2 text-xs text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="casual">Casual ({{ leaveCounts.casual ?? 0 }} days)</option>
                    <option value="Annual">Annual ({{ leaveCounts.Annual ?? 0 }} days)</option>
                    <option value="Medical">Medical ({{ leaveCounts.Medical ?? 0 }} days)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-primary/85 mb-1.5">
                    Status <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="markLeaveForm.status"
                    required
                    class="w-full rounded-lg border border-blue-200 bg-ice-soft/60 px-3 py-2 text-xs text-primary focus:outline-none focus:border-secondary"
                >
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-primary/85 mb-1.5">
                    Reason <span class="text-red-500">*</span>
                </label>
                <textarea
                    v-model="markLeaveForm.reason"
                    rows="2"
                    required
                    placeholder="Reason for leave"
                    class="w-full rounded-lg border border-blue-200 bg-ice-soft/60 px-3 py-2 text-xs text-primary focus:outline-none focus:border-secondary"
                ></textarea>
            </div>
        </BaseModal>
    </PageContainer>
</template>
