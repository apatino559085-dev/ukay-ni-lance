@extends('layouts.storefront')

@section('title', 'Create Account — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-10 md:gap-14">
            {{-- Register Column --}}
            <div>
                <h1 class="text-xl font-bold text-black mb-6">Register</h1>

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Full Name *
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            autocomplete="name"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Email address *
                        </label>
                        <input
                            id="email"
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
                        <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Password *
                        </label>
                        <div class="relative mt-1.5">
                            <input
                                id="password"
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
                        <label for="password_confirmation" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Confirm Password *
                        </label>
                        <input
                            id="password_confirmation"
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

            {{-- Login Column --}}
            <div>
                <h2 class="text-xl font-bold text-black mb-6">Login</h2>
                <p class="text-xs text-stone-600 mb-4">Already have an account? Sign in below.</p>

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
                            required
                            autocomplete="username"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                    </div>

                    <div>
                        <label for="login_password" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700">
                            Password *
                        </label>
                        <input
                            id="login_password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            class="mt-1.5 block w-full border border-stone-300 px-3 py-2.5 text-sm focus:border-black focus:ring-black"
                        />
                    </div>

                    <button
                        type="submit"
                        class="w-full border border-black text-black py-3 text-xs font-bold uppercase tracking-widest hover:bg-black hover:text-white transition"
                    >
                        Log In
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
