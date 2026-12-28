<?php

namespace App\Http\Requests;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public const DUPLICATE_NAME_MESSAGE = 'Nama departemen sudah digunakan.';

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
        $department = $this->route('department');
        $uniqueName = Rule::unique('departments', 'name');

        if ($department instanceof Department) {
            $uniqueName->ignore($department);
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
            'name.required' => 'Nama departemen wajib diisi.',
            'name.string' => 'Nama departemen harus berupa teks.',
            'name.max' => 'Nama departemen maksimal 100 karakter.',
            'name.unique' => self::DUPLICATE_NAME_MESSAGE,
            'is_active.required' => 'Status aktif departemen wajib dipilih.',
            'is_active.boolean' => 'Status aktif departemen tidak valid.',
        ];
    }
}
