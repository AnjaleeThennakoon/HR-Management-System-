<x-app-layout title="Leaves - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">

            <x-page-header title="Leaves" description="Manage employee leave requests">
                <x-slot:icon>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-indigo-600" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                    </svg>
                </x-slot:icon>
            </x-page-header>
            <x-alert.success />

            <x-page-toolbar filter-function="filterLeaves()" placeholder="Search by employee or type..."
                            add-label="Add Leave" />

            {{-- Table --}}
            <div class="overflow-x-auto rounded-xl ring-1 ring-gray-100">
                <table class="w-full text-sm">
                    <thead>
                    <tr class="bg-gray-50 text-left text-gray-500 text-xs uppercase tracking-wide">
                        <th class="py-3 px-4 font-semibold">#</th>
                        <th class="py-3 px-4 font-semibold">Employee</th>
                        <th class="py-3 px-4 font-semibold">Type</th>
                        <th class="py-3 px-4 font-semibold">Reason</th>
                        <th class="py-3 px-4 font-semibold">Start Date</th>
                        <th class="py-3 px-4 font-semibold">End Date</th>
                        <th class="py-3 px-4 font-semibold">Status</th>
                        <th class="py-3 px-4 font-semibold">Approved At</th>
                        <th class="py-3 px-4 font-semibold">Approved User</th>
                        @if(auth()->user()->hasApplicationRole('admin'))
                            <th class="py-3 px-4 font-semibold text-right">Actions</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody id="leavesTable" class="divide-y divide-gray-100">
                    @forelse($leaves as $leave)
                        <tr class="leave-row hover:bg-gray-50/80 transition-colors">
                            <td class="py-3.5 px-4 text-gray-400 font-medium">{{ $leave->id }}</td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 font-semibold text-xs flex-shrink-0">
                                        {{ strtoupper(substr($leave->employee->first_name ?? '', 0, 1).substr($leave->employee->last_name ?? '', 0, 1)) ?: 'NA' }}
                                    </div>
                                    <div>
                                    <span class="leave-employee text-gray-800 font-medium">
                                        {{ $leave->employee ? $leave->employee->first_name.' '.$leave->employee->last_name : 'N/A' }}
                                    </span>
                                        <p class="text-xs text-gray-400">ID: {{ $leave->employee_id }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                            <span class="leave-type inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">
                                {{ $leave->leave_type }}
                            </span>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                            <span class="leave-reason text-gray-600 text-xs" title="{{ $leave->reason }}">
                                {{ \Illuminate\Support\Str::limit($leave->reason, 40) }}
                            </span>
                            </td>
                            <td class="py-3.5 px-4">
                            <span class="leave-start inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }}
                            </span>
                            </td>
                            <td class="py-3.5 px-4">
                            <span class="leave-end inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                            </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $statusColors = [
                                        'pending'  => 'bg-yellow-50 text-yellow-700 hover:bg-yellow-100',
                                        'approved' => 'bg-green-50 text-green-700 hover:bg-green-100',
                                        'rejected' => 'bg-red-50 text-red-700 hover:bg-red-100',
                                    ];
                                @endphp

                                @if(auth()->user()->hasApplicationRole('admin'))
                                    <button type="button"
                                            onclick="openApprovalModal(
                                            {{ $leave->id }},
                                            {{ $leave->employee_id }},
                                            '{{ $leave->status }}',
                                            '{{ addslashes($leave->remarks ?? '') }}',
                                            '{{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d M Y, h:i A') : '-' }}',
                                            '{{ addslashes($leave->user?->name ?? '-') }}'
                                        )"
                                            class="leave-status inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium cursor-pointer transition {{ $statusColors[$leave->status] ?? 'bg-gray-100 text-gray-700' }}"
                                            title="Click to update approval status">
                                        {{ ucfirst($leave->status) }}
                                    </button>
                                @else
                                    <span class="leave-status inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ $statusColors[$leave->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($leave->status) }}
                                </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-500">
                                {{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d M Y, h:i A') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-500">
                                {{ $leave->user?->name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if(auth()->user()->hasApplicationRole('admin'))
                                    <div class="inline-flex items-center gap-1">
                                        {{-- Update Leave Approval --}}
                                        <button type="button"
                                                onclick="openApprovalModal(
                                            {{ $leave->id }},
                                            {{ $leave->employee_id }},
                                            '{{ $leave->status }}',
                                            '{{ addslashes($leave->remarks ?? '') }}',
                                            '{{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d M Y, h:i A') : '-' }}',
                                            '{{ addslashes($leave->user?->name ?? '-') }}'
                                        )"
                                                class="p-1.5 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition"
                                                title="Update Leave Approval">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                            </svg>
                                        </button>

                                        {{-- Edit Leave --}}
                                        <button type="button"
                                                onclick="openEditModal(
                                                {{ $leave->id }},
                                                {{ $leave->employee_id }},
                                                '{{ $leave->leave_type }}',
                                                '{{ $leave->start_date }}',
                                                '{{ $leave->end_date }}',
                                                '{{ addslashes($leave->reason) }}',
                                                '{{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d M Y, h:i A') : '-' }}',
                                                '{{ addslashes($leave->user?->name ?? '-') }}',
                                                '{{ $leave->status }}'
                                            )"
                                                class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                                                title="Edit Leave">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                                            </svg>
                                        </button>

                                        {{-- Delete Leave --}}
                                        <x-Form.deletebutton
                                            :action="route('leaves.destroy', $leave->id)"
                                            confirmation-message="Are you sure you want to delete this leave record?"
                                        />
                                    </div>
                                @else
                                    <span class="text-gray-300 text-xs">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                                    </svg>
                                    <p class="text-sm font-medium">No leave records yet</p>
                                    <p class="text-xs">Click "Add Leave" to create your first one.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <p id="noResults" class="hidden text-center text-sm text-gray-400 py-8">
                No leave records match your search.
            </p>

            <input type="hidden" id="edit_leave_id">
        </div>
    </div>

    {{-- Modals --}}
    @include('Leave.Partials.Leave-modal', [
        'employees' => $employees,
        'leaveCounts' => $leaveCounts ?? [],
    ])
    @include('Leave.Partials.LeaveApproval-modal')

    <script>
        const leaveCounts = @json($leaveCounts ?? []);

        // ===== Add / Edit Modal =====
        function openAddModal() {
            const form = document.getElementById('leaveForm');
            form.reset();
            form.action = "{{ route('leaves.store') }}";
            document.getElementById('leaveMethod').disabled = true;
            document.getElementById('leaveModalTitle').textContent = 'Add New Leave';
            document.getElementById('leaveSubmit').textContent = 'Add Leave';
            document.getElementById('edit_leave_id').value = '';

            // Reset approval details
            const approvedAtEl = document.getElementById('leaveApprovedAt');
            const approvedUserEl = document.getElementById('leaveApprovedUser');
            const statusBadge = document.getElementById('leaveStatusBadge');
            if (approvedAtEl) approvedAtEl.value = '-';
            if (approvedUserEl) approvedUserEl.value = '-';
            if (statusBadge) {
                statusBadge.textContent = 'Pending';
                statusBadge.className = 'text-xs px-2.5 py-0.5 rounded-full font-medium bg-yellow-50 text-yellow-700';
            }

            const balanceCard = document.getElementById('leaveBalanceCard');
            if (balanceCard) balanceCard.classList.add('hidden');
            const quotaBadge = document.getElementById('leaveQuotaBadge');
            if (quotaBadge) quotaBadge.classList.add('hidden');
            const overviewContainer = document.getElementById('employeeBalancesOverview');
            if (overviewContainer) overviewContainer.classList.add('hidden');

            updateLeaveCount();

            document.getElementById('leaveModal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('leaveModal').classList.add('hidden');
        }

        function openEditModal(id, employeeId, leaveType, startDate, endDate, reason, approvedAt = '-', approvedUser = '-', status = 'pending') {
            const form = document.getElementById('leaveForm');
            form.action = '/leaves/' + id;
            document.getElementById('leaveMethod').disabled = false;
            document.getElementById('leaveEmployee').value = employeeId;
            document.getElementById('leaveType').value = leaveType;
            document.getElementById('leaveStartDate').value = startDate;
            document.getElementById('leaveEndDate').value = endDate;
            document.getElementById('leaveReason').value = reason;
            document.getElementById('edit_leave_id').value = id;
            document.getElementById('leaveModalTitle').textContent = 'Edit Leave';
            document.getElementById('leaveSubmit').textContent = 'Update Leave';

            // Populate approval details
            const approvedAtEl = document.getElementById('leaveApprovedAt');
            const approvedUserEl = document.getElementById('leaveApprovedUser');
            const statusBadge = document.getElementById('leaveStatusBadge');
            if (approvedAtEl) approvedAtEl.value = approvedAt || '-';
            if (approvedUserEl) approvedUserEl.value = approvedUser || '-';
            if (statusBadge) {
                const displayStatus = (status.charAt(0).toUpperCase() + status.slice(1)) || 'Pending';
                statusBadge.textContent = displayStatus;
                if (status === 'approved') {
                    statusBadge.className = 'text-xs px-2.5 py-0.5 rounded-full font-medium bg-green-50 text-green-700';
                } else if (status === 'rejected') {
                    statusBadge.className = 'text-xs px-2.5 py-0.5 rounded-full font-medium bg-red-50 text-red-700';
                } else {
                    statusBadge.className = 'text-xs px-2.5 py-0.5 rounded-full font-medium bg-yellow-50 text-yellow-700';
                }
            }

            updateLeaveCount();
            loadEmployeeBalances(employeeId);
            checkLeaveBalance();

            document.getElementById('leaveModal').classList.remove('hidden');
        }

        // ===== Leave Count Calculation =====
        function updateLeaveCount() {
            const startInput = document.getElementById('leaveStartDate');
            const endInput = document.getElementById('leaveEndDate');
            const countText = document.getElementById('leaveDaysCountText');
            const countDisplay = document.getElementById('leaveDaysCountDisplay');
            const countHidden = document.getElementById('leaveDaysCount');

            if (!startInput || !startInput.value) {
                if (countText) countText.textContent = '0 days';
                if (countDisplay) countDisplay.textContent = '0 days';
                if (countHidden) countHidden.value = 0;
                return;
            }

            const startDate = new Date(startInput.value);
            const endDate = endInput && endInput.value ? new Date(endInput.value) : new Date(startInput.value);

            if (endDate < startDate) {
                if (countText) countText.textContent = 'Invalid date range';
                if (countDisplay) countDisplay.textContent = 'Invalid';
                if (countHidden) countHidden.value = 0;
                return;
            }

            const diffTime = Math.abs(endDate.getTime() - startDate.getTime());
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            const label = `${diffDays} ${diffDays === 1 ? 'day' : 'days'}`;

            if (countText) countText.textContent = label;
            if (countDisplay) countDisplay.textContent = label;
            if (countHidden) countHidden.value = diffDays;
        }

        // ===== Approval Modal =====
        function openApprovalModal(leaveId, employeeId, status, remarks, approvedAt = '-', approvedUser = '-') {
            const form = document.getElementById('approvalForm');
            form.action = "{{ route('leave-approval.store') }}";

            document.getElementById('approvalLeaveId').value      = leaveId;
            document.getElementById('approvalEmployeeId').value   = employeeId;
            document.getElementById('approvalLeaveDisplay').value = '#' + leaveId;
            document.getElementById('approvalStatus').value       = status || 'pending';
            document.getElementById('approvalRemarks').value      = remarks || '';

            const approvedAtEl = document.getElementById('approvalApprovedAtDisplay');
            const approvedUserEl = document.getElementById('approvalApprovedUserDisplay');
            if (approvedAtEl) approvedAtEl.value = approvedAt || '-';
            if (approvedUserEl) approvedUserEl.value = approvedUser || '-';

            document.getElementById('approvalModal').classList.remove('hidden');
        }

        function closeApprovalModal() {
            document.getElementById('approvalModal').classList.add('hidden');
        }

        // ===== Balance Loading =====
        function loadEmployeeBalances(employeeId) {
            const overviewContainer = document.getElementById('employeeBalancesOverview');
            const loadingEl = document.getElementById('overviewLoading');
            if (!overviewContainer) return;

            if (!employeeId) {
                overviewContainer.classList.add('hidden');
                return;
            }

            overviewContainer.classList.remove('hidden');
            if (loadingEl) loadingEl.classList.remove('hidden');

            const editLeaveId = document.getElementById('edit_leave_id')?.value;
            const excludeParam = editLeaveId ? `&exclude_leave_id=${editLeaveId}` : '';
            fetch(`{{ route('leaves.balance') }}?employee_id=${employeeId}${excludeParam}`)
                .then(response => {
                    if (!response.ok) throw new Error('Failed to load balances');
                    return response.json();
                })
                .then(data => {
                    if (loadingEl) loadingEl.classList.add('hidden');
                    if (data.success && data.balances) {
                        const types = [
                            { key: 'Annual', availId: 'availAnnual', maxId: 'maxAnnual' },
                            { key: 'Medical', availId: 'availMedical', maxId: 'maxMedical' },
                            { key: 'casual', availId: 'availCasual', maxId: 'maxCasual' },
                        ];

                        types.forEach(t => {
                            const bal = data.balances[t.key];
                            const availEl = document.getElementById(t.availId);
                            const maxEl = document.getElementById(t.maxId);
                            if (bal && availEl && maxEl) {
                                availEl.textContent = bal.remaining_days;
                                maxEl.textContent = bal.max_days;

                                if (bal.remaining_days <= 0) {
                                    availEl.className = 'text-red-500 font-bold';
                                } else {
                                    availEl.className = 'text-emerald-600 font-bold';
                                }
                            }
                        });
                    }
                })
                .catch(() => {
                    if (loadingEl) loadingEl.classList.add('hidden');
                });
        }

        function selectLeaveType(type) {
            const typeSelect = document.getElementById('leaveType');
            if (typeSelect) {
                typeSelect.value = type;
                checkLeaveBalance();
            }
        }

        function checkLeaveBalance() {
            const employeeSelect = document.getElementById('leaveEmployee');
            const typeSelect = document.getElementById('leaveType');
            const employeeId = employeeSelect ? employeeSelect.value : '';
            const leaveType = typeSelect ? typeSelect.value : '';
            const balanceCard = document.getElementById('leaveBalanceCard');
            const quotaBadge = document.getElementById('leaveQuotaBadge');
            const quotaCount = document.getElementById('leaveQuotaCount');

            if (leaveType && leaveCounts[leaveType] !== undefined) {
                if (quotaCount) quotaCount.textContent = leaveCounts[leaveType];
                if (quotaBadge) quotaBadge.classList.remove('hidden');
            } else if (quotaBadge) {
                quotaBadge.classList.add('hidden');
            }

            if (!employeeId || !leaveType) {
                if (balanceCard) balanceCard.classList.add('hidden');
                return;
            }

            const editLeaveId = document.getElementById('edit_leave_id')?.value;
            const excludeParam = editLeaveId ? `&exclude_leave_id=${editLeaveId}` : '';
            fetch(`{{ route('leaves.balance') }}?employee_id=${employeeId}&leave_type=${leaveType}${excludeParam}`)
                .then(response => {
                    if (!response.ok) throw new Error('Balance check failed');
                    return response.json();
                })
                .then(data => {
                    if (data.success && data.balance && balanceCard) {
                        document.getElementById('balanceMaxDays').textContent = data.balance.max_days;
                        document.getElementById('balanceUsedDays').textContent = data.balance.used_days;
                        const remainingEl = document.getElementById('balanceRemainingDays');
                        remainingEl.textContent = data.balance.remaining_days;

                        if (data.balance.remaining_days <= 0) {
                            balanceCard.className = 'mt-2 p-2.5 rounded-lg text-xs border border-red-200 bg-red-50 text-red-700 transition-all';
                            remainingEl.className = 'font-bold text-red-700';
                        } else {
                            balanceCard.className = 'mt-2 p-2.5 rounded-lg text-xs border border-indigo-100 bg-indigo-50/60 text-indigo-700 transition-all';
                            remainingEl.className = 'font-bold text-indigo-700';
                        }
                        balanceCard.classList.remove('hidden');
                    }
                })
                .catch(() => {
                    if (balanceCard) balanceCard.classList.add('hidden');
                });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const employeeSelect = document.getElementById('leaveEmployee');
            const typeSelect = document.getElementById('leaveType');
            if (employeeSelect) {
                employeeSelect.addEventListener('change', function () {
                    loadEmployeeBalances(this.value);
                    checkLeaveBalance();
                });
                if (employeeSelect.value) {
                    loadEmployeeBalances(employeeSelect.value);
                }
            }
            if (typeSelect) {
                typeSelect.addEventListener('change', checkLeaveBalance);
            }

            const startDateInput = document.getElementById('leaveStartDate');
            const endDateInput = document.getElementById('leaveEndDate');
            if (startDateInput) {
                startDateInput.addEventListener('change', function () {
                    updateLeaveCount();
                    checkLeaveBalance();
                });
                startDateInput.addEventListener('input', updateLeaveCount);
            }
            if (endDateInput) {
                endDateInput.addEventListener('change', function () {
                    updateLeaveCount();
                    checkLeaveBalance();
                });
                endDateInput.addEventListener('input', updateLeaveCount);
            }
        });

        function filterLeaves() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('.leave-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const employee = row.querySelector('.leave-employee').textContent.toLowerCase();
                const type = row.querySelector('.leave-type').textContent.toLowerCase();
                const status = row.querySelector('.leave-status').textContent.toLowerCase();
                const reason = row.querySelector('.leave-reason') ? row.querySelector('.leave-reason').textContent.toLowerCase() : '';
                const match = employee.includes(query) || type.includes(query) || status.includes(query) || reason.includes(query);
                row.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            document.getElementById('noResults').classList.toggle('hidden', visibleCount !== 0 || rows.length === 0);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAddModal();
                closeApprovalModal();
            }
        });

        @if($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('leaveModal');
            if (modal) {
                modal.classList.remove('hidden');
                @if(old('_method') === 'PUT')
                document.getElementById('leaveForm').action = '/leaves/' + {{ old('_leave_id', 0) }};
                document.getElementById('leaveMethod').disabled = false;
                document.getElementById('leaveModalTitle').textContent = 'Edit Leave';
                document.getElementById('leaveSubmit').textContent = 'Update Leave';
                @endif
            }
        });
        @endif
    </script>

    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.96) translateY(4px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
    </style>
</x-app-layout>
