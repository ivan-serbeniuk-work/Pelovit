<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Друга частина таблиці товарів від маркетолога (25.12.2026): попередня міграція
 * оновила ціни, характеристики, застосування і склад, але назви, головне фото
 * та інструкції лишилися зі старого сайту. Маркетолог підтвердив: таблиця —
 * єдине джерело, старе треба замінити.
 *
 * Дані — в database/data/products_2026_12_28.json:
 *  - name — назва з таблиці (slug не чіпаємо, щоб не зламати адреси);
 *  - main_images — фото з таблиці, стають першими в галереї, перше — головним;
 *    старі фото не видаляються, а їдуть у кінець;
 *  - instruction — текст з Google-документа за посиланням у таблиці. Ключа немає
 *    там, де документ явно не той (посилання на інший товар, російський текст,
 *    стара назва лінійки P-Lab Mineralize) — там лишається наявна інструкція.
 *
 * Опис не чіпаємо: колонка «Опис» у таблиці порожня.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Порожня база (тести, migrate:fresh): оновлювати нічого.
        if (! Product::exists()) {
            return;
        }

        $path = database_path('data/products_2026_12_28.json');
        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $product = Product::where('slug', $row['slug'])->first();
                if (! $product) {
                    continue;
                }

                $product->name = $row['name'];

                if (! empty($row['main_images'])) {
                    $product->images = array_values(array_unique([
                        ...$row['main_images'],
                        ...($product->images ?? []),
                    ]));
                    $product->image = $row['main_images'][0];
                }

                if (! empty($row['instruction'])) {
                    $product->instruction = $row['instruction'];
                }

                $product->save();
            }
        });

        // У документах маркетолога бренд ще записаний як «Pelovit-R» —
        // прибираємо суфікс тією ж командою, що й під час ребрендингу.
        Artisan::call('brand:strip-r', ['--force' => true]);
    }

    public function down(): void
    {
        // Незворотна: старі назви, порядок фото й інструкції не зберігаються.
        // Відкат — з бекапу БД.
    }
};
