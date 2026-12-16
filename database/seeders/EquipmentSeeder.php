<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['code' => 'ELK-001', 'name' => 'Proyektor Epson EB-X51', 'category' => 'Elektronik', 'is_active' => true],
            ['code' => 'ELK-002', 'name' => 'Dispenser Air Miyako', 'category' => 'Elektronik', 'is_active' => false],
            ['code' => 'FRN-001', 'name' => 'Meja Kerja 120 cm', 'category' => 'Furnitur', 'is_active' => true],
            ['code' => 'FRN-002', 'name' => 'Kursi Ergonomis', 'category' => 'Furnitur', 'is_active' => true],
            ['code' => 'ATK-001', 'name' => 'Stapler Kenko HD-10', 'category' => 'ATK', 'is_active' => true],
            ['code' => 'PIT-001', 'name' => 'Laptop Lenovo ThinkPad E14', 'category' => 'Perangkat IT', 'is_active' => true],
            ['code' => 'PIT-002', 'name' => 'Printer HP LaserJet M211', 'category' => 'Perangkat IT', 'is_active' => false],
        ];

        $categories = Category::pluck('id', 'name');

        foreach ($items as $item) {
            Equipment::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'category_id' => $categories[$item['category']],
                    'is_active' => $item['is_active'],
                ],
            );
        }
    }
}
