<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public const DUPLICATE_NAME_MESSAGE = 'Nama lokasi sudah digunakan.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($name = $this->input('name'))) {
            $this->merge(['name' => trim($name)]);
        }
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $location = $this->route('location');
        $uniqueName = Rule::unique('locations', 'name');

        if ($location instanceof Location) {
            $uniqueName->ignore($location);
        }

        return [
            'name' => ['required', 'string', 'max:100', $uniqueName],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lokasi wajib diisi.',
            'name.string' => 'Nama lokasi harus berupa teks.',
            'name.max' => 'Nama lokasi maksimal 100 karakter.',
            'name.unique' => self::DUPLICATE_NAME_MESSAGE,
            'is_active.required' => 'Status aktif lokasi wajib dipilih.',
            'is_active.boolean' => 'Status aktif lokasi tidak valid.',
        ];
    }
}
