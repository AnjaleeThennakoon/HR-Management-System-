<x-layout title="Register - HR System">
    <main class="flex min-h-screen items-center justify-center bg-gray-50/60 px-4 py-8">
        <x-form title="Register an account" description="Start tracking today.">

        <form action="#" method="POST" class="mt-6 space-y-4">
            @csrf

            <x-form.field name="name" label="Name" placeholder="John Doe" required />
            <x-form.field name="email" label="Email" type="email" placeholder="you@company.com" required />
            <x-form.field name="password" label="Password" type="password" placeholder="••••••••" required />
            <x-form.field name="password_confirmation" label="Confirm Password" type="password" placeholder="••••••••" required />

            <button type="submit"
                    class="group relative flex w-full items-center justify-center gap-2 h-10 bg-gray-900 text-white text-xs font-semibold rounded-xl shadow-xs transition-all duration-150 hover:bg-gray-800 hover:shadow-md active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Create Account</span>
            </button>

        </form>

        <p class="text-center text-xs text-gray-600 mt-6">
            Already have an account?
            <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-800 font-semibold transition-colors">Log in</a>
        </p>

        <p class="text-center text-xs text-gray-500 mt-2.5">
            <a href="/" class="inline-flex items-center gap-1 hover:text-gray-900 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Back to Home</span>
            </a>
        </p>

        </x-form>
    </main>
</x-layout>
