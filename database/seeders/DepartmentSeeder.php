<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Administrasi', 'Operasional', 'Teknologi Informasi'] as $name) {
            Department::firstOrCreate(['name' => $name]);
        }
    }
}
