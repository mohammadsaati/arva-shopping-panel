<?php

namespace App\Http\Controllers\Admin;

use App\DTO\Product\ProductVariantGroupData;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAdminProductVariantGroupRequest;
use App\Services\Contracts\ProductVariantGroupServiceInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProductVariantGroupController extends Controller
{
    public function __construct(private readonly ProductVariantGroupServiceInterface $groups) {}

    public function index(): View
    {
        return view('admin.product-variant-groups.index');
    }

    public function create(): View
    {
        return view('admin.product-variant-groups.form', [
            ...$this->groups->formOptions(),
            'group' => null,
        ]);
    }

    public function store(SaveAdminProductVariantGroupRequest $request): RedirectResponse
    {
        $this->groups->create(new ProductVariantGroupData(
            name: $request->string('name')->value(),
            colorIds: array_map('intval', $request->array('color_ids')),
            sizeIds: array_map('intval', $request->array('size_ids')),
        ));

        return redirect()->route('admin.product-variant-groups.index')
            ->with('success', 'گروه رنگ و سایز ایجاد شد.');
    }

    public function edit(string $groupId): View
    {
        return view('admin.product-variant-groups.form', [
            ...$this->groups->formOptions(),
            'group' => $this->groups->details((int) $groupId),
        ]);
    }

    public function update(SaveAdminProductVariantGroupRequest $request, string $groupId): RedirectResponse
    {
        $this->groups->update((int) $groupId, new ProductVariantGroupData(
            name: $request->string('name')->value(),
            colorIds: array_map('intval', $request->array('color_ids')),
            sizeIds: array_map('intval', $request->array('size_ids')),
        ));

        return redirect()->route('admin.product-variant-groups.index')
            ->with('success', 'گروه رنگ و سایز ویرایش شد.');
    }
}
