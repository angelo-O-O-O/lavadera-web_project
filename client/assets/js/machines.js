const machineGrid = document.querySelector('#customer-machine-grid');
const machineMessage = document.querySelector('#customer-machine-message');
const bookingForm = document.querySelector('#booking-form');
const bookingModalElement = document.querySelector('#serviceBookingModal');
const bookingResult = document.querySelector('#booking-result');
const servicesContainer = document.querySelector('#booking-services');
const addonsContainer = document.querySelector('#booking-addons');
const queuePreview = document.querySelector('#booking-queue-preview');
const deliveryAddressField = document.querySelector('#delivery-address-field');
const deliveryParts = ['#delivery-barangay', '#delivery-street', '#delivery-house', '#delivery-landmark'].map((selector) => document.querySelector(selector));
const scheduleLabel = document.querySelector('#booking-schedule-label');
const scheduleDateInput = document.querySelector('#booking-schedule-date');
const scheduleSlotInput = document.querySelector('#booking-schedule-slot');
const timePickerToggle = document.querySelector('#booking-time-picker-toggle');
const timePopover = document.querySelector('#booking-time-popover');
const timeHourSelect = document.querySelector('#time-hour-select');
const timeMinuteSelect = document.querySelector('#time-minute-select');
const timePeriodSelect = document.querySelector('#time-period-select');
const timeOkButton = document.querySelector('#booking-time-ok');
const timeCancelButton = document.querySelector('#booking-time-cancel');
const bookingReview = document.querySelector('#booking-review');
const successMessage = document.querySelector('#booking-success-message');
const nextButton = document.querySelector('#booking-next');
const backButton = document.querySelector('#booking-back');
const submitButton = document.querySelector('#booking-submit');
const bookingActions = document.querySelector('[data-booking-actions]');
const bookingSteps = [...document.querySelectorAll('.booking-step')];
const bookingModal = window.bootstrap.Modal.getOrCreateInstance(bookingModalElement);

function path(url) {
    const parsed = new URL(url, window.location.href);
    return `${parsed.pathname}${parsed.search}`;
}

const api = {
    machines: path(machineGrid.dataset.url),
    services: path(machineGrid.dataset.services),
    addons: path(machineGrid.dataset.addons),
    preview: path(machineGrid.dataset.preview),
    book: path(machineGrid.dataset.book)
};

let currentStep = 1;
let services = [];
let addons = [];
let selectedServiceId = '';
let addonQuantities = {};
let timeConfirmed = true;
const isMachinesPage = Boolean(document.querySelector('#machine-status'));

function todayIsoDate() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function parseTime12h(timeStr) {
    const match = String(timeStr || '').trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
    if (!match) return null;
    let hour = parseInt(match[1], 10);
    const minute = parseInt(match[2], 10);
    const period = match[3].toUpperCase();
    if (hour < 1 || hour > 12 || minute < 0 || minute > 59) return null;
    if (period === 'AM') {
        if (hour === 12) hour = 0;
    } else if (hour !== 12) {
        hour += 12;
    }
    return { hour, minute, hour12: parseInt(match[1], 10), minuteStr: String(minute).padStart(2, '0'), period };
}

function isPastTimeForDate(dateStr, timeStr) {
    const selectedDate = String(dateStr || '').trim();
    if (!selectedDate) return false;
    const today = todayIsoDate();
    if (selectedDate < today) return true;
    if (selectedDate > today) return false;

    const parsed = parseTime12h(timeStr);
    if (!parsed) return false;

    const now = new Date();
    const chosenMinutes = parsed.hour * 60 + parsed.minute;
    const nowMinutes = now.getHours() * 60 + now.getMinutes();
    return chosenMinutes < nowMinutes;
}

function nextAvailableTime12h() {
    const now = new Date();
    let totalMinutes = now.getHours() * 60 + now.getMinutes();
    if (totalMinutes >= 24 * 60) totalMinutes = 24 * 60 - 1;
    const hour24 = Math.floor(totalMinutes / 60);
    const minute = totalMinutes % 60;
    const period = hour24 >= 12 ? 'PM' : 'AM';
    const hour12 = hour24 % 12 === 0 ? 12 : hour24 % 12;
    return `${hour12}:${String(minute).padStart(2, '0')} ${period}`;
}

