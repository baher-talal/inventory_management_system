<?php
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run()
    {
        $categories = ['إلكترونيات', 'ملابس', 'أغذية ومشروبات', 'مواد البناء', 'أدوات مكتبية', 'أخرى'];
        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
