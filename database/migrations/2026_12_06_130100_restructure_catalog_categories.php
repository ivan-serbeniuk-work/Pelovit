<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Нове дерево каталогу від маркетолога (02.12.2026).
 *
 *   Доглядова косметика → Догляд за обличчям (8 підкатегорій),
 *                         Засоби для волосся, Засоби для корекції фігури
 *   Медичні вироби      → Дерматологія, Трихологія, Подологія, ЛОР, ОРА
 *   Догляд за руками та ногами
 *   PRO — професійна косметика → 4 групи, 7 підкатегорій
 *   Парфумована лінійка ART17 (в дереві маркетолога її немає, але
 *                         товари живі — лишаємо в кінці, вирішать окремо)
 *
 * «Комплекси» зникають: усі їхні товари були в «Здоровому схудненні»,
 * яке стає «Засобами для корекції фігури».
 *
 * Розкладка товарів по підкатегоріях — чорнетка за назвами й описами;
 * маркетолог правитиме її в адмінці. Працюємо по слагах, не по id:
 * локальна база й прод можуть розходитись.
 *
 * products.category_id має cascadeOnDelete — видалення категорії
 * видалило б і товари. Тому перед кожним видаленням усі товари
 * категорії (зокрема незнайомі цій міграції) переносяться в запасну.
 */
