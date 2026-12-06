<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CatalogApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = $this->categoryTree();

        $categoryIds = [];
        if ($request->category) {
            $cat = Category::where('slug', $request->category)->first();
            if ($cat) {
                $categoryIds = Category::subtreeIds($cat->id);
            }
        }

        $products = Product::where('is_active', true)
            ->with('category')
            ->when($categoryIds, fn ($q) => $q->inCategories($categoryIds))
            ->search($request->query('q'))
            ->when($request->brand, fn ($q, $brand) => $q->where('brand', $brand))
            ->when($request->min_price, fn ($q, $min) => $q->where('price', '>=', $min))
            ->when($request->max_price, fn ($q, $max) => $q->where('price', '<=', $max))
            ->when($request->boolean('on_sale'), fn ($q) => $q->whereNotNull('old_price')->whereColumn('old_price', '>', 'price'))
            // Явний вибір користувача головніший за релевантність; якщо
            // сортування не задано, але є пошук — сортуємо за збігом.
            // Без жодного ORDER BY (як було раніше) порядок визначало
            // сховище, і той самий товар міг з'явитися на двох сторінках.
            ->when(
                $request->sort,
                function ($q, $sort) {
                    match ($sort) {
                        'price_asc' => $q->orderBy('price'),
                        'price_desc' => $q->orderByDesc('price'),
                        'new' => $q->orderByDesc('created_at'),
                        default => $q->orderByDesc('is_featured'),
                    };

                    $q->orderBy('id');
                },
                fn ($q) => $request->filled('q')
                    ? $q->orderByRelevance($request->query('q'))
                    : $q->orderByDesc('is_featured')->orderBy('id'),
            )
            ->paginate(12)
            ->withQueryString();

        $brands = Product::where('is_active', true)
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        // Реальні межі цін — підказка під полями «від / до».
        // Нульові ціни (товар-подарунок) до мінімуму не беремо.
        $priceRange = Product::where('is_active', true)
            ->where('price', '>', 0)
            ->selectRaw('MIN(price) as min, MAX(price) as max')
            ->first();

        return response()->json([
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands,
            'price_range' => [
                'min' => (int) floor((float) ($priceRange->min ?? 0)),
                'max' => (int) ceil((float) ($priceRange->max ?? 0)),
            ],
            // (object) обовʼязково: порожній PHP-масив серіалізується в JSON як
            // [], і на вітрині filters.sort потрапляє в Array.prototype.sort —
            // тобто «фільтр» виглядає застосованим, хоча його немає.
            'filters' => (object) $request->only(['category', 'sort', 'brand', 'min_price', 'max_price', 'q']),
        ]);
    }

    /**
     * Активні категорії деревом (до будь-якої глибини) з кількістю товарів.
     * Лічильник — унікальні товари піддерева з урахуванням додаткових
     * категорій: товар у «SPF» і «Пігментації» в «Догляді за обличчям»
     * рахується один раз. Вітрина за ним не веде в порожню видачу.
     */
    private function categoryTree(): Collection
    {
        $all = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $byParent = $all->groupBy(fn (Category $c) => $c->parent_id ?? 0);

        $activeProducts = Product::where('is_active', true)->pluck('category_id', 'id');

        /** @var array<int, array<int, true>> $own категорія => [товар => true] */
        $own = [];
        foreach ($activeProducts as $productId => $categoryId) {
            $own[$categoryId][$productId] = true;
        }
        DB::table('category_product')
            ->whereIn('product_id', $activeProducts->keys())
            ->get(['category_id', 'product_id'])
            ->each(function ($row) use (&$own) {
                $own[$row->category_id][$row->product_id] = true;
            });

        $build = function (int $parentId, int $depth) use (&$build, $byParent, $own): Collection {
            return $byParent->get($parentId, collect())->values()->map(
                function (Category $category) use ($build, $depth, $own) {
                    $children = $depth < 5 ? $build($category->id, $depth + 1) : collect();

                    $products = $own[$category->id] ?? [];
                    foreach ($children as $child) {
                        $products += $child->getAttribute('product_ids');
                    }

                    $category->setRelation('children', $children);
                    $category->setAttribute('product_ids', $products);
                    $category->setAttribute('products_count', count($products));

                    return $category;
                }
            );
        };

        $tree = $build(0, 0);

        // product_ids — лише для підрахунку, у JSON не віддаємо.
        $strip = function (Collection $nodes) use (&$strip): void {
            foreach ($nodes as $node) {
                $node->offsetUnset('product_ids');
                $strip($node->children);
            }
        };
        $strip($tree);

        return $tree;
    }
}
