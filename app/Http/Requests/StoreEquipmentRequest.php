<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends EquipmentRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [...$this->codeRules(), Rule::unique('equipment', 'code')],
            ...$this->baseRules(),
        ];
    }
}
