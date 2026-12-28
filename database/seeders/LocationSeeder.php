<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Gedung Utama', 'Gudang Peralatan'] as $name) {
            Location::firstOrCreate(['name' => $name]);
        }
    }
}