return new class extends Migration
{
    /** slug => id, наповнюється по ходу. */
    private array $ids = [];

    public function up(): void
    {
        // Свіжа база (тести, локальний migrate:fresh без сидів) — переносити нічого.
        if (! DB::table('categories')->where('slug', 'kosmetika')->exists()) {
            return;
        }

        DB::transaction(function () {
            $this->buildTree();
            $this->placeProducts();
            $this->dropOldCategories();
        });
    }

    private function buildTree(): void
    {
        // Корені. Порядок — як у дереві маркетолога.
        $this->category('kosmetika', 'Доглядова косметика', null, 1);
        $this->category('medychni-vyroby', 'Медичні вироби', null, 2, from: ['likuvalni']);
        $this->category('ruky-ta-nohy', 'Догляд за руками та ногами', null, 3, from: ['nogi'], image: 'images/manikure6.png');
        $this->category('pro-seriia-majster', 'PRO — професійна косметика', null, 4);
        // Зараз ці товари на проді лежать у «Мед Вироби» (id 27, колишня ART17).
        $this->category('parfumy', 'Парфумована лінійка ART17', null, 5, from: ['med-vyroby']);

        // 1. Доглядова косметика
        $this->category('obliche', 'Догляд за обличчям', 'kosmetika', 1);
        $face = [
            'antyvikovyi-dohliad' => 'Антивіковий догляд 35+',
            'problemna-shkira' => 'Проблемна шкіра (акне)',
            'pidlitkovyi-dohliad' => 'Підлітковий догляд',
            'hipoalerhennyi-dohliad' => 'Гіпоалергенний догляд',
            'kombinovana-shkira' => 'Комбінована шкіра',
            'sukha-shkira' => 'Суха шкіра',
            'proty-pihmentatsii' => 'Догляд проти пігментації',
            'sontsezakhysni-zasoby' => 'Сонцезахисні засоби (SPF)',
        ];
        $i = 0;
        foreach ($face as $slug => $name) {
            $this->category($slug, $name, 'obliche', ++$i);
        }
        $this->category('volossia-ta-shkira-holovy', 'Засоби для волосся та шкіри голови', 'kosmetika', 2);
        $this->category('korektsiia-fihury', 'Засоби для корекції фігури', 'kosmetika', 3, from: ['zdorove-skhudnennia']);

        // 2. Медичні вироби
        $this->category('derm', 'Дерматологія', 'medychni-vyroby', 1);
        $this->category('trykholohiia', 'Трихологія', 'medychni-vyroby', 2);
        $this->category('podologiya', 'Подологія', 'medychni-vyroby', 3);
        $this->category('lor', 'Отоларингологія (ЛОР)', 'medychni-vyroby', 4);
        $this->category('oda', 'Опорно-руховий апарат', 'medychni-vyroby', 5);

        // 4. PRO
        $this->category('pro-masazh-tila', 'Масаж тіла', 'pro-seriia-majster', 1);
        $this->category('pro-zasoby-dlia-masazhu', 'Засоби для масажу', 'pro-masazh-tila', 1);
        $this->category('pro-masazhni-olii', 'Масажні олії', 'pro-masazh-tila', 2);

        $this->category('pro-dohliad-za-oblychchiam', 'Догляд за обличчям', 'pro-seriia-majster', 2);
        $this->category('pro-masazh-oblychchia', 'Засоби для масажу обличчя', 'pro-dohliad-za-oblychchiam', 1);
        $this->category('pro-masky-dlia-oblychchia', 'Професійні маски для обличчя', 'pro-dohliad-za-oblychchiam', 2);

        $this->category('pro-spa', 'SPA та догляд за тілом', 'pro-seriia-majster', 3);
        $this->category('pro-obhortannia', 'Обгортання', 'pro-spa', 1);
        $this->category('pro-okliuziini-protsedury', 'Оклюзійні процедури', 'pro-spa', 2);

        $this->category('pro-aparatna-kosmetolohiia', 'Апаратна косметологія', 'pro-seriia-majster', 4);
        $this->category('pro-aparatni-protsedury', 'Засоби для апаратних процедур', 'pro-aparatna-kosmetolohiia', 1);
    }

    /**
     * Створює категорію або перейменовує існуючу (шукає за новим слагом,
     * потім за старими з $from — так зберігаються id і картинки).
     */
    private function category(string $slug, string $name, ?string $parent, int $sort, array $from = [], ?string $image = null): void
    {
        $row = DB::table('categories')->whereIn('slug', [$slug, ...$from])
            ->orderByRaw('slug = ? desc', [$slug])
            ->first();

        $data = [
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parent ? $this->ids[$parent] : null,
            'sort_order' => $sort,
            'is_active' => true,
            'updated_at' => now(),
        ];

        if ($row) {
            if ($image && ! $row->image) {
                $data['image'] = $image;
            }
            DB::table('categories')->where('id', $row->id)->update($data);
            $this->ids[$slug] = $row->id;
        } else {
            $this->ids[$slug] = DB::table('categories')->insertGetId(
                $data + ['image' => $image, 'created_at' => now()]
            );
        }
    }

    private function placeProducts(): void
    {
        // слаг товару => [основна категорія, додаткові...]
        $map = [
            // Обличчя
            'syrovatka-z-vitaminom-s-50ml-serum-vitamin-c' => ['proty-pihmentatsii', 'antyvikovyi-dohliad'],
            'fliuid-dlia-oblychchia-z-vitaminom-s-fluid-vitamin-c' => ['proty-pihmentatsii', 'kombinovana-shkira'],
            'krem-dlia-oblychchia-z-spf50-solix-face-cream-50ml' => ['sontsezakhysni-zasoby', 'proty-pihmentatsii'],
            'krem-dlia-oblychchia-z-spf50-solix-face-cream-20ml' => ['sontsezakhysni-zasoby', 'proty-pihmentatsii'],
            'krem-dlia-tila-z-spf50-solix-body-cream-150-ml' => ['sontsezakhysni-zasoby'],
            'syrovatka-dlia-oblychchia-z-kombucheiu-35-50-ml' => ['antyvikovyi-dohliad', 'proty-pihmentatsii'],
            'krem-dlia-oblychchia-z-kombucheiu-35-pelovit-r-kombucha-face-cream' => ['antyvikovyi-dohliad'],
            'krem-pid-ochi-z-peptydamy-35-30-ml' => ['antyvikovyi-dohliad'],
            'esentsiia-z-kombucheiu-kombucha-essence-35' => ['antyvikovyi-dohliad', 'proty-pihmentatsii'],
            'ochyshchuiucha-hidrofilna-oliia-z-nishevym-aromatom-100ml' => ['kombinovana-shkira', 'problemna-shkira'],
            '3504' => ['problemna-shkira', 'kombinovana-shkira', 'proty-pihmentatsii'],
            'pinka-z-aha-kyslotamy-ambervine-foam-150ml' => ['problemna-shkira', 'pidlitkovyi-dohliad', 'kombinovana-shkira', 'proty-pihmentatsii'],
            'pinka-dlia-vmyvannia-s-foam-450ml' => ['hipoalerhennyi-dohliad', 'sukha-shkira'],
            'pinka-dlya-vmivannya-p-lab-mineralize-150ml' => ['hipoalerhennyi-dohliad', 'sukha-shkira'],
            'maska-filler-u-mask-filler-100ml' => ['antyvikovyi-dohliad', 'pro-masky-dlia-oblychchia'],
            'mask_pilling_pink' => ['antyvikovyi-dohliad'],
            'krem-dlia-oblychchia-u-cream-100ml' => ['sukha-shkira', 'antyvikovyi-dohliad'],
            'krem-u-cream-p-lab-mineralize' => ['sukha-shkira', 'antyvikovyi-dohliad'],
            'maska-shovk-p-mask-100ml' => ['antyvikovyi-dohliad', 'proty-pihmentatsii', 'pro-masky-dlia-oblychchia'],
            'maska-shovk-p-mask-silk-50ml' => ['antyvikovyi-dohliad', 'proty-pihmentatsii'],
            'syrovatka-p-serum-hyaluron-50-ml' => ['antyvikovyi-dohliad', 'sukha-shkira'],
            'u-tonics' => ['problemna-shkira', 'pidlitkovyi-dohliad', 'proty-pihmentatsii'],
            'ulotion' => ['hipoalerhennyi-dohliad', 'sukha-shkira'],
            'mask_pilling_green' => ['problemna-shkira', 'pidlitkovyi-dohliad', 'kombinovana-shkira'],
            'syvorotka-u-serum-p-lab-mineralize-125-ml' => ['sukha-shkira', 'antyvikovyi-dohliad'],

            // Тіло: бальзам з ароматом ART17 — у корінь «Доглядової», плюс до парфумів.
            'molochko-dlia-tila-z-nishevym-aromatom-art17' => ['kosmetika', 'parfumy'],

            // Руки та ноги
            'krem-dlia-ruk-hand-cream-100ml' => ['ruky-ta-nohy'],
            'balzam-dlia-ruk-z-nishevym-aromatom-art17' => ['ruky-ta-nohy', 'parfumy'],
            'maslo-dlia-nih-podoloh-pelovit-r-120-ml' => ['ruky-ta-nohy', 'podologiya'],
            'foot_scrub' => ['ruky-ta-nohy'],
            'foot_cream' => ['ruky-ta-nohy'],

            // Корекція фігури: великі об'єми — ще й у PRO.
            'kopiia-zihrivaiucha-masazhna-maska-orkhideia-500ml' => ['korektsiia-fihury', 'pro-obhortannia'],
            'parafinova-maska-dlia-tila-fukus-i-tremella' => ['korektsiia-fihury', 'pro-okliuziini-protsedury', 'pro-obhortannia'],
            'zihrivaiucha-oliia-lipolytic-500ml' => ['korektsiia-fihury', 'pro-masazhni-olii'],
            'oliia-lipolytic-oil-500ml' => ['korektsiia-fihury', 'pro-masazhni-olii'],
            'slim-krem-z-lipolitikami-500ml' => ['korektsiia-fihury', 'pro-zasoby-dlia-masazhu'],
            'gel-drenazh-z-lipolitikami-500ml' => ['korektsiia-fihury', 'pro-zasoby-dlia-masazhu'],
            'pro-skrab-buster-dlya-tila-diamond' => ['korektsiia-fihury', 'pro-spa'],
            'pro-skrab-buster-dlya-tila-blue' => ['korektsiia-fihury', 'pro-spa'],

            // PRO: апаратні
            'hialuronova-syrovatka-dlia-protsedur-z-ekstraktom-likuvalnykh-hriazej-pelovit-r' => ['pro-aparatni-protsedury'],
            'protsedurnyj-hel-drenazh-z-lipolitykamy' => ['pro-aparatni-protsedury'],
            'termalnyj-aktyvator-dlia-protsedur-z-pelovit-r-200-ml' => ['pro-aparatni-protsedury'],
        ];

        foreach ($map as $productSlug => $categorySlugs) {
            $product = DB::table('products')->where('slug', $productSlug)->first();
            if (! $product) {
                continue;
            }

            $main = array_shift($categorySlugs);
            DB::table('products')->where('id', $product->id)->update(['category_id' => $this->ids[$main]]);

            foreach ($categorySlugs as $extra) {
                DB::table('category_product')->insertOrIgnore([
                    'category_id' => $this->ids[$extra],
                    'product_id' => $product->id,
                ]);
            }
        }

        // Усе, що лишилось у «Мед Вироби» (тепер parfumy), — парфуми ART17.
        // Остео-гелі та «Доктор Лоріс» уже в oda/lor, їх не чіпаємо.
    }

    private function dropOldCategories(): void
    {
        // Старий слаг => куди переїжджають товари, якщо там щось лишилось.
        $drop = [
            'ruki' => 'ruky-ta-nohy',
            'tilo' => 'kosmetika',
            'shkt' => 'medychni-vyroby',
            'stomatologiya' => 'medychni-vyroby',
            'zagalne' => 'medychni-vyroby',
            'zdorovi-dity' => 'korektsiia-fihury',
            'zdorovyj-khrebet' => 'korektsiia-fihury',
            'zdorove-dykhannia' => 'korektsiia-fihury',
            'kompleksi' => 'korektsiia-fihury',
        ];

        foreach ($drop as $slug => $fallback) {
            $row = DB::table('categories')->where('slug', $slug)->first();
            if (! $row) {
                continue;
            }

            $target = $this->ids[$fallback];

            DB::table('products')->where('category_id', $row->id)->update(['category_id' => $target]);
            // Діти, яких ця міграція не знає (додані в адмінці), — під запасну.
            DB::table('categories')->where('parent_id', $row->id)->update(['parent_id' => $target]);
            DB::table('category_product')->where('category_id', $row->id)->delete();
            DB::table('categories')->where('id', $row->id)->delete();
        }
    }

    public function down(): void
    {
        // Дерево правили руками й далі правитимуть в адмінці — відкат не має сенсу.
    }
};
