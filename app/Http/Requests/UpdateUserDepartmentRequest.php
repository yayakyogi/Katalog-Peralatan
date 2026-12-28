<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $departmentExists = Rule::exists('departments', 'id')
            ->where(function ($query) use ($user): void {
                $query->where('is_active', true);

                if ($user instanceof User && $user->department_id !== null) {
                    $query->orWhere('id', $user->department_id);
                }
            });

        return [
            'department_id' => [
                'present',
                'nullable',
                'integer',
                $departmentExists,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'department_id.present' => 'Departemen harus dipilih atau dikosongkan.',
            'department_id.integer' => 'Departemen yang dipilih tidak valid.',
            'department_id.exists' => 'Departemen yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
        ];
    }
}