function syncScheduleMinDate() {
    if (!scheduleDateInput) return;
    const minDate = todayIsoDate();
    scheduleDateInput.min = minDate;
    if (!scheduleDateInput.value || scheduleDateInput.value < minDate) {
        scheduleDateInput.value = minDate;
    }
    if (scheduleDateInput.value === minDate && scheduleSlotInput && isPastTimeForDate(scheduleDateInput.value, scheduleSlotInput.value)) {
        scheduleSlotInput.value = nextAvailableTime12h();
    }
}

function syncScheduleLabel(method) {
    if (!scheduleLabel) return;
    scheduleLabel.textContent = method === 'Delivery'
        ? 'Preferred delivery date & time'
        : 'Preferred pickup date & time';
}

function initMinuteOptions() {
    if (!timeMinuteSelect || timeMinuteSelect.options.length > 0) return;
    for (let m = 0; m < 60; m += 1) {
        const padded = String(m).padStart(2, '0');
        const option = document.createElement('option');
        option.value = padded;
        option.textContent = padded;
        if (m === 0) option.selected = true;
        timeMinuteSelect.append(option);
    }
}

function syncPickerFromInput() {
    initMinuteOptions();
    const dateVal = scheduleDateInput?.value || todayIsoDate();
    let raw = String(scheduleSlotInput?.value || '8:00 AM').trim();
    if (isPastTimeForDate(dateVal, raw)) {
        raw = nextAvailableTime12h();
        if (scheduleSlotInput) scheduleSlotInput.value = raw;
    }
    const parsed = parseTime12h(raw);
    if (!parsed) return;
    if (timeHourSelect) timeHourSelect.value = String(parsed.hour12);
    if (timeMinuteSelect) timeMinuteSelect.value = parsed.minuteStr;
    if (timePeriodSelect) timePeriodSelect.value = parsed.period;
}

function openTimePopover() {
    if (!timePopover) return;
    syncPickerFromInput();
    timeConfirmed = false;
    timePopover.hidden = false;
    timePickerToggle?.setAttribute('aria-expanded', 'true');
    updateReview();
}

function closeTimePopover() {
    if (!timePopover) return;
    timePopover.hidden = true;
    timePickerToggle?.setAttribute('aria-expanded', 'false');
}

function scheduleSummaryText() {
    const dateVal = scheduleDateInput?.value || todayIsoDate();
    const timeVal = scheduleSlotInput?.value || '8:00 AM';
    return `${dateVal} · ${timeVal}`;
}

function validateScheduleSelection() {
    if (!timeConfirmed) {
        return 'Press OK on the time picker to confirm your selected time before placing your booking.';
    }

    const dateVal = scheduleDateInput?.value || todayIsoDate();
    let timeVal = scheduleSlotInput?.value || '8:00 AM';

    if (dateVal < todayIsoDate()) {
        return 'Select today or a future date.';
    }
    if (isPastTimeForDate(dateVal, timeVal)) {
        const updatedTime = nextAvailableTime12h();
        if (scheduleSlotInput) scheduleSlotInput.value = updatedTime;
        updateReview();
        timeVal = updatedTime;
        if (isPastTimeForDate(dateVal, timeVal)) {
            return 'Selected time has already passed for today. Choose a current or later time, or pick a future date.';
        }
    }
    return '';
}

function escapeHtml(value) {
    const node = document.createElement('span');
    node.textContent = String(value ?? '');
    return node.innerHTML;
}

function machineState(value) {
    const key = String(value || '').trim().toLowerCase().replace(/[_-]+/g, ' ');
    const states = {
        available: ['Available', 'is-available'],
        'in use': ['In use', 'is-in-use'],
        occupied: ['In use', 'is-in-use'],
        running: ['In use', 'is-in-use'],
        busy: ['In use', 'is-in-use'],
        maintenance: ['Maintenance', 'is-maintenance'],
        offline: ['Offline', 'is-offline'],
        error: ['Offline', 'is-offline']
    };
    return states[key] || ['Status unknown', 'is-unknown'];
}

