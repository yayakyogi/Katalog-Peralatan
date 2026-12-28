<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Dasar bersama untuk Store/UpdateEquipmentRequest: pesan & nama atribut
 * berbahasa Indonesia. Otorisasi sudah ditangani middleware `can:` di
 * controller (403 sebelum validasi), sehingga authorize() di sini cukup true.
 */
abstract class EquipmentRequest extends FormRequest
{
    public const DUPLICATE_CODE_MESSAGE = 'Kode sudah dipakai peralatan lain.';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Seragamkan code sebelum divalidasi: tanpa spasi di awal/akhir dan huruf
     * besar semua, supaya "elk-001" dan "ELK-001" dianggap kode yang sama di
     * database mana pun (tidak bergantung pada collation).
     */
    protected function prepareForValidation(): void
    {
        if (is_string($code = $this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($code))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'max' => ':Attribute maksimal :max karakter.',
            'code.unique' => self::DUPLICATE_CODE_MESSAGE,
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.integer' => 'Kategori tidak valid.',
            'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'location_id.integer' => 'Lokasi tidak valid.',
            'location_id.exists' => 'Lokasi yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
            'department_id.required_with' => 'Departemen wajib dipilih jika penanggung jawab ditentukan.',
            'department_id.integer' => 'Departemen tidak valid.',
            'department_id.exists' => 'Departemen yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
            'responsible_user_id.integer' => 'Penanggung jawab tidak valid.',
            'responsible_user_id.exists' => 'Penanggung jawab harus berasal dari departemen yang dipilih.',
            'status.required' => 'Status peralatan wajib dipilih.',
            'status.in' => 'Status peralatan yang dipilih tidak valid.',
            'image.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'remove_image.boolean' => 'Pilihan hapus gambar tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'name' => 'nama peralatan',
            'category_id' => 'kategori',
            'location_id' => 'lokasi',
            'department_id' => 'departemen',
            'responsible_user_id' => 'penanggung jawab',
            'status' => 'status peralatan',
            'image' => 'gambar',
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $equipment = $this->route('equipment');

                if (! $equipment instanceof Equipment
                    || $validator->errors()->hasAny(['department_id', 'responsible_user_id'])
                    || (int) $this->input('department_id') !== $equipment->department_id
                    || $equipment->department?->is_active !== false) {
                    return;
                }

                $responsibleUserId = $this->input('responsible_user_id');

                if ($responsibleUserId !== null
                    && $responsibleUserId !== ''
                    && (string) $responsibleUserId !== (string) $equipment->responsible_user_id) {
                    $validator->errors()->add(
                        'responsible_user_id',
                        'Departemen nonaktif. Aktifkan kembali sebelum mengganti penanggung jawab.',
                    );
                }
            },
        ];
    }

    /**
     * Aturan yang sama untuk tambah & ubah, kecuali aturan unik pada code.
     *
     * @return array<string, mixed>
     */
    protected function baseRules(): array
    {
        $equipment = $this->route('equipment');
        $locationExists = Rule::exists('locations', 'id')
            ->where(function ($query) use ($equipment): void {
                $query->where('is_active', true);

                if ($equipment instanceof Equipment && $equipment->location_id !== null) {
                    $query->orWhere('id', $equipment->location_id);
                }
            });
        $departmentExists = Rule::exists('departments', 'id')
            ->where(function ($query) use ($equipment): void {
                $query->where('is_active', true);

                if ($equipment instanceof Equipment && $equipment->department_id !== null) {
                    $query->orWhere('id', $equipment->department_id);
                }
            });

        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', $locationExists],
            'department_id' => [
                'nullable',
                'required_with:responsible_user_id',
                'integer',
                $departmentExists,
            ],
            'responsible_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('department_id', $this->input('department_id')),
            ],
            'status' => ['required', 'string', Rule::in(EquipmentStatus::values())],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Data kolom yang boleh disimpan; file gambar diproses terpisah di controller.
     *
     * @return array<string, mixed>
     */
    public function equipmentData(): array
    {
        return $this->safe()->except(['image', 'remove_image']);
    }

    /**
     * @return list<string>
     */
    protected function codeRules(): array
    {
        return ['required', 'string', 'max:50'];
    }
}
