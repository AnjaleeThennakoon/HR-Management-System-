@props(['title', 'description'])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 pb-5 border-b border-gray-200/80">
    <div class="flex items-center gap-3.5">
        @isset($icon)
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 border border-indigo-100/80 text-indigo-600 flex-shrink-0 shadow-xs">
                {{ $icon }}
            </div>
        @endisset
        <div>
            <h1 class="text-xl font-bold text-gray-900 tracking-tight leading-snug">{{ $title }}</h1>
            @if(isset($description) && $description)
                <p class="text-xs text-gray-500 mt-0.5">{{ $description }}</p>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="flex items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
