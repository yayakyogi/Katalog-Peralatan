<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div>
        <x-input-label for="name" value="Nama Departemen" />
        <x-text-input id="name" name="name" type="text" maxlength="100" required autofocus
                      class="mt-1 block w-full"
                      :value="old('name', $department->name)"
                      placeholder="Contoh: Operasional" />
        <p class="mt-1 text-xs text-gray-500">Nama departemen harus unik.</p>
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label for="is_active" class="flex cursor-pointer items-start gap-3">
            <input id="is_active" name="is_active" type="checkbox" value="1"
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                   @checked((bool) old('is_active', $department->is_active))>
            <span>
                <span class="block text-sm font-medium text-gray-700">Aktif</span>
                <span class="block text-xs text-gray-500">Departemen nonaktif tidak dapat dipilih untuk penugasan baru. Penugasan yang sudah ada tetap tersimpan.</span>
            </span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">
        <a href="{{ route('departments.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
            Batal
        </a>
        <button type="submit"
                class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            {{ $submitLabel }}
        </button>
    </div>
</form>
