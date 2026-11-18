<x-app-layout title="Designations - HR System">
    <div class="p-6 sm:p-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-white border border-gray-200/80 rounded-2xl p-6 sm:p-8 shadow-xs">

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 border-b border-gray-200/80 pb-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 border border-indigo-100/80 text-indigo-600 flex-shrink-0 shadow-xs">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M20.25 14.15v4.073a2.25 2.25 0 01-1.35 2.07A48.108 48.108 0 0112 21.75a48.108 48.108 0 01-6.9-.457 2.25 2.25 0 01-1.35-2.07V14.15M18.75 6.75a2.25 2.25 0 00-2.25-2.25H7.5A2.25 2.25 0 005.25 6.75v9.75a2.25 2.25 0 002.25 2.25h9a2.25 2.25 0 002.25-2.25V6.75zM12 12.75a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 tracking-tight leading-snug">Designations</h1>
                    <p class="mt-0.5 text-xs text-gray-500">Manage your organization's designations & job levels</p>
                </div>
            </div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold self-start sm:self-auto border border-gray-200/60">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                <span>{{ $designations->total() }} designations</span>
            </div>
        </div>

        <x-alert.success />

        {{-- Error Messages --}}
        @if($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-xs text-rose-800">
                <p class="font-bold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    Please correct the following errors and try again:
                </p>
                <ul class="mt-2 list-inside list-disc space-y-0.5 text-[11px] text-rose-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Toolbar: Search + Add Button --}}
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-sm">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-4 w-4 text-gray-400" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                </div>
                <input type="search" id="searchInput" oninput="filterDesignations()" placeholder="Search designations..."
                       aria-label="Search designations"
                       class="w-full pl-9 pr-3.5 py-2 text-xs border border-gray-200 bg-gray-50/60 focus:bg-white text-gray-900 placeholder:text-gray-400 rounded-lg shadow-2xs focus:outline-none focus:border-gray-900 focus:ring-2 focus:ring-gray-900/10 transition-all duration-150">
            </div>

            <button onclick="openAddModal()"
                    type="button" class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-lg bg-gray-900 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-gray-800 active:scale-95 transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                <span>Add Designation</span>
            </button>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200/80">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="bg-gray-50/80 text-gray-500 text-[11px] uppercase tracking-wider border-b border-gray-200/80">
                    <th scope="col" class="py-3 px-4 font-bold w-16">#</th>
                    <th scope="col" class="py-3 px-4 font-bold">Designation</th>
                    <th scope="col" class="py-3 px-4 font-bold">Reports to</th>
                    <th scope="col" class="py-3 px-4 font-bold w-24">Level</th>
                    <th scope="col" class="py-3 px-4 font-bold text-right w-36">Actions</th>
                </tr>
                </thead>
                <tbody id="designationsTable" class="divide-y divide-gray-100">
                @forelse($designations as $designation)
                    <tr class="desig-row hover:bg-gray-50/70 transition-colors">
                        <td class="py-3.5 px-4 text-gray-400 font-medium">{{ $designation->id }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-50 border border-indigo-100/70 text-[11px] font-bold text-indigo-700">
                                    {{ strtoupper(substr($designation->name, 0, 2)) }}
                                </div>
                                <span class="desig-name font-semibold text-gray-900">{{ $designation->name }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="desig-upper inline-flex items-center rounded-full bg-gray-100 border border-gray-200/60 px-2.5 py-0.5 text-[11px] font-medium text-gray-700">
                                {{ $designation->upperLevel->name ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="desig-level inline-flex items-center rounded-full bg-indigo-50 border border-indigo-100/80 px-2 py-0.5 text-[11px] font-bold text-indigo-700">
                                L{{ $designation->level }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                <x-Form.editbutton :arguments="[$designation->id, $designation->name, $designation->upper_level]" />
                                <x-Form.deletebutton
                                    :action="route('designations.destroy', $designation->id)"
                                    confirmation-message="Are you sure you want to delete this designation?"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M20.25 14.15v4.073a2.25 2.25 0 01-1.35 2.07A48.108 48.108 0 0112 21.75a48.108 48.108 0 01-6.9-.457 2.25 2.25 0 01-1.35-2.07V14.15M18.75 6.75a2.25 2.25 0 00-2.25-2.25H7.5A2.25 2.25 0 005.25 6.75v9.75a2.25 2.25 0 002.25 2.25h9a2.25 2.25 0 002.25-2.25V6.75zM12 12.75a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-gray-700">No designations yet</p>
                                <p class="text-[11px] text-gray-500">Click "Add Designation" to create your first one.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $designations->links() }}</div>

        <div id="noResults" class="hidden py-10 text-center" role="status" aria-live="polite">
            <div class="flex flex-col items-center gap-1.5 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <p class="text-xs font-semibold text-gray-700">No designations match your search</p>
                <p class="text-[11px] text-gray-400">Try searching with a different designation or reporting level.</p>
            </div>
        </div>

        </div>
    </div>

    @include('Designation.partials.designation-modal')

</x-app-layout>
