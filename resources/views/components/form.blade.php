@props(['title' => null, 'description' => null])

<div class="bg-white rounded-2xl shadow-xl border border-gray-200/70 p-8 sm:p-10 max-w-md w-full transition-all">

    @if($title)
        <h1 class="text-2xl font-bold text-gray-900 text-center tracking-tight leading-snug">
            {{ $title }}
        </h1>
    @endif

    @if($description)
        <p class="text-xs text-gray-500 text-center mt-1.5 leading-relaxed">
            {{ $description }}
        </p>
    @endif

    {{ $slot }}

</div>
