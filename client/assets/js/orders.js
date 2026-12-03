const cancelModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#cancelOrderModal'));
const messageModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#orderMessageModal'));
const trackingLabel = document.querySelector('#cancel-order-tracking');
const confirmButton = document.querySelector('#confirm-cancel-order');
const messageBody = document.querySelector('#order-message-body');
let selectedOrderId = null;

document.querySelectorAll('.order-cancel-button').forEach(button => button.addEventListener('click', () => {
    selectedOrderId = Number(button.dataset.orderId);
    trackingLabel.textContent = button.dataset.tracking;
    cancelModal.show();
}));

confirmButton.addEventListener('click', async () => {
    if (!selectedOrderId) return;
    confirmButton.disabled = true;
    const body = new FormData();
    body.set('csrf_token', document.querySelector('#booking-form').dataset.csrf);
    body.set('order_id', String(selectedOrderId));
    try {
        const base = document.querySelector('#customer-machine-grid').dataset.book;
        const endpoint = new URL(base, window.location.href);
        endpoint.searchParams.set('action', 'cancel-order');
        const response = await fetch(`${endpoint.pathname}${endpoint.search}`, {method:'POST', body, credentials:'same-origin', headers:{Accept:'application/json'}});
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'The booking could not be cancelled.');
        cancelModal.hide();
        messageBody.textContent = result.message;
        document.querySelector('#orderMessageTitle').textContent = 'Booking cancelled';
        setTimeout(() => { messageModal.show(); }, 200);
        messageModal._element.addEventListener('hidden.bs.modal', () => window.location.reload(), {once:true});
    } catch (error) {
        cancelModal.hide();
        messageBody.textContent = error.message || 'The booking could not be cancelled. Please try again.';
        document.querySelector('#orderMessageTitle').textContent = 'Cancellation not completed';
        setTimeout(() => messageModal.show(), 200);
    } finally {
        confirmButton.disabled = false;
        selectedOrderId = null;
    }
});
