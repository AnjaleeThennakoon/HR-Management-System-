<x-app-layout title="Reports Dashboard - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">
            <header class="flex flex-wrap items-start justify-between gap-4 mb-6 pb-5 border-b border-gray-200/80">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 border border-violet-100/80 text-violet-600 flex-shrink-0 shadow-xs">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7.5 14.25l3-3 3 3 5.25-6"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900 tracking-tight leading-snug">Reports Dashboard</h1>
                        <p class="mt-0.5 text-xs text-gray-500">Choose a report to review attendance, punctuality, and staff leave trends.</p>
                    </div>
                </div>
            </header>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Daily Report --}}
                <a href="{{ route('report.show') }}"
                   class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-5 hover:border-indigo-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150">
                    <div>
                        <span class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 2.75v3M16 2.75v3M3.75 9.25h16.5M5.5 4.75h13A1.75 1.75 0 0 1 20.25 6.5v12A1.75 1.75 0 0 1 18.5 20.25h-13A1.75 1.75 0 0 1 3.75 18.5v-12A1.75 1.75 0 0 1 5.5 4.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 13h.01M12 13h.01M16 13h.01M8 16.5h.01M12 16.5h.01"/></svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">Daily Report</h2>
                        <p class="mt-1 text-xs text-gray-500 leading-relaxed">Review daily attendance and arrival details for any selected date.</p>
                    </div>
                    <span class="mt-5 pt-3 text-xs font-semibold text-indigo-600 border-t border-gray-100 flex items-center justify-between">
                        <span>Open report</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </span>
                </a>

                {{-- Monthly Report --}}
                <a href="{{ route('report.monthlyReport') }}"
                   class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-5 hover:border-blue-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150">
                    <div>
                        <span class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 border border-blue-100 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25h16M5.5 16V9.5M10 16V5.75M14.5 16v-4.25M19 16V7.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 7 5-2.75 4.5 4 5.5-3"/></svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 group-hover:text-blue-600 transition-colors">Monthly Report</h2>
                        <p class="mt-1 text-xs text-gray-500 leading-relaxed">Compare staff attendance, overtime, late arrival, and leave totals.</p>
                    </div>
                    <span class="mt-5 pt-3 text-xs font-semibold text-blue-600 border-t border-gray-100 flex items-center justify-between">
                        <span>Open report</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </span>
                </a>

                {{-- Monthly Leave --}}
                <a href="{{ route('report.monthlyLeaveReport') }}"
                   class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-5 hover:border-amber-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150">
                    <div>
                        <span class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 border border-amber-100 text-amber-600 group-hover:bg-amber-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.25 3.75h8l4.5 4.5v12h-12.5a1.75 1.75 0 0 1-1.75-1.75V5.5a1.75 1.75 0 0 1 1.75-1.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v5h5M8 13h8M8 16.5h8"/></svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 group-hover:text-amber-600 transition-colors">Monthly Leave</h2>
                        <p class="mt-1 text-xs text-gray-500 leading-relaxed">Review leave dates, reasons, and supervisor approval status.</p>
                    </div>
                    <span class="mt-5 pt-3 text-xs font-semibold text-amber-600 border-t border-gray-100 flex items-center justify-between">
                        <span>Open report</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </span>
                </a>

                {{-- Late Hours --}}
                <a href="{{ route('report.lateHoursReport') }}"
                   class="group flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-5 hover:border-rose-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150">
                    <div>
                        <span class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 border border-rose-100 text-rose-600 group-hover:bg-rose-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8.75"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3.25 2"/></svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 group-hover:text-rose-600 transition-colors">Late Hours</h2>
                        <p class="mt-1 text-xs text-gray-500 leading-relaxed">Review late arrivals and late hours across any custom date range.</p>
                    </div>
                    <span class="mt-5 pt-3 text-xs font-semibold text-rose-600 border-t border-gray-100 flex items-center justify-between">
                        <span>Open report</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
