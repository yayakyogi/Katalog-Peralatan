<x-app-layout>
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-8">
        <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
            <a href="{{ route('equipment.index') }}" class="hover:text-brand-700">Katalog Peralatan</a>
            <span class="mx-1" aria-hidden="true">/</span>
            <span class="text-gray-700">Tambah Peralatan</span>
        </nav>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Tambah Peralatan</h1>
        <p class="mt-0.5 text-sm text-gray-500">Lengkapi data peralatan baru.</p>

        <div class="mt-6">
            <x-flash />
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8">
            @include('equipment._form', [
                'action' => route('equipment.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan',
            ])
        </div>
    </div>
</x-app-layout>
