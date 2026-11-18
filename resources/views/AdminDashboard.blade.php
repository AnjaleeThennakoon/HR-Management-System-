<x-app-layout title="Dashboard - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-8">

        {{-- Page Header with Date Context (Heuristic #1: Visibility of System Status) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-gray-200/80">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700 mb-2 border border-gray-200/60">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    {{ auth()->user()->hasApplicationRole('admin') ? 'Administrator Console' : 'Staff Portal' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Dashboard</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Welcome back, <span class="font-semibold text-gray-800">{{ auth()->user()->name ?? 'User' }}</span>. Overview of organizational modules and quick actions.
                </p>
            </div>
            <div class="text-right hidden sm:block">
                <p class="text-xs font-semibold text-gray-700">{{ now()->format('l, F j, Y') }}</p>
                <p class="text-[11px] text-gray-400 mt-0.5">HR Operations</p>
            </div>
        </div>

        {{-- Module Cards Grid (Heuristic #2 & #6: Real World Matching & Recognition over Recall) --}}
        <div>
            <div class="mb-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400">Quick Navigation</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

                {{-- Employees - Admin Only --}}
                @if(auth()->user()->hasApplicationRole('admin'))
                    <a href="{{ route('employees.index') }}"
                       class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-indigo-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 bg-indigo-50 border border-indigo-100 rounded-xl flex items-center justify-center flex-shrink-0 text-indigo-600 group-hover:scale-105 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">Employees</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Manage your staff & profiles</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 group-hover:text-indigo-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>

                    {{-- Departments --}}
                    <a href="{{ route('departments.index') }}"
                       class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-purple-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 bg-purple-50 border border-purple-100 rounded-xl flex items-center justify-center flex-shrink-0 text-purple-600 group-hover:scale-105 group-hover:bg-purple-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 group-hover:text-purple-600 transition-colors">Departments</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Organize company structure</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 group-hover:text-purple-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>

                    {{-- Designations --}}
                    <a href="{{ route('designations.index') }}"
                       class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-sky-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 bg-sky-50 border border-sky-100 rounded-xl flex items-center justify-center flex-shrink-0 text-sky-600 group-hover:scale-105 group-hover:bg-sky-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 group-hover:text-sky-600 transition-colors">Designations</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Define job hierarchy & roles</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 group-hover:text-sky-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @endif

                {{-- Attendance --}}
                <a href="{{ route('attendance.index') }}"
                   class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-emerald-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 bg-emerald-50 border border-emerald-100 rounded-xl flex items-center justify-center flex-shrink-0 text-emerald-600 group-hover:scale-105 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900 group-hover:text-emerald-600 transition-colors">Attendance</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Track daily check-ins & shifts</p>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-gray-300 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>

                {{-- Leaves --}}
                <a href="{{ route('leaves.index') }}"
                   class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-amber-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 bg-amber-50 border border-amber-100 rounded-xl flex items-center justify-center flex-shrink-0 text-amber-600 group-hover:scale-105 group-hover:bg-amber-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900 group-hover:text-amber-600 transition-colors">Leaves</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Manage employee leave requests</p>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-gray-300 group-hover:text-amber-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>

                {{-- Holidays --}}
                <a href="{{ route('holidays.index') }}"
                   class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-rose-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 bg-rose-50 border border-rose-100 rounded-xl flex items-center justify-center flex-shrink-0 text-rose-600 group-hover:scale-105 group-hover:bg-rose-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-13.5-6h.008v.008h-.008V12.75z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900 group-hover:text-rose-600 transition-colors">Holidays</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Company calendar & days off</p>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-gray-300 group-hover:text-rose-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>

                {{-- Payroll --}}
                <a href="{{ route('payrolls.index') }}"
                   class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-teal-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 bg-teal-50 border border-teal-100 rounded-xl flex items-center justify-center flex-shrink-0 text-teal-600 group-hover:scale-105 group-hover:bg-teal-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9.75h19.5m-16.5 3h3m-3 3h3m-3 3h3m6-6h3m-3 3h3m-3 3h3M3.75 4.5h16.5A1.5 1.5 0 0121.75 6v12a1.5 1.5 0 01-1.5 1.5H3.75A1.5 1.5 0 012.25 18V6a1.5 1.5 0 011.5-1.5z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-900 group-hover:text-teal-600 transition-colors">Payroll</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Monthly salary & breakdowns</p>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-gray-300 group-hover:text-teal-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>

                {{-- Reports - Admin Only --}}
                @if(auth()->user()->hasApplicationRole('admin'))
                    <a href="{{ route('report.index') }}"
                       class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-violet-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 bg-violet-50 border border-violet-100 rounded-xl flex items-center justify-center flex-shrink-0 text-violet-600 group-hover:scale-105 group-hover:bg-violet-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7.5 14.25l3-3 3 3 5.25-6"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 group-hover:text-violet-600 transition-colors">Reports</h2>
                                <p class="text-xs text-gray-500 mt-0.5">HR analytics & staff insights</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 group-hover:text-violet-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>

                    {{-- Monthly Report - Admin Only --}}
                    <a href="{{ $employees->isNotEmpty()
                        ? route('attendance.monthly-report', [
                            'employee_id' => $employees->first()->id,
                            'month' => now()->month,
                            'year' => now()->year
                        ])
                        : route('attendance.monthly-report') }}"
                       class="group bg-white border border-gray-200/80 rounded-2xl p-5 hover:border-blue-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-150 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 bg-blue-50 border border-blue-100 rounded-xl flex items-center justify-center flex-shrink-0 text-blue-600 group-hover:scale-105 group-hover:bg-blue-600 group-hover:text-white transition-all duration-150 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 group-hover:text-blue-600 transition-colors">Monthly Summary</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Quick attendance overview</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 group-hover:text-blue-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                    </a>
                @endif

            </div>
        </div>
    </div>
</x-app-layout>
