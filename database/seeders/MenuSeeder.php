<?php

namespace Database\Seeders;

use App\Models\Menu;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Menu::create([
            'category_id' => 1,
            'name' => 'Nasi Goreng',
            'price' => 20000,
            'stock' => 50
        ]);

        Menu::create([
            'category_id' => 2,
            'name' => 'Es Teh',
            'price' => 5000,
            'stock' => 100
        ]);
    }
}
