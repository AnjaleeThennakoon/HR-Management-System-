@props(['id', 'title'])

<div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50/40">
    <h3 id="{{ $id }}-title" class="text-base font-bold text-gray-900 tracking-tight">
        {{ $title }}
    </h3>
    <button type="button"
            onclick="document.getElementById('{{ $id }}').classList.add('hidden')"
            class="p-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 transition-colors"
            aria-label="Close modal">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</div>
