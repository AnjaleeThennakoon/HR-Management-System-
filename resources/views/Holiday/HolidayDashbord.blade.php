<x-app-layout title="Holidays - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">

            <x-page-header title="Holidays" description="Manage and view your organization's holidays & calendar events">
                <x-slot:icon>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-600" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-13.5-6h.008v.008h-.008V12.75zm0 3h.008v.008h-.008V15.75zm3-3h.008v.008h-.008V12.75zm0 3h.008v.008h-.008V15.75zm3-3h.008v.008h-.008V12.75zm0 3h.008v.008h-.008V15.75z"/>
                    </svg>
                </x-slot:icon>
            </x-page-header>

            <x-alert.success />

            {{-- Toolbar: Add button visible only for Admin --}}
            @if(auth()->user()->hasApplicationRole('admin'))
                <x-page-toolbar filter-function="filterHolidays()" placeholder="Search holidays..."
                                add-label="Add Holiday" />
            @else
                <div class="mb-5 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="relative w-full sm:max-w-sm">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                        <input type="text" id="searchInput" onkeyup="filterHolidays()" placeholder="Search holidays..."
                               aria-label="Search holidays"
                               class="w-full pl-9 pr-3.5 py-2 text-xs border border-gray-200 bg-gray-50/60 focus:bg-white text-gray-900 placeholder:text-gray-400 rounded-lg shadow-2xs focus:outline-none focus:border-gray-900 focus:ring-2 focus:ring-gray-900/10 transition-all duration-150">
                    </div>
                </div>
            @endif

            {{-- Table --}}
            <div class="overflow-x-auto rounded-xl border border-gray-200/80">
                <table class="w-full text-xs text-left">
                    <thead>
                    <tr class="bg-gray-50/80 text-gray-500 text-[11px] uppercase tracking-wider border-b border-gray-200/80">
                        <th scope="col" class="py-3 px-4 font-bold w-16">#</th>
                        <th scope="col" class="py-3 px-4 font-bold">Holiday Name</th>
                        <th scope="col" class="py-3 px-4 font-bold">Date</th>
                        @if (auth()->user()->hasApplicationRole('admin'))
                            <th scope="col" class="py-3 px-4 font-bold text-right w-36">Actions</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody id="holidaysTable" class="divide-y divide-gray-100">
                    @forelse($holidays as $holiday)
                        <tr class="holiday-row hover:bg-gray-50/70 transition-colors">
                            <td class="py-3.5 px-4 text-gray-400 font-medium">{{ $holiday['id'] }}</td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 border border-rose-100/70 text-rose-700 font-bold text-[11px] flex-shrink-0">
                                        {{ strtoupper(substr($holiday['name'], 0, 2)) }}
                                    </div>
                                    <span class="holiday-name text-gray-900 font-semibold">{{ $holiday['name'] }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="holiday-date inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200/60">
                                    {{ \Carbon\Carbon::parse($holiday['date'])->format('d M Y') }}
                                </span>
                            </td>

                            {{-- Actions (Admin Only) --}}
                            @if (auth()->user()->hasApplicationRole('admin'))
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1 justify-end">
                                        <x-Form.editbutton :arguments="[$holiday['id'], $holiday['name'], $holiday['date']]" />
                                        <x-Form.deletebutton
                                            :action="route('holidays.destroy', $holiday['id'])"
                                            confirmation-message="Are you sure you want to delete this holiday?"
                                        />
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasApplicationRole('admin') ? 4 : 3 }}" class="py-12 text-center">
                                <div class="flex flex-col items-center gap-2 text-gray-400">
                                    <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none"
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                                        </svg>
                                    </div>
                                    <p class="text-xs font-semibold text-gray-700">No holidays scheduled yet</p>
                                    <p class="text-[11px] text-gray-500">Company holidays will appear here once added.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div id="noResults" class="hidden py-10 text-center" role="status" aria-live="polite">
                <div class="flex flex-col items-center gap-1.5 text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <p class="text-xs font-semibold text-gray-700">No holidays match your search</p>
                    <p class="text-[11px] text-gray-400">Try searching with a different holiday name.</p>
                </div>
            </div>

        </div>
    </div>

    {{-- Modal visible only for Admin --}}
    @if(auth()->user()->hasApplicationRole('admin'))
        @include('Holiday.partials.holiday-modal')
    @endif

    <script>
        function openAddModal() {
            document.getElementById('holidayForm').reset();
            document.getElementById('holidayForm').action = "{{ route('holidays.store') }}";
            document.getElementById('holidayMethod').disabled = true;
            document.getElementById('holidayModalTitle').textContent = 'Add New Holiday';
            document.getElementById('holidaySubmit').textContent = 'Add Holiday';
            document.getElementById('holidayModal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('holidayModal')?.classList.add('hidden');
        }

        function openEditModal(id, name, date) {
            document.getElementById('holidayForm').action = '/holidays/' + id;
            document.getElementById('holidayMethod').disabled = false;
            document.getElementById('holidayName').value = name;
            document.getElementById('holidayDate').value = date;
            document.getElementById('holidayModalTitle').textContent = 'Edit Holiday';
            document.getElementById('holidaySubmit').textContent = 'Update Holiday';
            document.getElementById('holidayModal').classList.remove('hidden');
        }

        function filterHolidays() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('.holiday-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const name = row.querySelector('.holiday-name').textContent.toLowerCase();
                const match = name.includes(query);
                row.style.display = match ? '' : 'none';
                if (match) visibleCount++;
            });

            document.getElementById('noResults').classList.toggle('hidden', visibleCount !== 0 || rows.length === 0);
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddModal();
            }
        });

        // Auto-open modal if there are validation errors
        @if($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('holidayModal');
            if (modal) {
                modal.classList.remove('hidden');
                @if(old('_method') === 'PUT' && old('_holiday_id'))
                document.getElementById('holidayForm').action = '/holidays/' + {{ old('_holiday_id') }};
                document.getElementById('holidayMethod').disabled = false;
                document.getElementById('holidayModalTitle').textContent = 'Edit Holiday';
                document.getElementById('holidaySubmit').textContent = 'Update Holiday';
                @endif
            }
        });
        @endif
    </script>
</x-app-layout>
