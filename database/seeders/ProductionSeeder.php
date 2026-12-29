<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Size;
use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = ['36', '38', '40', '42', '44', '48'];

        foreach ($sizes as $value) {
            Size::query()->firstOrCreate(['value' => $value]);
        }

        $colors = [
            'قهوه ای' => '#6B4226',
            'نسکافه ای' => '#A67B5B',
            'کرم' => '#FFF1D6',
            'سفید' => '#FFFFFF',
            'زرشکی' => '#800020',
            'سرمه ای' => '#14213D',
            'طوسی' => '#CCCCCC',
        ];

        foreach ($colors as $name => $value) {
            Color::query()->firstOrCreate(['name' => $name, 'value' => $value]);
        }
    }
}
