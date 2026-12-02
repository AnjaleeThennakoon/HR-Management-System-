@props(['name'])

@error($name)
<p role="alert" class="flex items-center gap-1.5 text-xs text-rose-600 mt-1.5 font-medium" dusk="{{ $name }}-error">
    <svg class="h-3.5 w-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
    </svg>
    <span>{{ $message }}</span>
</p>
@enderror
