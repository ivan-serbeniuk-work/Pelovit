<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use XMLWriter;

/**
 * Вивантаження товарів у форматі YML — його імпортує Prom.ua (а також Rozetka,
 * Hotline та інші майданчики, що розуміють «Яндекс.Маркет»-розмітку).
 *
 * Prom забирає файл за посиланням за власним розкладом, тому фід збирається
 * на льоту з бази: ціни й залишки на майданчику не відстають від сайту.
 */
class PromFeedController extends Controller
{
    /** Prom приймає не більше десяти фото на позицію. */
    private const MAX_PICTURES = 10;

    public function __invoke(): Response
    {
        // Товар без ціни Prom опублікує як «ціну уточнюйте» — на вітрині
        // таких не продаємо, тож і на майданчик не віддаємо.
        $products = Product::where('is_active', true)
            ->where('price', '>', 0)
            ->orderBy('id')
            ->get();

        $categories = $this->categoriesFor($products->pluck('category_id')->unique()->all());

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->writeDtd('yml_catalog', null, 'shops.dtd');

        $xml->startElement('yml_catalog');
        $xml->writeAttribute('date', now()->format('Y-m-d H:i'));
        $xml->startElement('shop');

        $xml->writeElement('name', 'Pelovit');
        $xml->writeElement('company', 'Pelovit');
        $xml->writeElement('url', $this->frontendUrl());

        $xml->startElement('currencies');
        $xml->startElement('currency');
        $xml->writeAttribute('id', 'UAH');
        $xml->writeAttribute('rate', '1');
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('categories');
        foreach ($categories as $category) {
            $xml->startElement('category');
            $xml->writeAttribute('id', (string) $category->id);
            if ($category->parent_id && $categories->has($category->parent_id)) {
                $xml->writeAttribute('parentId', (string) $category->parent_id);
            }
            $xml->text($category->name);
            $xml->endElement();
        }
        $xml->endElement();

        $xml->startElement('offers');
        foreach ($products as $product) {
            $this->writeOffer($xml, $product);
        }
        $xml->endElement();

        $xml->endElement(); // shop
        $xml->endElement(); // yml_catalog
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    private function writeOffer(XMLWriter $xml, Product $product): void
    {
        $xml->startElement('offer');
        $xml->writeAttribute('id', (string) $product->id);
        $xml->writeAttribute('available', $product->stock > 0 ? 'true' : 'false');

        // Контент на сайті лише українською, тому обидві мовні версії однакові:
        // без <name> Prom позицію не прийме, без <name_ua> покаже її порожньою
        // в українській версії каталогу.
        $name = $this->cleanText($product->name);
        $xml->writeElement('name', $name);
        $xml->writeElement('name_ua', $name);

        $xml->writeElement('url', $product->publicUrl());
        $xml->writeElement('price', $this->money($product->price));
        if ($product->old_price && $product->old_price > $product->price) {
            $xml->writeElement('oldprice', $this->money($product->old_price));
        }
        $xml->writeElement('currencyId', 'UAH');
        $xml->writeElement('categoryId', (string) $product->category_id);

        foreach ($this->pictures($product) as $picture) {
            $xml->writeElement('picture', $picture);
        }

        if ($product->brand) {
            $xml->writeElement('vendor', $product->brand);
        }
        $xml->writeElement('vendorCode', (string) $product->id);
        $xml->writeElement('quantity_in_stock', (string) max(0, (int) $product->stock));

        $description = $this->cleanHtml((string) $product->description);
        if ($description !== '') {
            foreach (['description', 'description_ua'] as $tag) {
                $xml->startElement($tag);
                $xml->writeCdata($description);
                $xml->endElement();
            }
        }

        $xml->endElement();
    }

    /**
     * Категорії, у яких є товари, разом з усіма їхніми предками — щоб дерево
     * груп на Prom збігалося з каталогом сайту й не тягнуло порожні гілки.
     *
     * @param  list<int|null>  $usedIds
     * @return Collection<int, Category>
     */
    private function categoriesFor(array $usedIds)
    {
        $all = Category::orderBy('parent_id')->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');

        $keep = [];
        foreach ($usedIds as $id) {
            // Лічильник — запобіжник від циклу в parent_id.
            for ($depth = 0; $id && isset($all[$id]) && ! isset($keep[$id]) && $depth < 10; $depth++) {
                $keep[$id] = true;
                $id = $all[$id]->parent_id;
            }
        }

        // filter, а не only(): Eloquent-колекція в only() скидає ключі, і перевірка
        // «чи є батько у фіді» починає звірятися з порядковими номерами.
        return $all->filter(fn (Category $category) => isset($keep[$category->id]));
    }

    /** @return list<string> */
    private function pictures(Product $product): array
    {
        $paths = array_merge([$product->image], $product->images ?? []);
        $paths = array_values(array_unique(array_filter($paths)));
        $base = rtrim((string) config('app.url'), '/');

        return array_map(
            // Кодуємо кожен сегмент окремо: у назвах файлів трапляються пробіли.
            fn (string $path) => preg_match('#^https?://#i', $path)
                ? $path
                : $base.'/'.implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/')))),
            array_slice($paths, 0, self::MAX_PICTURES),
        );
    }

    /**
     * Опис іде як HTML у CDATA. Посилання Prom заборонені правилами майданчика,
     * а в наших описах вони ще й ведуть на старий сайт: абзац із самого лише
     * посилання прибираємо цілком, з решти лишаємо текст.
     */
    private function cleanHtml(string $html): string
    {
        $html = preg_replace('#<p[^>]*>\s*<a\b[^>]*>.*?</a>\s*</p>#isu', '', $html) ?? $html;
        $html = preg_replace('#</?a\b[^>]*>#iu', '', $html) ?? $html;
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><hr><table><thead><tbody><tr><td><th>');
        // Атрибути (style, class з TinyMCE) майданчику не потрібні.
        $html = preg_replace('#<([a-z][a-z0-9]*)\s[^>]*?(/?)>#iu', '<$1$2>', $html) ?? $html;

        return trim(str_replace(']]>', ']]&gt;', $this->stripControlChars($html)));
    }

    private function cleanText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->stripControlChars($text)) ?? $text);
    }

    /** Керівні символи роблять XML невалідним — парсер Prom на них падає. */
    private function stripControlChars(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? $value;
    }

    private function money(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    private function frontendUrl(): string
    {
        return rtrim((string) config('app.frontend_url'), '/');
    }
}
