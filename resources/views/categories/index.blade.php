<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Kategori</h1>
                <p class="mt-0.5 text-sm text-gray-500">{{ $categories->count() }} kategori</p>
            </div>

            <a href="{{ route('categories.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Tambah kategori
            </a>
        </div>

        <div class="mt-6">
            <x-flash />
        </div>

        @if ($categories->isEmpty())
            <div class="mt-6 rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center">
                <h2 class="text-base font-semibold text-gray-900">Belum ada kategori</h2>
                <p class="mt-1 text-sm text-gray-500">Tambahkan kategori untuk mengelompokkan peralatan.</p>
            </div>
        @else
            <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama kategori</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Peralatan</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">{{ $category->name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $category->equipment_count }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold">
                                        <a href="{{ route('categories.edit', $category) }}"
                                           class="rounded text-brand-700 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                              class="ml-3 inline"
                                              onsubmit="return confirm('Hapus kategori ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    @disabled($category->equipment_count > 0)
                                                    class="rounded text-red-600 hover:text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 disabled:cursor-not-allowed disabled:opacity-40"
                                                    @if ($category->equipment_count > 0)
                                                        title="Kategori masih digunakan oleh peralatan"
                                                    @endif>
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-gray-100 px-6 py-3 text-xs text-gray-500">
                    Kategori yang masih digunakan oleh peralatan tidak dapat dihapus.
                </p>
            </div>
        @endif
    </div>
</x-app-layout>
