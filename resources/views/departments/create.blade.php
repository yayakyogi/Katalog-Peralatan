<x-app-layout>
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-8">
        <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
            <a href="{{ route('departments.index') }}" class="hover:text-brand-700">Departemen</a>
            <span class="mx-1" aria-hidden="true">/</span>
            <span class="text-gray-700">Tambah Departemen</span>
        </nav>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Tambah Departemen</h1>
        <p class="mt-0.5 text-sm text-gray-500">Buat departemen baru untuk pengguna dan peralatan.</p>

        <div class="mt-6">
            <x-flash />
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8">
            @include('departments._form', [
                'action' => route('departments.store'),
                'method' => 'POST',
                'submitLabel' => 'Simpan',
            ])
        </div>
    </div>
</x-app-layout>
