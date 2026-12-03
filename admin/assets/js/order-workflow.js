document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.admin-order-weigh-form').forEach(form => {
        const input = form.querySelector('[name="weight_load"]');
        const preview = document.querySelector(`[data-price-preview="${CSS.escape(form.querySelector('[name="order_id"]').value)}"]`);
        if (!input || !preview) return;
        const price = Number(form.dataset.unitPrice || 0);
        const divisor = Number(form.dataset.unitDivisor || 1);
        const addonTotal = Number(form.dataset.addonTotal || 0);
        input.addEventListener('input', () => {
            const weight = Number(input.value);
            const serviceTotal = divisor > 1 ? Math.ceil(weight / divisor) * price : weight * price;
            preview.textContent = Number.isFinite(weight) && weight > 0
                ? `₱${(serviceTotal + addonTotal).toFixed(2)}`
                : '—';
        });
    });
});
