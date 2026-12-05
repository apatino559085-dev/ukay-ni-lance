@extends('layouts.storefront')

@section('title', 'My Account — Log In & Register')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <x-auth-session-status class="mb-6" :status="session('status')" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-10 md:gap-14">
            {{-- Login Column --}}
            <div>
                <h1 class="text-xl font-bold text-black mb-6">Login</h1>

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="login_email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Email address *
                        </label>
                        <input
                            id="login_email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <div x-data="{ show: false }">
                        <label for="login_password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Password *
                        </label>
                        <div class="relative mt-1.5">
                            <input
                                id="login_password"
                                :type="show ? 'text' : 'password'"
                                name="password"
                                required
                                autocomplete="current-password"
                                class="block w-full border border-stone-300 px-3 py-2.5 pr-10 text-sm focus:border-black focus:ring-black"
                            />
                            <button
                                type="button"
                                @click="show = !show"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-500 hover:text-black"
                                aria-label="Toggle password visibility"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                    </div>

                    <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                        <input id="remember_me" type="checkbox" name="remember" class="border-stone-300 text-black focus:ring-black">
                        <span class="text-[11px] uppercase tracking-wider text-stone-700">Remember me</span>
                    </label>

                    <button
                        type="submit"
                        class="w-full bg-black text-white py-3 text-xs font-bold uppercase tracking-widest hover:bg-stone-800 transition"
                    >
                        Log In
                    </button>

                    @if (Route::has('password.request'))
                        <div class="pt-1">
                            <a href="{{ route('password.request') }}" class="text-[11px] uppercase tracking-wider text-stone-600 hover:text-black underline">
                                Lost your password?
                            </a>
                        </div>
                    @endif
                </form>
            </div>

            {{-- Register Column --}}
            <div>
                <h2 class="text-xl font-bold text-black mb-6">Register</h2>

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="register_name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Full Name *
                        </label>
                        <input
                            id="register_name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autocomplete="name"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="register_email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Email address *
                        </label>
                        <input
                            id="register_email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="username"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                    </div>

                    <div x-data="{ showReg: false }">
                        <label for="register_password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Password *
                        </label>
                        <div class="relative mt-1.5">
                            <input
                                id="register_password"
                                :type="showReg ? 'text' : 'password'"
                                name="password"
                                required
                                autocomplete="new-password"
                                class="block w-full border border-stone-300 px-3 py-2.5 pr-10 text-sm focus:border-black focus:ring-black"
                            />
                            <button
                                type="button"
                                @click="showReg = !showReg"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-500 hover:text-black"
                                aria-label="Toggle password visibility"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="register_password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Confirm Password *
                        </label>
                        <input
                            id="register_password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
                    </div>

                    <button
                        type="submit"
                        class="w-full bg-black text-white py-3 text-xs font-bold uppercase tracking-widest hover:bg-stone-800 transition"
                    >
                        Register
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
