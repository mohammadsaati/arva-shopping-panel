<?php

namespace Database\Seeders;

use App\Models\Category;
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

        $this->seedCategories();
    }

    private function seedCategories(): void
    {
        $categories = [
            'rainy' => ['name' => 'بارانی', 'parent' => null, 'priority' => 1],
            'overcoat' => ['name' => 'پالتو', 'parent' => null, 'priority' => 2],
            'وست' => ['name' => 'وست', 'parent' => null, 'priority' => 3],
            'suit' => ['name' => 'کت و شلوار زنانه', 'parent' => null, 'priority' => 4],
            'ست-اسپرت' => ['name' => 'ست اسپرت', 'parent' => null, 'priority' => 5],
            'مانتو-بلند' => ['name' => 'مانتو بلند', 'parent' => null, 'priority' => 6],
            'پیراهن' => ['name' => 'پیراهن', 'parent' => null, 'priority' => 7],
            'chemise' => ['name' => 'شومیز', 'parent' => 'پیراهن', 'priority' => 1],
            'assembly' => ['name' => 'مجلسی', 'parent' => 'پیراهن', 'priority' => 2],
        ];

        $categoryIds = [];

        foreach ($categories as $slug => $data) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'parent_id' => $data['parent'] === null ? null : $categoryIds[$data['parent']],
                    'priority' => $data['priority'],
                ],
            );

            $categoryIds[$slug] = $category->id;
        }
    }
}
