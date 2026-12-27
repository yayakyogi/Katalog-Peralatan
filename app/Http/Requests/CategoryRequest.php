<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public const DUPLICATE_NAME_MESSAGE = 'Nama kategori sudah digunakan.';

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
        $category = $this->route('category');
        $uniqueName = Rule::unique('categories', 'name');

        if ($category instanceof Category) {
            $uniqueName->ignore($category);
        }

        return [
            'name' => ['required', 'string', 'max:100', $uniqueName],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => self::DUPLICATE_NAME_MESSAGE,
        ];
    }
}
