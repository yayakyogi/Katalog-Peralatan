<nav class="border-b border-gray-200 bg-white">
    <div class="mx-auto flex h-14 max-w-7xl items-center justify-between px-4 sm:px-8">
        <a href="{{ route('equipment.index') }}" class="text-[15px] font-semibold text-gray-900 hover:text-brand-700">
            {{ config('app.name') }}
        </a>

        <div class="flex items-center gap-4">
            @if (Auth::user()->isAdmin())
                <a href="{{ route('categories.index') }}"
                   class="text-sm font-medium text-gray-600 transition hover:text-brand-700">
                    Kategori
                </a>
            @endif

            <x-dropdown align="right" width="56">
                <x-slot name="trigger">
                    <button type="button" class="inline-flex items-center gap-1 rounded-md px-2 py-1.5 text-sm text-gray-600 transition hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        {{ Auth::user()->role->label() }}
                        <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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
        </div>
    </div>
</nav>
