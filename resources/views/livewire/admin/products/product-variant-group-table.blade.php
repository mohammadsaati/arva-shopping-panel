<div>
    <x-admin.filter-panel :active-count="$activeFilterCount">
        <x-admin.filter-search label="نام گروه" placeholder="جست‌وجوی نام گروه..." />
        <x-admin.filter-select label="رنگ" wire:model.live="colorId">
            @foreach ($colors as $id => $label)
                <option value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </x-admin.filter-select>
        <x-admin.filter-select label="سایز" wire:model.live="sizeId">
            @foreach ($sizes as $id => $label)
                <option value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </x-admin.filter-select>
    </x-admin.filter-panel>

    <x-datatable title="فهرست گروه‌های رنگ و سایز">
        <x-slot:actions>
            <x-button href="{{ route('admin.product-variant-groups.create') }}" size="sm" icon="ki-filled ki-plus">افزودن گروه</x-button>
        </x-slot:actions>
        <x-slot:head>
            <x-datatable-heading sortable sort="id" :sort-by="$sortBy" :sort-dir="$sortDir">شناسه</x-datatable-heading>
            <x-datatable-heading sortable sort="name" :sort-by="$sortBy" :sort-dir="$sortDir">نام گروه</x-datatable-heading>
            <x-datatable-heading>رنگ‌ها</x-datatable-heading>
            <x-datatable-heading>سایزها</x-datatable-heading>
            <x-datatable-heading class="text-end">عملیات</x-datatable-heading>
        </x-slot:head>

        @forelse ($groups as $group)
            <tr wire:key="variant-group-{{ $group->id }}" class="border-b border-gray-100">
                <td class="px-5 py-3">{{ $group->id }}</td>
                <td class="px-5 py-3 font-medium">{{ $group->name }}</td>
                <td class="px-5 py-3">{{ $group->colors->pluck('name')->implode('، ') }}</td>
                <td class="px-5 py-3">{{ $group->sizes->pluck('value')->implode('، ') }}</td>
                <td class="px-5 py-3 text-end">
                    <x-button href="{{ route('admin.product-variant-groups.edit', $group->id) }}" variant="light" size="sm" icon="ki-filled ki-notepad-edit">ویرایش</x-button>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-12 text-center text-gray-500">گروهی پیدا نشد.</td></tr>
        @endforelse
    </x-datatable>

    <x-pagination-bar :paginator="$groups" :per-page="$perPage" :per-page-options="$perPageOptions" />
</div>
