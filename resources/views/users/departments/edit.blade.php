<x-app-layout>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Atur Departemen Pengguna</h1>
                <p class="mt-0.5 text-sm text-gray-500">{{ $user->name }} · {{ $user->email }}</p>
            </div>

            <a href="{{ route('users.departments.index') }}"
               class="text-sm font-semibold text-brand-700 hover:text-brand-800">
                Kembali ke daftar pengguna
            </a>
        </div>

        <div class="mt-6">
            <x-flash />
        </div>

        <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6">
            @if ($user->responsible_equipment_count > 0)
                <div role="alert" class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Pengguna ini masih bertanggung jawab atas {{ $user->responsible_equipment_count }} peralatan.
                    Tetapkan ulang peralatan tersebut sebelum mengubah departemen.
                </div>
            @endif

            <form method="POST" action="{{ route('users.department.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="department_id" value="Departemen" />
                    <select id="department_id" name="department_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Tanpa departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}"
                                @selected((string) old('department_id', $user->department_id) === (string) $department->id)>
                                {{ $department->name }}@unless ($department->is_active) (nonaktif — penugasan saat ini)@endunless
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Pengguna tanpa departemen tidak dapat dipilih sebagai penanggung jawab peralatan.
                    </p>
                    <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">
                    <a href="{{ route('users.departments.index') }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                        Simpan departemen
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
