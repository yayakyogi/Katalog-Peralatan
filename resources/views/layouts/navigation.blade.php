<nav x-data="{ sidebarOpen: false }" class="print:hidden" aria-label="Navigasi utama">
    <header class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6">
        <div class="flex items-center gap-3">
            <button type="button"
                    @click="sidebarOpen = true"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500 lg:hidden"
                    aria-label="Buka navigasi"
                    :aria-expanded="sidebarOpen">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <a href="{{ route('equipment.index') }}" class="text-[15px] font-semibold text-gray-900">
                {{ config('app.name') }}
            </a>
        </div>

        <x-dropdown align="right" width="56">
            <x-slot name="trigger">
                <button type="button"
                        class="inline-flex items-center gap-2 rounded-full focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                        aria-label="Menu profil">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </span>
                    <span class="hidden text-sm font-medium text-gray-700 sm:block">{{ Auth::user()->name }}</span>
                    <svg class="hidden h-4 w-4 text-gray-400 sm:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="border-b border-gray-100 px-4 py-3">
                    <p class="truncate text-sm font-medium text-gray-900">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-gray-500">{{ Auth::user()->email }}</p>
                </div>

                <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                        Keluar
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </header>

    <div x-show="sidebarOpen"
         x-transition.opacity
         x-cloak
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-gray-900/30 lg:hidden"
         aria-hidden="true"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-200 bg-white transition-transform duration-200 lg:top-16 lg:z-30 lg:translate-x-0">
        <div class="flex-1 overflow-y-auto px-3 py-5">
            <div class="flex flex-col gap-1">
                <a href="{{ route('equipment.index') }}"
                   @click="sidebarOpen = false"
                   class="{{ request()->routeIs('equipment.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    Peralatan
                </a>

                @if (Auth::user()->isAdmin())
                    <a href="{{ route('categories.index') }}"
                       @click="sidebarOpen = false"
                       class="{{ request()->routeIs('categories.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25A2.25 2.25 0 018.25 10.5H6A2.25 2.25 0 013.75 8.25V6zm10.5 0A2.25 2.25 0 0116.5 3.75H18.75A2.25 2.25 0 0121 6v2.25a2.25 2.25 0 01-2.25 2.25H16.5a2.25 2.25 0 01-2.25-2.25V6zm-10.5 10.5A2.25 2.25 0 016 14.25h2.25A2.25 2.25 0 0110.5 16.5v2.25A2.25 2.25 0 018.25 21H6A2.25 2.25 0 013.75 18.75v-2.25zm10.5 0A2.25 2.25 0 0116.5 14.25h2.25A2.25 2.25 0 0121 16.5v2.25A2.25 2.25 0 0118.75 21H16.5a2.25 2.25 0 01-2.25-2.25v-2.25z" />
                        </svg>
                        Kategori
                    </a>

                    <a href="{{ route('departments.index') }}"
                       @click="sidebarOpen = false"
                       class="{{ request()->routeIs('departments.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 21V5.25A2.25 2.25 0 016 3h12a2.25 2.25 0 012.25 2.25V21M9 21v-4.5h6V21M7.5 7.5h1.125m3.75 0h1.125m-6 3.75h1.125m3.75 0h1.125" />
                        </svg>
                        Departemen
                    </a>

                    <a href="{{ route('locations.index') }}"
                       @click="sidebarOpen = false"
                       class="{{ request()->routeIs('locations.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm6 0c0 5.25-9 11.25-9 11.25S3 15.75 3 10.5a9 9 0 1118 0z" />
                        </svg>
                        Lokasi
                    </a>

                    <a href="{{ route('users.departments.index') }}"
                       @click="sidebarOpen = false"
                       class="{{ request()->routeIs('users.department*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.125A6.375 6.375 0 008.625 12.75H5.625A2.625 2.625 0 003 15.375v3.75M12.75 7.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm4.5 3.375a2.625 2.625 0 100-5.25m3 13.875v-2.625A3.375 3.375 0 0017.25 13.125h-1.125" />
                        </svg>
                        Departemen Pengguna
                    </a>
                @endif
            </div>
        </div>
    </aside>
</nav>
