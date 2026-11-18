<x-layout title="Login - HR System">
    <main class="flex min-h-screen items-center justify-center bg-gray-50/60 px-4 py-8">
        <x-form title="Log in to your account" description="Welcome back! Please enter your details.">

        <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
            @csrf

            <x-form.field name="email" label="Username or Email" type="text" placeholder="Enter username or email" autofocus required />
            <x-form.field name="password" label="Password" type="password" placeholder="••••••••" required />

            <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 text-gray-600 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900 focus:ring-offset-0">
                    <span>Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-indigo-600 hover:text-indigo-800 font-semibold transition-colors">
                    Forgot password?
                </a>
            </div>

            <button type="submit"
                    class="group relative flex w-full items-center justify-center gap-2 h-10 bg-gray-900 text-white text-xs font-semibold rounded-xl shadow-xs transition-all duration-150 hover:bg-gray-800 hover:shadow-md active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 focus-visible:ring-offset-2 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span>Log in</span>
            </button>

        </form>

        <div class="relative mt-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-200/80"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="bg-white px-3 text-gray-400 font-medium">or</span>
            </div>
        </div>

        <p class="text-center text-xs text-gray-600 mt-5">
            Don't have an account?
            <a href="{{ route('register') }}" class="text-indigo-600 hover:text-indigo-800 font-semibold transition-colors">Register</a>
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
