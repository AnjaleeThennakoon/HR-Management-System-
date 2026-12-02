<x-app-layout title="Departments - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">

        <x-page-header title="Departments" description="Manage and organize your organization's departments">
            <x-slot:icon>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-600" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21"/>
                </svg>
            </x-slot:icon>
        </x-page-header>

        <x-alert.success />

        <x-page-toolbar filter-function="filterDepartments()" placeholder="Search departments..."
                        add-label="Add Department" />

        {{-- Table --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200/80">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="bg-gray-50/80 text-gray-500 text-[11px] uppercase tracking-wider border-b border-gray-200/80">
                    <th scope="col" class="py-3 px-4 font-bold w-16">#</th>
                    <th scope="col" class="py-3 px-4 font-bold">Department Name</th>
                    <th scope="col" class="py-3 px-4 font-bold text-right w-36">Actions</th>
                </tr>
                </thead>
                <tbody id="departmentsTable" class="divide-y divide-gray-100">
                @forelse($departments as $dept)
                    <tr class="dept-row hover:bg-gray-50/70 transition-colors">
                        <td class="py-3.5 px-4 text-gray-400 font-medium">{{ $dept['id'] }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 border border-indigo-100/70 text-indigo-700 font-bold text-[11px] flex-shrink-0">
                                    {{ strtoupper(substr($dept['name'], 0, 2)) }}
                                </div>
                                <span class="dept-name text-gray-900 font-semibold">{{ $dept['name'] }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                <x-Form.editbutton :arguments="[$dept['id'], $dept['name']]" />
                                <x-Form.deletebutton
                                    :action="route('departments.destroy', $dept['id'])"
                                    confirmation-message="Are you sure you want to delete this department?"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-gray-700">No departments yet</p>
                                <p class="text-[11px] text-gray-500">Click "Add Department" to create your first department.</p>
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
                <p class="text-xs font-semibold text-gray-700">No departments match your search</p>
                <p class="text-[11px] text-gray-400">Try searching with a different keyword.</p>
            </div>
        </div>

        </div>
    </div>

    @include('Department.partials.department-modal')

</x-app-layout>
