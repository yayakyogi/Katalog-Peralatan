<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Equipment
 */
class EquipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'image_url' => $this->image_url,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'category' => [
                'id' => $this->category_id,
                'name' => $this->whenLoaded('category', fn () => $this->category->name),
            ],
            'location' => $this->whenLoaded('location', fn () => $this->location === null ? null : [
                'id' => $this->location->id,
                'name' => $this->location->name,
            ]),
            'department' => $this->whenLoaded('department', fn () => $this->department === null ? null : [
                'id' => $this->department->id,
                'name' => $this->department->name,
            ]),
            'responsible_user' => $this->whenLoaded('responsibleUser', fn () => $this->responsibleUser === null ? null : [
                'id' => $this->responsibleUser->id,
                'name' => $this->responsibleUser->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
