<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Lokasi</h1>
                <p class="mt-0.5 text-sm text-gray-500">{{ $locations->count() }} lokasi</p>
            </div>

            <a href="{{ route('locations.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Tambah lokasi
            </a>
        </div>

        <div class="mt-6">
            <x-flash />
        </div>

        @if ($locations->isEmpty())
            <div class="mt-6 rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center">
                <h2 class="text-base font-semibold text-gray-900">Belum ada lokasi</h2>
                <p class="mt-1 text-sm text-gray-500">Tambahkan lokasi untuk mencatat tempat penyimpanan peralatan.</p>
            </div>
        @else
            <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama lokasi</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Peralatan</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($locations as $location)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $location->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $location->equipment_count }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        @if ($location->is_active)
                                            <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">Aktif</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold">
                                        <a href="{{ route('locations.edit', $location) }}"
                                           class="rounded text-brand-700 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                            Ubah
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-gray-100 px-6 py-3 text-xs text-gray-500">
                    Lokasi nonaktif tidak dapat dipilih untuk penugasan baru dan tetap tersedia untuk data yang sudah menggunakannya.
                </p>
            </div>
        @endif
    </div>
</x-app-layout>
