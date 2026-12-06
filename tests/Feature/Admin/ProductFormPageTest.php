<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\MoonShine\Resources\Product\ProductResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use Tests\TestCase;

class ProductFormPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): MoonshineUser
    {
        return MoonshineUser::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('secret'),
            'moonshine_user_role_id' => 1,
        ]);
    }

    public function test_description_and_instruction_use_html_editor(): void
    {
        $product = Product::factory()->create([
            'description' => '<p>Опис</p>',
            'instruction' => '<p>Склад</p>',
        ]);

        $response = $this->actingAs($this->admin(), 'moonshine')
            ->get(app(ProductResource::class)->getFormPageUrl($product->id))
            ->assertOk();

        // Редактор підвантажується разом зі сторінкою…
        $response->assertSee('moonshine-tinymce/tinymce.min.js', false);
        // …і прив'язаний саме до цих двох полів.
        $response->assertSee('name="description"', false);
        $response->assertSee('name="instruction"', false);
        $response->assertSee('Інструкція');
    }

    /**
     * MoonShine приклеює dir до значення поля, тож dir мусить збігатися з
     * тим, де файли лежать насправді, інакше в адмінці — биті картинки.
     */
    public function test_image_url_matches_stored_path(): void
    {
        $product = Product::factory()->create(['image' => 'products/krem.jpg']);

        $this->actingAs($this->admin(), 'moonshine')
            ->get(app(ProductResource::class)->getFormPageUrl($product->id))
            ->assertOk()
            ->assertSee('/products/krem.jpg', false)
            ->assertDontSee('/products/products/krem.jpg', false);
    }

    public function test_extra_categories_are_saved_and_shown_with_full_path(): void
    {
        $face = Category::factory()->create(['parent_id' => null, 'name' => 'Догляд за обличчям']);
        $spf = Category::factory()->create(['parent_id' => $face->id, 'name' => 'SPF']);
        $pigment = Category::factory()->create(['parent_id' => $face->id, 'name' => 'Пігментація']);
        $product = Product::factory()->create(['category_id' => $spf->id]);

        $admin = $this->admin();

        $this->actingAs($admin, 'moonshine')
            ->get(app(ProductResource::class)->getFormPageUrl($product->id))
            ->assertOk()
            ->assertSee('Додаткові категорії')
            ->assertSee('Догляд за обличчям → Пігментація');

        $this->actingAs($admin, 'moonshine')->put(
            "/admin/resource/product-resource/crud/{$product->getKey()}",
            [
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => 100,
                'stock' => 1,
                'category_id' => $spf->id,
                'categories' => [$pigment->id],
            ],
        );

        $this->assertEquals([$pigment->id], $product->fresh()->categories->pluck('id')->all());
        $this->assertSame($spf->id, $product->fresh()->category_id);
    }
}
