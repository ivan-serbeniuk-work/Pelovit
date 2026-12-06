<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Дерево каталогу на три рівні й додаткові категорії товару (грудень 2026).
 */
class CatalogTreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_third_level_is_returned_and_counted(): void
    {
        $pro = Category::factory()->create(['parent_id' => null, 'slug' => 'pro']);
        $massage = Category::factory()->create(['parent_id' => $pro->id, 'slug' => 'masazh']);
        $oils = Category::factory()->create(['parent_id' => $massage->id, 'slug' => 'olii']);

        Product::factory(2)->create(['category_id' => $oils->id]);

        $root = collect($this->getJson('/api/catalog')->json('categories'))->firstWhere('id', $pro->id);

        $this->assertSame(2, $root['products_count']);
        $this->assertSame(2, $root['children'][0]['products_count']);
        $this->assertSame('olii', $root['children'][0]['children'][0]['slug']);
        $this->assertArrayNotHasKey('product_ids', $root);
    }

    public function test_filtering_by_root_includes_grandchildren(): void
    {
        $pro = Category::factory()->create(['parent_id' => null, 'slug' => 'pro']);
        $massage = Category::factory()->create(['parent_id' => $pro->id]);
        $oils = Category::factory()->create(['parent_id' => $massage->id]);
        $product = Product::factory()->create(['category_id' => $oils->id]);
        Product::factory()->create(); // з іншої категорії

        $ids = collect($this->getJson('/api/catalog?category=pro')->json('products.data'))->pluck('id');

        $this->assertEquals([$product->id], $ids->all());
    }

    public function test_product_shows_up_in_extra_category_and_is_counted_once(): void
    {
        $face = Category::factory()->create(['parent_id' => null, 'slug' => 'face']);
        $spf = Category::factory()->create(['parent_id' => $face->id, 'slug' => 'spf']);
        $pigment = Category::factory()->create(['parent_id' => $face->id, 'slug' => 'pigment']);

        $cream = Product::factory()->create(['category_id' => $spf->id]);
        $cream->categories()->attach($pigment->id);

        $ids = collect($this->getJson('/api/catalog?category=pigment')->json('products.data'))->pluck('id');
        $this->assertEquals([$cream->id], $ids->all());

        $root = collect($this->getJson('/api/catalog')->json('categories'))->firstWhere('id', $face->id);
        $this->assertSame(1, $root['products_count'], 'товар у двох підкатегоріях не рахується двічі');
        $this->assertSame(1, collect($root['children'])->firstWhere('slug', 'pigment')['products_count']);
    }

    public function test_root_categories_endpoint_for_footer(): void
    {
        $b = Category::factory()->create(['parent_id' => null, 'sort_order' => 2, 'name' => 'B']);
        $a = Category::factory()->create(['parent_id' => null, 'sort_order' => 1, 'name' => 'A']);
        Category::factory()->create(['parent_id' => $a->id]);
        Category::factory()->create(['parent_id' => null, 'is_active' => false]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson([
                ['id' => $a->id, 'name' => 'A', 'slug' => $a->slug],
                ['id' => $b->id, 'name' => 'B', 'slug' => $b->slug],
            ]);
    }
}
