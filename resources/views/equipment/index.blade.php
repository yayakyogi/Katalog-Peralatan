@php
    $canManage = auth()->user()->can('create', App\Models\Equipment::class);
@endphp

<x-app-layout>
    {{-- Data diambil dari GET /api/equipment oleh resources/js/equipment-list.js --}}
    <div
        x-data="equipmentList({
            endpoint: @js(route('api.equipment.index')),
            editUrl: @js(route('equipment.edit', ['equipment' => '__ID__'])),
            destroyUrl: @js(route('equipment.destroy', ['equipment' => '__ID__'])),
        })"
        class="px-4 py-8 sm:px-8"
    >
        {{-- Judul --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Katalog Peralatan</h1>
                <p class="mt-0.5 min-h-5 text-sm text-gray-500" x-text="summary"></p>
            </div>

            @if ($canManage)
                <a href="{{ route('equipment.create') }}"
                   class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    Tambah peralatan
                </a>
            @endif
        </div>

        <div class="mt-6">
            <x-flash />
        </div>

        {{-- Pencarian + filter kategori --}}
        <div x-show="status === 'ready' && items.length > 0" x-cloak
             class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1 space-y-4">
                <div class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 lg:pb-0">
                    <div class="inline-flex gap-1 rounded-xl border border-gray-200 bg-white p-1" role="tablist" aria-label="Filter kategori">
                        <template x-for="category in ['Semua', ...categories]" :key="category">
                            <button type="button" role="tab"
                                    @click="activeCategory = category"
                                    :aria-selected="activeCategory === category"
                                    :class="activeCategory === category ? 'bg-brand-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                                    class="whitespace-nowrap rounded-lg px-4 py-1.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                    x-text="category"></button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="filter-location" class="mb-1 block text-xs font-medium text-gray-600">Lokasi</label>
                        <select id="filter-location" x-model="activeLocationId"
                                class="block w-full rounded-lg border-gray-200 bg-white text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Semua lokasi</option>
                            <template x-for="location in locations" :key="location.id">
                                <option :value="String(location.id)" x-text="location.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="filter-department" class="mb-1 block text-xs font-medium text-gray-600">Departemen</label>
                        <select id="filter-department" x-model="activeDepartmentId"
                                class="block w-full rounded-lg border-gray-200 bg-white text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Semua departemen</option>
                            <template x-for="department in departments" :key="department.id">
                                <option :value="String(department.id)" x-text="department.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="filter-responsible-user" class="mb-1 block text-xs font-medium text-gray-600">Penanggung jawab</label>
                        <select id="filter-responsible-user" x-model="activeResponsibleUserId"
                                class="block w-full rounded-lg border-gray-200 bg-white text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Semua penanggung jawab</option>
                            <template x-for="user in responsibleUsers" :key="user.id">
                                <option :value="String(user.id)" x-text="user.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label for="filter-status" class="mb-1 block text-xs font-medium text-gray-600">Status</label>
                        <select id="filter-status" x-model="activeStatus"
                                class="block w-full rounded-lg border-gray-200 bg-white text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Semua status</option>
                            <template x-for="statusOption in statuses" :key="statusOption.value">
                                <option :value="statusOption.value" x-text="statusOption.label"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            <div class="relative w-full shrink-0 lg:w-80" role="search">
                <label for="equipment-search" class="sr-only">Cari peralatan</label>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                </svg>
                {{-- Debounce 300 ms: filter & URL baru diperbarui setelah pengguna berhenti mengetik. --}}
                <input id="equipment-search" type="search" x-model.debounce.300ms="search" autocomplete="off"
                       placeholder="Cari nama, kode, kategori, lokasi, departemen, penanggung jawab, atau status…"
                       @keydown.escape="search = ''"
                       class="block w-full rounded-xl border-gray-200 bg-white py-2.5 pl-9 pr-9 text-sm placeholder:text-gray-400 focus:border-brand-500 focus:ring-brand-500 [&::-webkit-search-cancel-button]:hidden">
                <button type="button" x-show="search" x-cloak @click="search = ''; $el.previousElementSibling.focus()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-gray-400 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        aria-label="Hapus pencarian">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Tidak ada hasil pencarian/filter --}}
        <div x-show="status === 'ready' && items.length > 0 && filteredItems.length === 0" x-cloak
             role="status" aria-live="polite"
             class="mt-6 flex flex-col items-center rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
            </div>
            <h2 class="mt-4 text-base font-semibold text-gray-900">Tidak ada peralatan yang cocok</h2>
            <p class="mt-1 max-w-md text-sm text-gray-500">
                <template x-if="search.trim()">
                    <span>Tidak ditemukan hasil untuk "<span class="font-medium text-gray-700" x-text="search.trim()"></span>"<span x-show="activeCategory !== 'Semua'"> di kategori <span class="font-medium text-gray-700" x-text="activeCategory"></span></span>.</span>
                </template>
                <template x-if="!search.trim()">
                    <span>Coba ubah pencarian atau filter.</span>
                </template>
            </p>
            <button type="button" @click="resetFilters()"
                    class="mt-6 inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
                Reset pencarian
            </button>
        </div>

        {{-- Loading --}}
        <div x-show="status === 'loading'" role="status" aria-live="polite" class="mt-6">
            <span class="sr-only">Memuat data peralatan…</span>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" aria-hidden="true">
                <template x-for="i in 8" :key="i">
                    <div class="animate-pulse rounded-2xl border border-gray-200 bg-white p-3">
                        <div class="h-36 rounded-xl bg-gray-100"></div>
                        <div class="mt-4 h-4 w-3/4 rounded bg-gray-200"></div>
                        <div class="mt-2 h-3 w-1/2 rounded bg-gray-100"></div>
                        <div class="mt-4 h-5 w-16 rounded-full bg-gray-100"></div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Gagal memuat --}}
        <div x-show="status === 'error'" x-cloak role="alert"
             class="mt-6 flex flex-col items-center rounded-2xl border border-gray-200 bg-white px-6 py-16 text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
            <h2 class="mt-4 text-base font-semibold text-gray-900">Gagal memuat data</h2>
            <p class="mt-1 max-w-md text-sm text-gray-500" x-text="errorMessage"></p>
            <button type="button" @click="load()"
                    class="mt-6 inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                Coba lagi
            </button>
        </div>

        {{-- Data kosong --}}
        <div x-show="status === 'ready' && items.length === 0" x-cloak
             class="mt-6 flex flex-col items-center rounded-2xl border border-gray-200 bg-white px-6 py-16 text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
            </div>
            <h2 class="mt-4 text-base font-semibold text-gray-900">Belum ada peralatan</h2>
            <p class="mt-1 text-sm text-gray-500">
                @if ($canManage)
                    Data peralatan masih kosong. Mulai dengan menambahkan peralatan pertama.
                @else
                    Data peralatan masih kosong. Hubungi admin untuk menambahkan data.
                @endif
            </p>
            @if ($canManage)
                <a href="{{ route('equipment.create') }}"
                   class="mt-6 inline-flex items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    Tambah peralatan
                </a>
            @endif
        </div>

        {{-- Grid kartu --}}
        <ul x-show="status === 'ready' && filteredItems.length > 0" x-cloak
            class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <template x-for="item in filteredItems" :key="item.id">
                <li class="flex flex-col rounded-2xl border border-gray-200 bg-white p-3 transition hover:shadow-sm">
                    <div class="flex h-36 items-center justify-center overflow-hidden rounded-xl bg-brand-100">
                        <template x-if="item.image_url">
                            <img :src="item.image_url" :alt="item.name" loading="lazy" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!item.image_url">
                            <span class="text-3xl font-bold text-brand-700" aria-hidden="true" x-text="initials(item.category.name)"></span>
                        </template>
                    </div>

                    <h2 class="mt-3 truncate text-[15px] font-medium text-gray-900" x-text="item.name" :title="item.name"></h2>
                    <p class="mt-1 truncate text-sm text-gray-500" x-text="`${item.code} | ${item.category.name}`"></p>

                    <div class="mt-2.5 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                              :class="statusClass(item.status)"
                              x-text="item.status_label"></span>

                        @if ($canManage)
                            {{-- Hanya untuk admin; aksi tetap diproteksi Policy di backend. --}}
                            <div class="flex items-center gap-3 text-sm font-semibold">
                                <a :href="editUrlFor(item)" class="rounded text-brand-700 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    Ubah<span class="sr-only" x-text="' ' + item.name"></span>
                                </a>
                                <button type="button" @click="confirmDelete(item)" class="rounded text-red-600 hover:text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                    Hapus<span class="sr-only" x-text="' ' + item.name"></span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-col gap-1 text-xs text-gray-500">
                        <p x-text="item.location?.name ? `Lokasi: ${item.location.name}` : 'Lokasi belum ditentukan'"></p>
                        <p x-text="item.department?.name ? `Departemen: ${item.department.name}` : 'Departemen belum ditentukan'"></p>
                        <p x-show="item.responsible_user"
                           x-text="`Penanggung jawab: ${item.responsible_user?.name ?? ''}`"></p>
                    </div>
                </li>
            </template>
        </ul>

        @if ($canManage)
            {{-- Konfirmasi hapus --}}
            <x-modal name="confirm-equipment-deletion" maxWidth="md" focusable>
                <form method="POST" :action="destroyUrlFor(selected)" @submit="deleting = true" class="p-6">
                    @csrf
                    @method('DELETE')

                    <div class="flex items-start gap-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Hapus peralatan?</h2>
                            <p class="mt-2 text-sm text-gray-600">
                                Peralatan
                                <span class="font-semibold text-gray-900" x-text="selected ? `${selected.name} (${selected.code})` : ''"></span>
                                akan dihapus permanen dan tidak dapat dikembalikan.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')"
                                class="inline-flex justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
                            Batal
                        </button>
                        <button type="submit" :disabled="deleting"
                                class="inline-flex justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-70">
                            <span x-text="deleting ? 'Menghapus…' : 'Ya, hapus'"></span>
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-app-layout>
