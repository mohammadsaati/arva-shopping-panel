document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-item-product-variants]');
    if (!section) return;

    const group = section.querySelector('[data-variant-group]');
    const manual = section.querySelector('[data-manual-variant]');

    const updateManualFields = () => {
        manual.disabled = group.value !== '';
    };

    group.addEventListener('change', updateManualFields);
    updateManualFields();
});
