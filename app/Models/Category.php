<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    use Searchable;

    protected $fillable = ['name', 'slug', 'parent_id', 'image', 'is_active', 'sort_order'];

    /** @var list<string> */
    protected static array $searchColumns = ['name'];

    /** У категорій немає is_featured — нічия розбивається порядком і id. */
    protected static function searchTieBreakers(): array
    {
        return [];
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Id категорії разом з усіма нащадками на будь-якій глибині
     * (дерево тепер на три рівні: PRO → Масаж тіла → Масажні олії).
     *
     * @return list<int>
     */
    public static function subtreeIds(int $rootId): array
    {
        $byParent = static::query()->get(['id', 'parent_id'])->groupBy('parent_id');

        $ids = [];
        $stack = [$rootId];
        while ($stack) {
            $id = array_pop($stack);
            if (in_array($id, $ids, true)) {
                continue; // захист від циклу, якщо в адмінці зробили батьком нащадка
            }
            $ids[] = $id;
            foreach ($byParent->get($id, []) as $child) {
                $stack[] = $child->id;
            }
        }

        return $ids;
    }

    /** «PRO — професійна косметика → Масаж тіла» — щоб в адмінці не плутати однакові назви. */
    public function getPathNameAttribute(): string
    {
        $names = [$this->name];
        $parent = $this->parent;
        $guard = 0;
        while ($parent && $guard++ < 5) {
            array_unshift($names, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' → ', $names);
    }
}
