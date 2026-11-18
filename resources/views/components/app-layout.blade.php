@props(['title' => 'HR System'])

@php
    $user = auth()->user();
    $isAdmin = $user && $user->hasApplicationRole('admin');
@endphp

    <!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }}</title>

    <script src="https://cdn.tailwindcss.com"></script>

    @vite('resources/js/app.js')
</head>

<body class="bg-gray-50 h-screen overflow-hidden flex">

{{-- Sidebar --}}
<aside class="w-56 bg-white border-r border-gray-200 flex flex-col h-screen flex-shrink-0">

    {{-- Logo --}}
    <div class="px-5 py-5 border-b border-gray-100">
        <div class="flex items-center gap-2.5">

            <div class="w-7 h-7 bg-gray-900 rounded-md flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>

            <span class="text-sm font-bold text-gray-900 tracking-tight">
                    HR System
                </span>

        </div>
    </div>


    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto py-4 px-3">

        {{-- Dashboard: Admin + Employee --}}
        <a href="{{ route('dashboard') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
               {{ request()->routeIs('dashboard') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">

            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                 stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/>
            </svg>

            Dashboard
        </a>

        @if($isAdmin)

            <div class="mt-4 mb-1 px-3">
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
                        People
                    </span>
            </div>

            <a href="{{ route('employees.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('employees.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Employees
            </a>

            <a href="{{ route('users.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('users.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                User Accounts
            </a>

            <a href="{{ route('departments.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('departments.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Departments
            </a>

            <a href="{{ route('designations.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('designations.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Designations
            </a>

        @endif


        <div class="mt-4 mb-1 px-3">
                <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
                    Time & Leave
                </span>
        </div>

        <a href="{{ route('attendance.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
               {{ request()->routeIs('attendance.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
            Attendance
        </a>

        <a href="{{ route('leaves.index') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
               {{ request()->routeIs('leaves.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
            Leaves
        </a>



            <a href="{{ route('holidays.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('holidays.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Holidays
            </a>


            {{-- Finance --}}
            <div class="mt-4 mb-1 px-3">
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
                        Finance
                    </span>
            </div>

            <a href="{{ route('payrolls.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('payrolls.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Payroll
            </a>

        @if($isAdmin)
            {{-- Reports --}}
            <div class="mt-4 mb-1 px-3">
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">
                        Analytics
                    </span>
            </div>

            <a href="{{ route('report.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-md mb-1 text-sm font-medium
                   {{ request()->routeIs('report.*') ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                Reports
            </a>

        @endif

    </nav>


    <div class="border-t border-gray-200 p-3">

        {{-- Profile --}}
        <a href="{{ $isAdmin ? route('admin.profile') : (Illuminate\Support\Facades\Route::has('employee.profile') ? route('employee.profile') : route('dashboard')) }}"
           class="flex items-center gap-2.5 px-2 py-2 mb-1 rounded-md hover:bg-gray-100">

            <div class="w-7 h-7 bg-gray-200 rounded-full flex items-center justify-center">
                    <span class="text-xs font-bold text-gray-700">
                        {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                    </span>
            </div>

            <div class="min-w-0 flex-1">

                <p class="text-xs font-semibold text-gray-900 truncate">
                    {{ $user->name ?? 'User' }}
                </p>

                <p class="text-[10px] text-gray-500 truncate">
                    {{ $isAdmin ? 'Admin · View profile' : 'Employee · View profile' }}
                </p>

            </div>

        </a>


        {{-- Logout --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                    class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900">

                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                </svg>

                Sign out

            </button>

        </form>

    </div>

</aside>


{{-- Main Content --}}
<main class="flex-1 overflow-y-auto h-screen bg-gray-50">
    {{ $slot }}
</main>

</body>
</html>
