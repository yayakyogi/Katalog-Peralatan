<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipmentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $equipment = Equipment::query()
            ->with('category:id,name') // eager loading, hindari N+1
            ->latest()
            ->latest('id')
            ->get();

        return EquipmentResource::collection($equipment);
    }
}
