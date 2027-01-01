<?php

namespace App\Livewire\Admin\Products;

use App\DTO\Product\ProductVariantGroupFilterData;
use App\Livewire\Concerns\EnsuresAdminIsAuthenticated;
use App\Services\Contracts\ProductVariantGroupServiceInterface;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ProductVariantGroupTable extends Component
{
    use EnsuresAdminIsAuthenticated;
    use WithPagination;

    private const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    public string $search = '';

    public string $colorId = '';

    public string $sizeId = '';

    public string $sortBy = 'id';

    public string $sortDir = 'desc';

    public int $perPage = 15;

    protected ProductVariantGroupServiceInterface $groups;

    public function boot(ProductVariantGroupServiceInterface $groups): void
    {
        $this->groups = $groups;
    }

    public function updated(string $property): void
    {
        if ($property === 'perPage' && ! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->reset('perPage');
        }

        if (in_array($property, ['search', 'colorId', 'sizeId', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function sort(string $column): void
    {
        if (! in_array($column, ['id', 'name'], true)) {
            return;
        }

        $this->sortDir = $this->sortBy === $column && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortBy = $column;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'colorId', 'sizeId');
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.admin.products.product-variant-group-table', [
            ...$this->groups->formOptions(),
            'groups' => $this->groups->filter(new ProductVariantGroupFilterData(
                search: trim($this->search),
                colorId: ctype_digit($this->colorId) ? (int) $this->colorId : null,
                sizeId: ctype_digit($this->sizeId) ? (int) $this->sizeId : null,
                perPage: $this->perPage,
                page: $this->getPage(),
                sorts: [$this->sortBy => $this->sortDir],
            )),
            'activeFilterCount' => (int) ($this->search !== '') + (int) ($this->colorId !== '') + (int) ($this->sizeId !== ''),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }
}
