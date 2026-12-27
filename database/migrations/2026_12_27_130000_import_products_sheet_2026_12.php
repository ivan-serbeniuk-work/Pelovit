<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Таблиця товарів від маркетолога (25.12.2026): ціни, характеристики, спосіб
 * застосування, склад і нові фото для 45 наявних товарів плюс 5 нових.
 *
 * Дані — в database/data/products_2026_12_27.json. Міграцією, а не сидером,
 * бо сидери на проді не запускаються.
 *
 * Що НЕ чіпаємо: назву, опис і категорії наявних товарів, наявні фото
 * (нові дописуються в кінець галереї), товари, яких у таблиці немає.
 * Інструкцію заповнюємо лише там, де вона була порожня.
 *
 * Файли фото (public/products/*-tN.jpg) лежать у томі, а не в репозиторії:
 * їх треба залити на сервер ДО запуску міграції.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Порожня база (тести, migrate:fresh): оновлювати нічого, а нові
        // товари без дерева категорій не створити.
        if (! Product::exists()) {
            return;
        }

        $path = database_path('data/products_2026_12_27.json');
        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                empty($row['new']) ? $this->updateExisting($row) : $this->createNew($row);
            }
        });
    }

    private function updateExisting(array $row): void
    {
        // Спершу за slug: він однаковий локально і на проді, id — не гарантія.
        $product = Product::where('slug', $row['slug'])->first() ?? Product::find($row['id']);
        if (! $product) {
            return;
        }

        $images = array_values(array_unique([...($product->images ?? []), ...$row['add_images']]));

        $product->fill([
            'price' => $row['price'],
            'old_price' => $row['old_price'],
            'characteristics' => $row['characteristics'],
            'usage' => $row['usage'],
            'composition' => $row['composition'],
            'images' => $images,
        ]);

        if (blank($product->image) && $images) {
            $product->image = $images[0];
        }
        if (blank($product->instruction) && ! empty($row['instruction'])) {
            $product->instruction = $row['instruction'];
        }

        $product->save();
    }

    private function createNew(array $row): void
    {
        if (Product::where('slug', $row['slug'])->exists()
            || ! DB::table('categories')->where('id', $row['category_id'])->exists()) {
            return;
        }

        Product::create([
            'category_id' => $row['category_id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'brand' => 'Pelovit',
            'price' => $row['price'],
            'old_price' => $row['old_price'],
            'characteristics' => $row['characteristics'],
            'usage' => $row['usage'],
            'composition' => $row['composition'],
            'instruction' => $row['instruction'] ?? null,
            'image' => $row['add_images'][0] ?? null,
            'images' => $row['add_images'],
            'stock' => 50,
            'is_active' => true,
        ]);
    }

    public function down(): void
    {
        // Незворотна: старі ціни й галереї не зберігаються. Відкат — з бекапу БД.
    }
};
