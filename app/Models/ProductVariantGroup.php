<?php

namespace App\Models;

use App\DTO\Product\ProductVariantGroupData;
use App\DTO\Product\ProductVariantGroupFilterData;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Guarded('id')]
class ProductVariantGroup extends Model
{
    public function colors(): BelongsToMany
    {
        return $this->belongsToMany(Color::class, 'product_variant_group_colors', 'group_id');
    }

    public function sizes(): BelongsToMany
    {
        return $this->belongsToMany(Size::class, 'product_variant_group_sizes', 'group_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'variant_group_id');
    }

    public static function filter(ProductVariantGroupFilterData $filters): Paginator
    {
        $sorts = array_intersect_key($filters->sorts, array_flip(['id', 'name']));

        $query = self::query()
            ->with(['colors', 'sizes'])
            ->when($filters->search !== null && $filters->search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$filters->search}%"))
            ->when($filters->colorId !== null, fn (Builder $query) => $query->whereHas('colors', fn (Builder $colors) => $colors->whereKey($filters->colorId)))
            ->when($filters->sizeId !== null, fn (Builder $query) => $query->whereHas('sizes', fn (Builder $sizes) => $sizes->whereKey($filters->sizeId)));

        foreach ($sorts ?: ['id' => 'desc'] as $column => $direction) {
            $query->orderBy($column, $direction);
        }

        return $query->orderBy('id')
            ->simplePaginate(perPage: $filters->perPage, page: $filters->page)
            ->withQueryString();
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function details(int $groupId): self
    {
        return self::query()->with(['colors', 'sizes'])->findOrFail($groupId);
    }

    public static function createGroup(ProductVariantGroupData $data): self
    {
        return DB::transaction(function () use ($data): self {
            $group = new self();
            $group->persist($data);

            return $group;
        });
    }

    public static function updateGroup(int $groupId, ProductVariantGroupData $data): void
    {
        DB::transaction(function () use ($groupId, $data): void {
            self::query()->lockForUpdate()->findOrFail($groupId)->persist($data);
        });
    }

    public static function withLockedOptions(int $groupId): ?self
    {
        return DB::transaction(fn () => self::query()->with(['colors', 'sizes'])->lockForUpdate()->find($groupId));
    }

    private function persist(ProductVariantGroupData $data): void
    {
        $this->name = $data->name;
        $this->save();
        $this->colors()->sync($data->colorIds);
        $this->sizes()->sync($data->sizeIds);
    }
}
