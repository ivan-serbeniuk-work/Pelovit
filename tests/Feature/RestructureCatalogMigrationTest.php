<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Міграція нового дерева каталогу. Головне — жоден товар не пропадає:
 * products.category_id має cascadeOnDelete, а міграція видаляє категорії.
 */
class RestructureCatalogMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runMigration(): void
    {
        $migration = require database_path('migrations/2026_12_06_130100_restructure_catalog_categories.php');
        $migration->up();
    }

    public function test_does_nothing_on_empty_database(): void
    {
        $this->runMigration();

        $this->assertSame(0, Category::count());
    }

    public function test_products_of_removed_categories_survive(): void
    {
        $kosmetika = Category::factory()->create(['slug' => 'kosmetika', 'parent_id' => null]);
        $kompleksi = Category::factory()->create(['slug' => 'kompleksi', 'parent_id' => null]);
        $kids = Category::factory()->create(['slug' => 'zdorovi-dity', 'parent_id' => $kompleksi->id]);
        $slim = Category::factory()->create(['slug' => 'zdorove-skhudnennia', 'parent_id' => $kompleksi->id]);
        $ruki = Category::factory()->create(['slug' => 'ruki', 'parent_id' => $kosmetika->id]);
        Category::factory()->create(['slug' => 'likuvalni', 'parent_id' => null]);

        // Товар, якого міграція не знає, — у категорії, що видаляється.
        $orphan = Product::factory()->create(['category_id' => $kids->id, 'slug' => 'nevidomyi']);
        $slimProduct = Product::factory()->create(['category_id' => $slim->id]);
        $hand = Product::factory()->create(['category_id' => $ruki->id, 'slug' => 'krem-dlia-ruk-hand-cream-100ml']);

        $this->runMigration();

        $this->assertSame(3, Product::count());
        $this->assertDatabaseMissing('categories', ['slug' => 'kompleksi']);
        $this->assertDatabaseMissing('categories', ['slug' => 'ruki']);

        $figure = Category::where('slug', 'korektsiia-fihury')->firstOrFail();
        $this->assertSame($slim->id, $figure->id, 'категорія перейменована, а не створена заново');
        $this->assertSame($kosmetika->id, $figure->parent_id);
        $this->assertSame($figure->id, $orphan->fresh()->category_id);
        $this->assertSame($figure->id, $slimProduct->fresh()->category_id);

        $hands = Category::where('slug', 'ruky-ta-nohy')->firstOrFail();
        $this->assertNull($hands->parent_id);
        $this->assertSame($hands->id, $hand->fresh()->category_id);

        $this->assertDatabaseHas('categories', ['slug' => 'medychni-vyroby', 'name' => 'Медичні вироби']);
        $oils = Category::where('slug', 'pro-masazhni-olii')->firstOrFail();
        $this->assertSame('pro-seriia-majster', $oils->parent->parent->slug);
    }

    public function test_is_safe_to_run_twice(): void
    {
        Category::factory()->create(['slug' => 'kosmetika', 'parent_id' => null]);

        $this->runMigration();
        $count = Category::count();
        $this->runMigration();

        $this->assertSame($count, Category::count());
    }
}
