<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Інструкції семи товарів лінійки «P-Lab Mineralize» з документів маркетолога.
 *
 * Попередня міграція їх пропустила: назва лінійки здалася застарілою. Перевірка
 * показала, що на сайті вона й так стоїть у цих самих інструкціях, тож заміна
 * нічого не повертає — лише оновлює текст до версії з таблиці.
 *
 * Дані — в database/data/products_2026_12_28_plab.json.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Порожня база (тести, migrate:fresh): оновлювати нічого.
        if (! Product::exists()) {
            return;
        }

        $path = database_path('data/products_2026_12_28_plab.json');
        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Product::where('slug', $row['slug'])->first()?->update(['instruction' => $row['instruction']]);
            }
        });

        Artisan::call('brand:strip-r', ['--force' => true]);
    }

    public function down(): void
    {
        // Незворотна: попередні тексти не зберігаються. Відкат — з бекапу БД.
    }
};
