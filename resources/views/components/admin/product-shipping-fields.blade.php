@props(['cityOptions' => [], 'priceName' => 'shipping_price'])

@php($shippingEnabled = (bool) old('shipping_enabled', false))

<div class="grid gap-5" data-product-shipping>
    <input type="hidden" name="shipping_enabled" value="0">
    <x-form.toggle
        name="shipping_enabled"
        label="ثبت هزینه ارسال"
        hint="وقتی خاموش باشد، هزینه ارسال این محصول صفر است."
        role="switch"
        aria-controls="product-shipping-fields"
        data-product-shipping-toggle
    />

    <fieldset id="product-shipping-fields" class="min-w-0" data-product-shipping-fields @if (! $shippingEnabled) hidden disabled @endif>
        <legend class="sr-only">هزینه‌های ارسال</legend>
        <div class="grid gap-5">
            <x-form.input :name="$priceName" label="هزینه ارسال پیش‌فرض (تومان)" type="number" min="0" dir="ltr" value="0" />
            <x-admin.product-city-rates :city-options="$cityOptions" />
        </div>
    </fieldset>
</div>
