<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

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
            'is_active.boolean' => 'Status aktif tidak valid.',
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
            'is_active' => 'status aktif',
            'image' => 'gambar',
        ];
    }

    /**
     * Aturan yang sama untuk tambah & ubah, kecuali aturan unik pada code.
     *
     * @return array<string, mixed>
     */
    protected function baseRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'is_active' => ['boolean'],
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