function machinePhoto(picture) {
    const base = machineGrid.dataset.imageBase;
    const fallback = new URL('img/machine.png', base);
    try {
        const image = new URL(String(picture || 'img/machine.png').replace(/^\/+/, ''), base);
        return image.origin === fallback.origin ? image.href : fallback.href;
    } catch {
        return fallback.href;
    }
}

function renderMachines(machines) {
    if (!machines.length) {
        machineGrid.innerHTML = '<p class="customer-machine-message">No machines have been registered yet.</p>';
        return;
    }
    const fragment = document.createDocumentFragment();
    machines.forEach((machine) => {
        const [label, className] = machineState(machine.status);
        const card = document.createElement('article');
        card.className = 'customer-machine-item';
        const image = document.createElement('img');
        image.className = 'customer-machine-picture';
        image.src = machinePhoto(machine.picture);
        image.alt = '';
        image.loading = 'lazy';
        const details = document.createElement('div');
        details.className = 'customer-machine-details';
        const name = document.createElement('strong');
        name.textContent = machine.machine_name || `Machine ${machine.machine_id}`;
        const type = document.createElement('span');
        type.className = 'customer-machine-type';
        type.textContent = machine.machine_type || 'Laundry machine';
        const status = document.createElement('span');
        status.className = `customer-machine-pill ${className}`;
        const dot = document.createElement('i');
        dot.setAttribute('aria-hidden', 'true');
        status.append(dot, document.createTextNode(label));
        details.append(name, type, status);
        card.append(image, details);
        fragment.append(card);
    });
    machineGrid.replaceChildren(fragment);
}

