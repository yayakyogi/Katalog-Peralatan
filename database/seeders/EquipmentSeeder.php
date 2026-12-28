<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'ELK-001', 'name' => 'Proyektor Epson EB-X51', 'category' => 'Elektronik', 'status' => EquipmentStatus::Available->value],
            ['code' => 'ELK-002', 'name' => 'Dispenser Air Miyako', 'category' => 'Elektronik', 'status' => EquipmentStatus::Inactive->value],
            ['code' => 'FRN-001', 'name' => 'Meja Kerja 120 cm', 'category' => 'Furnitur', 'status' => EquipmentStatus::Available->value],
            ['code' => 'FRN-002', 'name' => 'Kursi Ergonomis', 'category' => 'Furnitur', 'status' => EquipmentStatus::Available->value],
            ['code' => 'ATK-001', 'name' => 'Stapler Kenko HD-10', 'category' => 'ATK', 'status' => EquipmentStatus::Available->value],
            ['code' => 'PIT-001', 'name' => 'Laptop Lenovo ThinkPad E14', 'category' => 'Perangkat IT', 'status' => EquipmentStatus::Available->value],
            ['code' => 'PIT-002', 'name' => 'Printer HP LaserJet M211', 'category' => 'Perangkat IT', 'status' => EquipmentStatus::Inactive->value],
        ];

        $categories = Category::pluck('id', 'name');

        foreach ($items as $item) {
            Equipment::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'category_id' => $categories[$item['category']],
                    'status' => $item['status'],
                ],
            );
        }
    }
}
