<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk · {{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="flex min-h-screen bg-white">
            {{-- Form --}}
            <main class="flex w-full items-center justify-center px-6 py-12 lg:w-[48%]">
                <div class="w-full max-w-sm">
                    <div class="text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-base font-bold text-white" aria-hidden="true">
                            KP
                        </div>
                        <h1 class="mt-5 text-2xl font-bold text-gray-900">Masuk</h1>
                        <p class="mt-3 text-sm text-gray-500">Masuk untuk melihat katalog peralatan kantor</p>
                    </div>

                    <x-auth-session-status class="mt-6" :status="session('status')" />

                    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4"
                          x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-900">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                   @class([
                                       'mt-1.5 block w-full rounded-lg px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500',
                                       'border-gray-300' => ! $errors->has('email'),
                                       'border-red-400' => $errors->has('email'),
                                   ])>
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-900">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                   class="mt-1.5 block w-full rounded-lg border-gray-300 px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                            <input id="remember_me" name="remember" type="checkbox"
                                   class="h-3.5 w-3.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-sm text-gray-700">Ingat saya</span>
                        </label>

                        <button type="submit" :disabled="submitting"
                                class="flex w-full items-center justify-center rounded-lg bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">
                            <span x-text="submitting ? 'Memproses…' : 'Masuk'">Masuk</span>
                        </button>
                    </form>
                </div>
            </main>

            {{-- Ilustrasi (desktop) --}}
            <aside class="hidden flex-1 items-center justify-center rounded-l-[40px] bg-brand-400 px-10 lg:flex" aria-hidden="true">
                <div class="max-w-md text-center">
                    <div class="relative mx-auto h-64 w-64 rounded-full bg-white/20">
                        <div class="absolute left-10 top-16 h-32 w-44 rounded-xl bg-white p-6 shadow-sm">
                            <div class="h-3 w-24 rounded-full bg-brand-400"></div>
                            <div class="mt-5 h-3 w-32 rounded-full bg-brand-100"></div>
                        </div>
                        <div class="absolute left-40 top-36 h-20 w-20 rounded-2xl bg-amber-400 shadow-sm"></div>
                    </div>
                    <h2 class="mt-12 text-2xl font-bold leading-tight text-white">
                        Catat dan kelola peralatan kantor<br>dari satu aplikasi
                    </h2>
                    <p class="mt-3 text-base text-white/90">Kode, kategori, dan status setiap barang tersimpan rapi.</p>
                </div>
            </aside>
        </div>
    </body>
</html>
