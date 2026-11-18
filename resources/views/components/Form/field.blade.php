@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $baseInputClass = 'w-full rounded-lg px-3 py-2 text-xs transition-all duration-150 placeholder:text-gray-400 focus:outline-none shadow-2xs ' .
        ($hasError
            ? 'border border-rose-300 bg-rose-50/20 text-rose-900 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20'
            : 'border border-gray-200 bg-white text-gray-900 focus:border-gray-900 focus:ring-2 focus:ring-gray-900/10');
@endphp

<div>
    <label for="{{ $inputId }}"
           class="block text-xs font-semibold text-gray-700 mb-1.5">
        {{ $label }}
        @if($required)
            <span class="text-rose-500 ml-0.5" title="Required field">*</span>
        @endif
    </label>

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $inputId }}"
        value="{{ old($name) }}"
        @if($hasError) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
        {{ $attributes->merge(['class' => $baseInputClass]) }}
    >

    @error($name)
    <p id="{{ $inputId }}-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-xs text-rose-600" dusk="{{ $name }}-error">
        <svg class="h-3.5 w-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <span>{{ $message }}</span>
    </p>
    @enderror
</div>
