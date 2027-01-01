<x-panel-layout :title="$group ? 'ویرایش گروه رنگ و سایز' : 'افزودن گروه رنگ و سایز'">
    <x-card.form
        :action="$group ? route('admin.product-variant-groups.update', $group->id) : route('admin.product-variant-groups.store')"
        :method="$group ? 'PUT' : 'POST'"
        class="admin-editor-form"
        :cancel="['title' => 'انصراف', 'to' => route('admin.product-variant-groups.index')]"
        :submit="['title' => 'ذخیره گروه']"
    >
        <x-admin.form-intro
            title="گروه رنگ و سایز"
            description="مشتری هنگام خرید یک رنگ و یک سایز از این گروه انتخاب می‌کند."
            icon="ki-filled ki-package"
        />
        <div class="admin-form-layout admin-form-layout--single">
            <div class="admin-form-main">
                <x-admin.form-section title="اعضای گروه" description="نام گروه و دست‌کم یک رنگ و یک سایز را انتخاب کنید.">
                    <x-form.input name="name" label="نام گروه" :value="$group?->name" required />
                    <x-form.select2 name="color_ids" label="رنگ‌ها" :options="$colors" :selected="$group?->colors->modelKeys()" multiple required />
                    @error('color_ids.*')
                        <p class="text-xs text-danger" role="alert">{{ $message }}</p>
                    @enderror
                    <x-form.select2 name="size_ids" label="سایزها" :options="$sizes" :selected="$group?->sizes->modelKeys()" multiple required />
                    @error('size_ids.*')
                        <p class="text-xs text-danger" role="alert">{{ $message }}</p>
                    @enderror
                </x-admin.form-section>
            </div>
        </div>
    </x-card.form>
</x-panel-layout>
