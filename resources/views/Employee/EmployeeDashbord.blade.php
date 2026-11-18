<x-app-layout title="Employees - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">

        <x-page-header title="Employees" description="Manage and view your organization's employees">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-600" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
            </x-slot:icon>
        </x-page-header>

        <x-alert.success />

        <x-page-toolbar filter-function="filterEmployees()" placeholder="Search employees..."
                        add-label="Add Employee" />

        {{-- Table --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200/80">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="bg-gray-50/80 text-gray-500 text-[11px] uppercase tracking-wider border-b border-gray-200/80">
                    <th scope="col" class="py-3 px-4 font-bold">#</th>
                    <th scope="col" class="py-3 px-4 font-bold whitespace-nowrap">Employee ID</th>
                    <th scope="col" class="py-3 px-4 font-bold">Name</th>
                    <th scope="col" class="py-3 px-4 font-bold">Department</th>
                    <th scope="col" class="py-3 px-4 font-bold">Designation</th>
                    <th scope="col" class="py-3 px-4 font-bold whitespace-nowrap">Phone</th>
                    <th scope="col" class="py-3 px-4 font-bold whitespace-nowrap">Date of Birth</th>
                    <th scope="col" class="py-3 px-4 font-bold">NIC</th>
                    <th scope="col" class="py-3 px-4 font-bold">Gender</th>
                    <th scope="col" class="py-3 px-4 font-bold">Salary</th>
                    <th scope="col" class="py-3 px-4 font-bold whitespace-nowrap">Shift in</th>
                    <th scope="col" class="py-3 px-4 font-bold whitespace-nowrap">Shift out</th>
                    <th scope="col" class="py-3 px-4 font-bold text-right">Actions</th>
                </tr>
                </thead>
                <tbody id="employeesTable" class="divide-y divide-gray-100">
                @forelse($employees as $emp)
                    <tr class="emp-row hover:bg-gray-50/70 transition-colors">
                        <td class="py-3.5 px-4 text-gray-400 font-medium">{{ $emp->id }}</td>
                        <td class="py-3.5 px-4 font-mono text-[11px] text-gray-600 font-semibold">{{ $emp->employee_id }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 border border-indigo-100/70 text-indigo-700 font-bold text-[11px] shrink-0">
                                    {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) }}
                                </div>
                                <span class="emp-name text-gray-900 font-semibold">{{ $emp->first_name }} {{ $emp->last_name }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="emp-department inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                {{ $emp->department->name ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="emp-designation inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">
                                {{ $emp->designation->name ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">{{ $emp->phone }}</td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">{{ $emp->date_of_birth ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">{{ $emp->nic ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-gray-600 capitalize">{{ $emp->gender ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-gray-700 font-medium whitespace-nowrap">{{ $emp->salary ? number_format((float)$emp->salary, 2) : '-' }}</td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">{{ $emp->shift_in ?? '-' }}</td>
                        <td class="py-3.5 px-4 text-gray-600 whitespace-nowrap">{{ $emp->shift_out ?? '-' }}</td>

                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                <x-Form.editbutton
                                    :arguments="[$emp->id, $emp, $emp->department_id, $emp->designation_id]"/>
                                <x-Form.deletebutton
                                    :action="route('employees.destroy', $emp->id)"
                                    confirmation-message="Are you sure you want to delete this employee?"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-gray-700">No employees yet</p>
                                <p class="text-[11px] text-gray-500">Click "Add Employee" to create your first employee record.</p>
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
                <p class="text-xs font-semibold text-gray-700">No employees match your search</p>
                <p class="text-[11px] text-gray-400">Try searching with a different name, department, or designation.</p>
            </div>
        </div>

        </div>
    </div>

    @include('Employee.partials.employee-modal')

</x-app-layout>
