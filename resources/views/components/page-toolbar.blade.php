@props(['filterFunction', 'placeholder', 'addLabel' => null])

<div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-5">
    <div class="relative flex-1 max-w-sm">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-4 w-4 text-gray-400" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
        </div>
        <input type="text" id="searchInput" onkeyup="{{ $filterFunction }}" placeholder="{{ $placeholder }}"
               aria-label="{{ $placeholder }}"
               class="w-full pl-9 pr-3.5 py-2 text-xs border border-gray-200 bg-gray-50/60 focus:bg-white text-gray-900 placeholder:text-gray-400 rounded-lg shadow-2xs focus:outline-none focus:border-gray-900 focus:ring-2 focus:ring-gray-900/10 transition-all duration-150">
    </div>

    <div class="flex items-center gap-2">
        {{ $slot ?? '' }}

        @if($addLabel)
            <button type="button" onclick="openAddModal()"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-gray-900 text-white text-xs font-semibold rounded-lg shadow-xs hover:bg-gray-800 hover:shadow-sm active:scale-95 transition-all duration-150 whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                <span>{{ $addLabel }}</span>
            </button>
        @endif
    </div>
</div>
