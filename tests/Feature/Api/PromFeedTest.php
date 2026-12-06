<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleXMLElement;
use Tests\TestCase;

class PromFeedTest extends TestCase
{
    use RefreshDatabase;

    private function feed(): SimpleXMLElement
    {
        $response = $this->get('/api/feeds/prom.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));

        return new SimpleXMLElement($response->getContent());
    }

    public function test_offer_carries_everything_prom_needs(): void
    {
        config(['app.url' => 'https://shop.test', 'app.frontend_url' => 'https://shop.test']);

        // Великі id: щоб звʼязок з батьком не збігся з порядковим номером у списку.
        $parent = Category::factory()->create(['id' => 40, 'parent_id' => null, 'name' => 'Косметика']);
        $child = Category::factory()->create(['parent_id' => $parent->id, 'name' => 'Обличчя']);
        Category::factory()->create(['name' => 'Порожня']);

        $product = Product::factory()->create([
            'category_id' => $child->id,
            'name' => 'Крем & маска',
            'slug' => 'krem-maska',
            'price' => 850,
            'old_price' => 1000,
            'stock' => 7,
            'brand' => 'Pelovit',
            'image' => 'products/a 1.jpg',
            'images' => ['products/a 1.jpg', 'products/b.jpg'],
            'description' => '<p style="color:red">Опис</p><p><a href="https://old.example/x">Інструкція</a></p><p>Див. <a href="#">тут</a></p>',
        ]);

        $shop = $this->feed()->shop;

        // Лише гілка з товаром: батьківська + дочірня, без порожньої категорії.
        $this->assertCount(2, $shop->categories->category);
        $this->assertSame((string) $parent->id, (string) $shop->categories->category[1]['parentId']);

        $offer = $shop->offers->offer[0];
        $this->assertSame((string) $product->id, (string) $offer['id']);
        $this->assertSame('true', (string) $offer['available']);
        $this->assertSame('Крем & маска', (string) $offer->name);
        $this->assertSame('Крем & маска', (string) $offer->name_ua);
        $this->assertSame('850', (string) $offer->price);
        $this->assertSame('1000', (string) $offer->oldprice);
        $this->assertSame('UAH', (string) $offer->currencyId);
        $this->assertSame((string) $child->id, (string) $offer->categoryId);
        $this->assertSame('https://shop.test/product/krem-maska', (string) $offer->url);
        $this->assertSame('7', (string) $offer->quantity_in_stock);
        $this->assertSame('Pelovit', (string) $offer->vendor);

        // Головне фото не дублюється з галереєю, пробіл у назві закодовано.
        $this->assertCount(2, $offer->picture);
        $this->assertSame('https://shop.test/products/a%201.jpg', (string) $offer->picture[0]);

        // Посилання й атрибути прибрано, текст лишився.
        $this->assertSame('<p>Опис</p><p>Див. тут</p>', (string) $offer->description);
        $this->assertSame((string) $offer->description, (string) $offer->description_ua);
    }

    public function test_skips_inactive_and_unpriced_and_marks_out_of_stock(): void
    {
        Product::factory()->inactive()->create();
        Product::factory()->create(['price' => 0]);
        Product::factory()->create(['price' => 300, 'stock' => 0, 'old_price' => 200]);

        $offers = $this->feed()->shop->offers->offer;

        $this->assertCount(1, $offers);
        $this->assertSame('false', (string) $offers[0]['available']);
        // Стара ціна, нижча за поточну, — не знижка.
        $this->assertCount(0, $offers[0]->oldprice);
    }
}
