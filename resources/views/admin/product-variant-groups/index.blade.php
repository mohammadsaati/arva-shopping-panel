<x-panel-layout title="گروه‌های رنگ و سایز" sub-title="گروه‌های قابل انتخاب هنگام ساخت آیتم را مدیریت کنید.">
    @if (session('success'))
        <x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>
    @endif

    <livewire:admin.products.product-variant-group-table />
</x-panel-layout>