async function refreshMachines() {
    try {
        const response = await fetch(api.machines, { cache: 'no-store', headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        const machines = await response.json();
        if (!Array.isArray(machines)) throw new Error();
        renderMachines(machines);
        if (machineMessage) machineMessage.textContent = 'Availability is set by the shop team.';
    } catch {}
    finally {
        if (isMachinesPage) window.setTimeout(refreshMachines, 5000);
    }
}

function money(value) {
    return `₱${Number(value || 0).toFixed(2)}`;
}

function renderServices() {
    servicesContainer.replaceChildren();
    if (!services.length) {
        servicesContainer.innerHTML = '<p class="text-body-secondary">No services are available right now.</p>';
        return;
    }
    services.forEach((service) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'booking-service-card';
        button.dataset.serviceId = service.service_id;
        button.setAttribute('aria-pressed', 'false');
        const unit = { per_kg: 'per kg', per_5kg: 'per 5 kg', per_7kg: 'per 7 kg' }[service.pricing_unit] || service.pricing_unit;
        button.innerHTML = `<span class="booking-service-check" aria-hidden="true"></span><strong>${escapeHtml(service.service_name)}</strong><span class="booking-service-description">${escapeHtml(service.description || '')}</span><span class="booking-service-price">${money(service.price)} <small>${escapeHtml(unit)}</small></span>`;
        button.addEventListener('click', () => {
            selectedServiceId = String(service.service_id);
            servicesContainer.querySelectorAll('.booking-service-card').forEach((card) => {
                const selected = card.dataset.serviceId === selectedServiceId;
                card.classList.toggle('is-selected', selected);
                card.setAttribute('aria-pressed', String(selected));
            });
        });
        servicesContainer.append(button);
    });
}

function getAddonQty(addonId) {
    return Math.max(0, parseInt(addonQuantities[String(addonId)] ?? 0, 10) || 0);
}

function setAddonQty(addonId, qty) {
    const cleanQty = Math.max(0, Math.min(99, parseInt(qty, 10) || 0));
    addonQuantities[String(addonId)] = cleanQty;
    const card = addonsContainer.querySelector(`[data-addon-id="${Number(addonId)}"]`);
    if (card) {
        const countEl = card.querySelector('.addon-qty-value');
        if (countEl) countEl.textContent = String(cleanQty);
        card.classList.toggle('has-qty', cleanQty > 0);
    }
    updateReview();
}

function renderAddons() {
    addonsContainer.replaceChildren();
    if (!addons.length) {
        addonsContainer.innerHTML = '<p class="text-body-secondary">No add-ons are available.</p>';
        return;
    }
    addons.forEach((addon) => {
        const id = Number(addon.addon_id);
        const qty = getAddonQty(id);
        const item = document.createElement('div');
        item.className = `booking-addon-card addon-qty-card${qty > 0 ? ' has-qty' : ''}`;
        item.dataset.addonId = String(id);
        item.innerHTML = `
            <div class="addon-qty-info">
                <strong>${escapeHtml(addon.addon_name)}</strong>
                <small>${money(addon.price)} each</small>
            </div>
            <div class="addon-qty-controls" role="group" aria-label="Quantity for ${escapeHtml(addon.addon_name)}">
                <button type="button" class="addon-qty-btn addon-qty-minus" aria-label="Decrease ${escapeHtml(addon.addon_name)}">−</button>
                <span class="addon-qty-value">${qty}</span>
                <button type="button" class="addon-qty-btn addon-qty-plus" aria-label="Increase ${escapeHtml(addon.addon_name)}">+</button>
            </div>
        `;
        item.querySelector('.addon-qty-minus').addEventListener('click', () => {
            setAddonQty(id, getAddonQty(id) - 1);
        });
        item.querySelector('.addon-qty-plus').addEventListener('click', () => {
            setAddonQty(id, getAddonQty(id) + 1);
        });
        addonsContainer.append(item);
    });
}

function selectedService() {
    return services.find((service) => String(service.service_id) === selectedServiceId);
}

function selectedAddons() {
    return addons
        .map((addon) => ({ ...addon, qty: getAddonQty(addon.addon_id) }))
        .filter((item) => item.qty > 0);
}

function requirements(service) {
    const name = String(service?.service_name || '').toLowerCase();
    return {
        washer: name.includes('wash'),
        dryer: name.includes('dry'),
        folding: name.includes('fold')
    };
}

function setStep(step) {
    currentStep = step;
    bookingSteps.forEach((section) => {
        section.hidden = Number(section.dataset.step) !== step;
    });
    bookingResult.textContent = '';
    bookingResult.className = 'booking-result';
    bookingActions.hidden = step === 4;
    backButton.hidden = step <= 1 || step === 4;
    nextButton.hidden = step >= 3;
    submitButton.hidden = step !== 3;
    if (step !== 3) {
        closeTimePopover();
        timeConfirmed = true;
    }
}

async function loadQueuePreview() {
    const query = `${api.preview}&service_id=${encodeURIComponent(selectedServiceId)}`;
    queuePreview.textContent = 'Checking washer and dryer availability…';
    try {
        const response = await fetch(query, { cache: 'no-store', headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Availability could not be checked.');
        queuePreview.innerHTML = data.queue_position
            ? `<strong>You’ll join queue position ${Number(data.queue_position)}.</strong><p>There ${Number(data.queue_ahead) === 1 ? 'is 1 booking' : 'are ' + Number(data.queue_ahead) + ' bookings'} ahead of yours before your laundry starts. Your place is recalculated when a booking is assigned.</p>`
            : `<strong>Machines are currently available for this service.</strong><p>${escapeHtml(data.requirements_label)} will be reserved when you place the booking. Your booking will remain pending until staff weighs your laundry.</p>`;
    } catch {
        queuePreview.innerHTML = '<strong>We’ll check the queue when you place your booking.</strong><p>Your booking will remain pending until staff weighs your laundry and confirms the price.</p>';
    }
}

function addressValue() {
    return deliveryParts.map((input) => input?.value.trim() || '').filter(Boolean).join(', ');
}

function updateReview() {
    const service = selectedService();
    const chosen = selectedAddons();
    const method = bookingForm.querySelector('[name="delivery_method"]:checked')?.value || 'Pickup';
    const addonSummary = chosen.map((item) => `${escapeHtml(item.addon_name)} ×${item.qty} (${money(Number(item.price) * item.qty)})`).join(', ');
    const scheduleLabelText = method === 'Delivery' ? 'Delivery schedule' : 'Pickup schedule';

    bookingReview.innerHTML = `<p><strong>Service:</strong> ${escapeHtml(service?.service_name || '')}</p>${chosen.length ? `<p><strong>Add-ons:</strong> ${addonSummary}</p>` : ''}<p><strong>Fulfillment:</strong> ${method === 'Delivery' ? 'Delivery' : 'Pickup'}</p>${method === 'Delivery' ? `<p><strong>Address:</strong> ${escapeHtml(addressValue())}</p>` : ''}<p><strong>${scheduleLabelText}:</strong> ${escapeHtml(scheduleSummaryText())}</p><p class="booking-review-note">Laundry weight and final amount will be confirmed onsite.</p>`;
}

async function loadCatalog() {
    try {
        const [serviceResponse, addonResponse] = await Promise.all([
            fetch(api.services, { headers: { Accept: 'application/json' } }),
            fetch(api.addons, { headers: { Accept: 'application/json' } })
        ]);
        if (!serviceResponse.ok || !addonResponse.ok) throw new Error();
        services = await serviceResponse.json();
        addons = await addonResponse.json();
        if (!Array.isArray(services) || !Array.isArray(addons)) throw new Error();
        renderServices();
        renderAddons();
    } catch {
        servicesContainer.innerHTML = '<p class="text-danger">Services could not be loaded. Close and reopen this window to try again.</p>';
        addonsContainer.innerHTML = '<p class="text-body-secondary">Add-ons could not be loaded.</p>';
    }
}

nextButton.addEventListener('click', async () => {
    if (currentStep === 1) {
        if (!selectedServiceId) {
            bookingResult.textContent = 'Choose a service to continue.';
            bookingResult.classList.add('is-error');
            return;
        }
        await loadQueuePreview();
        setStep(2);
        return;
    }
    if (currentStep === 2) {
        const service = selectedService();
        const req = requirements(service);
        const labels = [req.washer ? 'washer' : null, req.dryer ? 'dryer' : null].filter(Boolean);
        queuePreview.dataset.requirementsLabel = labels.join(' and ') || 'machine';
        syncScheduleMinDate();
        const method = bookingForm.querySelector('[name="delivery_method"]:checked')?.value || 'Pickup';
        syncScheduleLabel(method);
        timeConfirmed = true;
        updateReview();
        setStep(3);
    }
});

backButton.addEventListener('click', () => setStep(currentStep - 1));

bookingForm.querySelectorAll('[name="delivery_method"]').forEach((input) => {
    input.addEventListener('change', () => {
        const method = bookingForm.querySelector('[name="delivery_method"]:checked')?.value || 'Pickup';
        const delivery = method === 'Delivery';
        deliveryAddressField.hidden = !delivery;
        deliveryParts.forEach((field, index) => {
            if (field) field.required = delivery && index < 2;
        });
        syncScheduleLabel(method);
        updateReview();
    });
});

deliveryParts.forEach((input) => input?.addEventListener('input', updateReview));
scheduleDateInput?.addEventListener('change', () => {
    syncScheduleMinDate();
    bookingResult.textContent = '';
    bookingResult.className = 'booking-result';
    updateReview();
});

initMinuteOptions();
timePickerToggle?.addEventListener('click', () => {
    if (timePopover?.hidden) openTimePopover();
    else closeTimePopover();
});
scheduleSlotInput?.addEventListener('click', openTimePopover);

[timeHourSelect, timeMinuteSelect, timePeriodSelect].forEach((selectEl) => {
    selectEl?.addEventListener('change', () => {
        timeConfirmed = false;
        bookingResult.textContent = '';
        bookingResult.className = 'booking-result';
    });
});

timeCancelButton?.addEventListener('click', () => {
    syncPickerFromInput();
    timeConfirmed = true;
    closeTimePopover();
    updateReview();
});

timeOkButton?.addEventListener('click', () => {
    const h = timeHourSelect?.value || '8';
    const m = timeMinuteSelect?.value || '00';
    const p = timePeriodSelect?.value || 'AM';
    const chosenTime = `${h}:${m} ${p}`;
    const dateVal = scheduleDateInput?.value || todayIsoDate();

    if (isPastTimeForDate(dateVal, chosenTime)) {
        bookingResult.textContent = 'Selected time has already passed for today. Choose a current or later time, or pick a future date.';
        bookingResult.className = 'booking-result is-error';
        return;
    }

    bookingResult.textContent = '';
    bookingResult.className = 'booking-result';
    if (scheduleSlotInput) scheduleSlotInput.value = chosenTime;
    timeConfirmed = true;
    closeTimePopover();
    updateReview();
});

document.addEventListener('click', (event) => {
    if (!timePopover || timePopover.hidden) return;
    const target = event.target;
    if (
        !timePopover.contains(target) &&
        target !== scheduleSlotInput &&
        !timePickerToggle?.contains(target)
    ) {
        closeTimePopover();
    }
});

bookingForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (currentStep !== 3) return;
    const method = bookingForm.querySelector('[name="delivery_method"]:checked')?.value || 'Pickup';
    if (method === 'Delivery' && deliveryParts.slice(0, 2).some((input) => !input?.value.trim())) {
        bookingResult.textContent = 'Enter the barangay and street.';
        bookingResult.className = 'booking-result is-error';
        deliveryParts.slice(0, 2).find((input) => !input?.value.trim())?.focus();
        return;
    }

    const scheduleError = validateScheduleSelection();
    if (scheduleError) {
        bookingResult.textContent = scheduleError;
        bookingResult.className = 'booking-result is-error';
        return;
    }

    submitButton.disabled = true;
    bookingResult.textContent = 'Placing your pending booking…';
    bookingResult.className = 'booking-result';

    try {
        const data = new FormData();
        data.set('csrf_token', bookingForm.dataset.csrf);
        data.set('service_id', selectedServiceId);
        data.set('delivery_method', method);
        data.set('delivery_address', method === 'Delivery' ? addressValue() : '');
        data.set('schedule_date', scheduleDateInput?.value || todayIsoDate());
        data.set('schedule_slot', scheduleSlotInput?.value || '8:00 AM');

        selectedAddons().forEach((item) => {
            data.set(`addon_quantities[${item.addon_id}]`, String(item.qty));
            for (let i = 0; i < item.qty; i += 1) {
                data.append('addon_ids[]', String(item.addon_id));
            }
        });

        const response = await fetch(api.book, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Your booking could not be placed.');
        successMessage.textContent = `Tracking number ${result.tracking_no}. ${result.message}`;
        setStep(4);
    } catch (error) {
        bookingResult.textContent = error.message || 'Your booking could not be placed. Please try again.';
        bookingResult.className = 'booking-result is-error';
    } finally {
        submitButton.disabled = false;
    }
});

bookingModalElement.addEventListener('hidden.bs.modal', () => {
    closeTimePopover();
    timeConfirmed = true;
    bookingForm.reset();
    selectedServiceId = '';
    addonQuantities = {};
    servicesContainer.querySelectorAll('.booking-service-card').forEach((card) => {
        card.classList.remove('is-selected');
        card.setAttribute('aria-pressed', 'false');
    });
    renderAddons();
    deliveryAddressField.hidden = true;
    deliveryParts.forEach((field) => {
        if (field) field.required = false;
    });
    if (scheduleSlotInput) scheduleSlotInput.value = '8:00 AM';
    syncScheduleMinDate();
    syncScheduleLabel('Pickup');
    setStep(1);
});

syncScheduleMinDate();
loadCatalog();
if (isMachinesPage) refreshMachines();