@if(session('success'))
    <div role="status" aria-live="polite"
         class="mb-5 flex items-center justify-between gap-3 p-3.5 bg-emerald-50/90 border border-emerald-200/80 text-emerald-800 text-xs font-medium rounded-xl shadow-xs transition-all animate-[fadeIn_0.15s_ease-out]">
        <div class="flex items-center gap-2.5">
            <div class="h-6 w-6 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button"
                onclick="this.closest('[role=status]').remove()"
                aria-label="Dismiss notification"
                class="p-1 text-emerald-600 hover:text-emerald-800 hover:bg-emerald-100/60 rounded-md transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif

@if(session('error'))
    <div role="alert" aria-live="assertive"
         class="mb-5 flex items-center justify-between gap-3 p-3.5 bg-rose-50/90 border border-rose-200/80 text-rose-800 text-xs font-medium rounded-xl shadow-xs transition-all animate-[fadeIn_0.15s_ease-out]">
        <div class="flex items-center gap-2.5">
            <div class="h-6 w-6 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                </svg>
            </div>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button"
                onclick="this.closest('[role=alert]').remove()"
                aria-label="Dismiss alert"
                class="p-1 text-rose-600 hover:text-rose-800 hover:bg-rose-100/60 rounded-md transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
