<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends EquipmentRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [
                ...$this->codeRules(),
                // Abaikan baris milik peralatan ini, supaya simpan tetap berhasil
                // walaupun code tidak diubah.
                Rule::unique('equipment', 'code')->ignore($this->route('equipment')->id),
            ],
            ...$this->baseRules(),
            'remove_image' => ['boolean'],
        ];
    }
}
