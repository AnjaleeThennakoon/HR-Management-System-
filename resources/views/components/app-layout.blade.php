@props(['title' => 'HR System'])

@php
    $user = auth()->user();
    $isAdmin = $user?->hasApplicationRole('admin') ?? false;
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 text-gray-900 h-screen overflow-hidden flex antialiased selection:bg-gray-900 selection:text-white">

{{-- Skip to Main Content Link (HCI Accessibility) --}}
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-gray-900 focus:text-white focus:rounded-lg focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-900 text-xs font-semibold transition">
    Skip to main content
</a>

{{-- Sidebar --}}
<aside aria-label="Sidebar Navigation" class="w-60 bg-white border-r border-gray-200/80 flex flex-col h-screen flex-shrink-0 z-20 shadow-xs">

    {{-- Logo / Brand Header --}}
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 rounded-md">
            <div class="w-8 h-8 bg-gray-900 rounded-lg flex items-center justify-center shadow-xs transition-transform group-hover:scale-105">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div class="flex flex-col">
                <span class="text-sm font-bold text-gray-900 tracking-tight leading-none">
                    HR System
                </span>
                <span class="text-[10px] text-gray-400 font-medium tracking-normal mt-0.5">
                    Workspace
                </span>
            </div>
        </a>
    </div>

    {{-- Navigation Links (Visibility of System Status & Recognition over Recall) --}}
    <nav aria-label="Main Navigation" class="flex-1 overflow-y-auto py-3 px-3 space-y-0.5 custom-scrollbar">

        {{-- Dashboard Link --}}
        @php
            $isDashboard = request()->routeIs('dashboard');
        @endphp
        <a href="{{ route('dashboard') }}"
           @if($isDashboard) aria-current="page" @endif
           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
               {{ $isDashboard ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
            <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isDashboard ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
            <span>Dashboard</span>
        </a>

        {{-- Admin Only: People --}}
        @if($isAdmin)
            <div class="pt-4 pb-1 px-3">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                    People
                </span>
            </div>

            @php $isEmp = request()->routeIs('employees.*'); @endphp
            <a href="{{ route('employees.index') }}"
               @if($isEmp) aria-current="page" @endif
               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
                   {{ $isEmp ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
                <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isEmp ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
                </svg>
                <span>Employees</span>
            </a>

            @php $isUsers = request()->routeIs('users.*'); @endphp
            <a href="{{ route('users.index') }}"
               @if($isUsers) aria-current="page" @endif
               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
                   {{ $isUsers ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
                <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isUsers ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                </svg>
                <span>User Accounts</span>
            </a>

            @php $isDepts = request()->routeIs('departments.*'); @endphp
            <a href="{{ route('departments.index') }}"
               @if($isDepts) aria-current="page" @endif
               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
                   {{ $isDepts ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
                <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isDepts ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
                <span>Departments</span>
            </a>

            @php $isDesigs = request()->routeIs('designations.*'); @endphp
            <a href="{{ route('designations.index') }}"
               @if($isDesigs) aria-current="page" @endif
               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
                   {{ $isDesigs ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
                <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isDesigs ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.073a2.25 2.25 0 01-1.35 2.07A48.108 48.108 0 0112 21.75a48.108 48.108 0 01-6.9-.457 2.25 2.25 0 01-1.35-2.07V14.15M18.75 6.75a2.25 2.25 0 00-2.25-2.25H7.5A2.25 2.25 0 005.25 6.75v9.75a2.25 2.25 0 002.25 2.25h9a2.25 2.25 0 002.25-2.25V6.75zM12 12.75a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" />
                </svg>
                <span>Designations</span>
            </a>
        @endif

        {{-- Shared: Time & Leave --}}
        <div class="pt-4 pb-1 px-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                Time & Leave
            </span>
        </div>

        @php $isAtt = request()->routeIs('attendance.*'); @endphp
        <a href="{{ route('attendance.index') }}"
           @if($isAtt) aria-current="page" @endif
           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
               {{ $isAtt ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
            <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isAtt ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Attendance</span>
        </a>

        @php $isLeaves = request()->routeIs('leaves.*'); @endphp
        <a href="{{ route('leaves.index') }}"
           @if($isLeaves) aria-current="page" @endif
           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
               {{ $isLeaves ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
            <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isLeaves ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
            </svg>
            <span>Leaves</span>
        </a>

        @php $isHolidays = request()->routeIs('holidays.*'); @endphp
        <a href="{{ route('holidays.index') }}"
           @if($isHolidays) aria-current="page" @endif
           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
               {{ $isHolidays ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
            <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isHolidays ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-13.5-6h.008v.008h-.008V12.75z" />
            </svg>
            <span>Holidays</span>
        </a>

        {{-- Shared: Finance --}}
        <div class="pt-4 pb-1 px-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                Finance
            </span>
        </div>

        @php $isPayrolls = request()->routeIs('payrolls.*'); @endphp
        <a href="{{ route('payrolls.index') }}"
           @if($isPayrolls) aria-current="page" @endif
           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
               {{ $isPayrolls ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
            <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isPayrolls ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9.75h19.5m-16.5 3h3m-3 3h3m-3 3h3m6-6h3m-3 3h3m-3 3h3M3.75 4.5h16.5A1.5 1.5 0 0121.75 6v12a1.5 1.5 0 01-1.5 1.5H3.75A1.5 1.5 0 012.25 18V6a1.5 1.5 0 011.5-1.5z" />
            </svg>
            <span>Payroll</span>
        </a>

        {{-- Admin Only: Reports --}}
        @if($isAdmin)
            <div class="pt-4 pb-1 px-3">
                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                    Analytics
                </span>
            </div>

            @php $isReport = request()->routeIs('report.*'); @endphp
            <a href="{{ route('report.index') }}"
               @if($isReport) aria-current="page" @endif
               class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-150
                   {{ $isReport ? 'bg-gray-900 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/80' }}">
                <svg class="w-4 h-4 flex-shrink-0 transition-colors {{ $isReport ? 'text-white' : 'text-gray-400 group-hover:text-gray-700' }}"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7.5 14.25l3-3 3 3 5.25-6" />
                </svg>
                <span>Reports</span>
            </a>
        @endif

    </nav>

    {{-- User Profile + Sign Out --}}
    <div class="border-t border-gray-100 p-3 bg-gray-50/50">

        {{-- Profile Link --}}
        <a href="{{ route('admin.profile') }}"
           class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-white hover:shadow-xs border border-transparent hover:border-gray-200/60 transition-all duration-150 group">

            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-indigo-700 text-white flex items-center justify-center font-bold text-xs shadow-xs flex-shrink-0">
                {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
            </div>

            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-gray-900 truncate leading-tight group-hover:text-indigo-600 transition-colors">
                    {{ $user->name ?? 'User' }}
                </p>
                <p class="text-[10px] text-gray-500 truncate mt-0.5">
                    {{ $isAdmin ? 'Admin · View profile' : 'Employee · View profile' }}
                </p>
            </div>
        </a>

        {{-- Sign Out Action --}}
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit"
                    class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:text-red-600 hover:bg-red-50/70 transition-colors group focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-red-500 transition-colors" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                </svg>
                <span>Sign out</span>
            </button>
        </form>

    </div>

</aside>

{{-- Main Content Area --}}
<main id="main-content" class="flex-1 overflow-y-auto h-screen bg-gray-50/70 focus:outline-none" tabindex="-1">
    {{ $slot }}
</main>

</body>
</html>
