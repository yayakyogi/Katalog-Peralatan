{{--
    Form bersama untuk tambah & ubah.
    Variabel: $equipment (Equipment), $categories (id => name), $action, $method, $submitLabel
--}}
@if ($errors->any())
    <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        Data belum bisa disimpan. Periksa kembali isian yang ditandai di bawah.
    </div>
@endif

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6"
      x-data="{
          submitting: false,
          usersByDepartment: @js($responsibleUsersByDepartment),
          departmentId: @js((string) old('department_id', $equipment->department_id)),
          responsibleUserId: @js((string) old('responsible_user_id', $equipment->responsible_user_id)),
          get departmentUsers() {
              return this.usersByDepartment[this.departmentId] || [];
          },
      }"
      @submit="submitting = true" novalidate>
    @csrf
    @method($method)

    <div>
        <x-input-label for="code" value="Kode" />
        <x-text-input id="code" name="code" type="text" maxlength="50" required autofocus
                      class="mt-1 block w-full font-mono"
                      :value="old('code', $equipment->code)"
                      placeholder="Contoh: PIT-003"
                      aria-describedby="code-help" />
        <p id="code-help" class="mt-1 text-xs text-gray-500">Kode unik untuk setiap peralatan.</p>
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="name" value="Nama Peralatan" />
        <x-text-input id="name" name="name" type="text" maxlength="150" required
                      class="mt-1 block w-full"
                      :value="old('name', $equipment->name)"
                      placeholder="Contoh: Monitor Dell 24 inci" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div x-data="{
            current: @js($equipment->image_url),
            preview: null,
            remove: @js((bool) old('remove_image')),
            pick(event) {
                const file = event.target.files[0];
                if (this.preview) URL.revokeObjectURL(this.preview);
                this.preview = file ? URL.createObjectURL(file) : null;
                if (file) this.remove = false;
            },
            clear() {
                if (this.preview) URL.revokeObjectURL(this.preview);
                this.preview = null;
                this.$refs.image.value = '';
            },
        }">
        <x-input-label for="image" value="Gambar (opsional)" />

        <div class="mt-1.5 flex flex-col gap-4 sm:flex-row sm:items-start">
            {{-- Preview: file baru > gambar saat ini > placeholder --}}
            <div class="flex h-28 w-full shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-100 sm:w-40">
                <template x-if="preview || (current && !remove)">
                    <img :src="preview || current" alt="Pratinjau gambar peralatan" class="h-full w-full object-cover">
                </template>
                <template x-if="!preview && (!current || remove)">
                    <svg class="h-8 w-8 text-brand-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                    </svg>
                </template>
            </div>

            <div class="min-w-0 flex-1">
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" x-ref="image" @change="pick($event)"
                       aria-describedby="image-help"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                <p id="image-help" class="mt-1.5 text-xs text-gray-500">
                    JPG, PNG, atau WEBP, maksimal 2 MB.
                    @if ($errors->any())
                        <span class="text-amber-700">Jika sebelumnya memilih gambar, pilih ulang sebelum menyimpan.</span>
                    @endif
                </p>

                <button type="button" x-show="preview" x-cloak @click="clear()"
                        class="mt-2 text-sm font-semibold text-gray-600 hover:text-gray-900">
                    Batalkan pilihan gambar
                </button>

                @if ($equipment->image_path)
                    <label x-show="!preview" class="mt-3 flex cursor-pointer items-center gap-2">
                        <input type="hidden" name="remove_image" value="0">
                        <input type="checkbox" name="remove_image" value="1" x-model="remove"
                               class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <span class="text-sm text-gray-700">Hapus gambar saat ini</span>
                    </label>
                @endif

                <x-input-error :messages="$errors->get('image')" class="mt-2" />
            </div>
        </div>
    </div>

    <div>
        <x-input-label for="category_id" value="Kategori" />
        <select id="category_id" name="category_id" required
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— Pilih kategori —</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) old('category_id', $equipment->category_id) === (string) $id)>
                    {{ $name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="location_id" value="Lokasi (opsional)" />
        <select id="location_id" name="location_id"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— Belum ditentukan —</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected((string) old('location_id', $equipment->location_id) === (string) $location->id)>
                    {{ $location->name }}@unless ($location->is_active) (nonaktif — lokasi saat ini)@endunless
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="status" value="Status Peralatan" />
        <select id="status" name="status" required
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $equipment->status->value) === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="department_id" value="Departemen" />
        <select id="department_id" name="department_id"
                x-model="departmentId"
                @change="responsibleUserId = ''"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <option value="">— Tanpa departemen —</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) old('department_id', $equipment->department_id) === (string) $department->id)>
                    {{ $department->name }}@unless ($department->is_active) (nonaktif — penugasan saat ini)@endunless
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Pilih departemen sebelum menentukan penanggung jawab.</p>
        <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="responsible_user_id" value="Penanggung Jawab (opsional)" />
        <template x-if="!departmentId">
            <input type="hidden" name="responsible_user_id" value="">
        </template>
        <select id="responsible_user_id" name="responsible_user_id"
                x-model="responsibleUserId"
                :disabled="!departmentId"
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 disabled:cursor-not-allowed disabled:bg-gray-100">
            <option value="" x-text="departmentId ? '— Tanpa penanggung jawab —' : '— Pilih departemen terlebih dahulu —'"></option>
            <template x-for="user in departmentUsers" :key="user.id">
                <option :value="user.id" x-text="`${user.name} (${user.email})`"></option>
            </template>
        </select>
        <p class="mt-1 text-xs text-gray-500">Daftar hanya menampilkan pengguna dari departemen yang dipilih.</p>
        <p x-cloak x-show="departmentId && departmentUsers.length === 0" class="mt-1 text-xs text-amber-700">
            Belum ada pengguna dengan departemen ini.
        </p>
        <x-input-error :messages="$errors->get('responsible_user_id')" class="mt-2" />
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">
        <a href="{{ route('equipment.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
            Batal
        </a>
        <button type="submit" :disabled="submitting"
                class="inline-flex items-center justify-center rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
            <span x-text="submitting ? 'Menyimpan…' : @js($submitLabel)">{{ $submitLabel }}</span>
        </button>
    </div>
</form>
