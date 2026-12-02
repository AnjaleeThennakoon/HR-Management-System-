@props(['id', 'title' => '', 'maxWidth' => 'md'])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
        default => 'max-w-md',
    };
@endphp

<div id="{{ $id }}"
     onclick="if(event.target === this) { this.classList.add('hidden'); this.setAttribute('aria-hidden', 'true'); }"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs overflow-y-auto transition-opacity"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     aria-labelledby="{{ $id }}-title">
    <div class="bg-white rounded-2xl shadow-2xl ring-1 ring-black/5 w-full {{ $maxWidthClass }} flex flex-col animate-[fadeIn_0.15s_ease-out] my-auto border border-gray-100 overflow-hidden"
         onclick="event.stopPropagation()">

        <x-modal.header :id="$id" :title="$title" />

        {{-- Body --}}
        <div class="p-6 overflow-y-auto flex-1 text-sm text-gray-700">
            {{ $slot }}
        </div>

        @isset($footer)
            <x-modal.footer>{{ $footer }}</x-modal.footer>
        @endisset
    </div>
</div>
