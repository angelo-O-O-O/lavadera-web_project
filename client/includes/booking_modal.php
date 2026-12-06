<div class="modal fade customer-booking-modal" id="serviceBookingModal" tabindex="-1" aria-labelledby="serviceBookingTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="account-kicker home-eyebrow mb-1">NEW BOOKING</p>
                    <h2 class="modal-title" id="serviceBookingTitle">Book a service</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="booking-form" data-csrf="<?= client_e($_SESSION['csrf_token']) ?>">
                    <section class="booking-step" data-step="1">
                        <p class="booking-step-caption">1. Choose a service and add-ons</p>
                        <p class="booking-modal-note mb-3">
                            <i class="bi bi-info-circle" aria-hidden="true"></i> All service rates are charged per kg. Staff will weigh your laundry at the shop to compute the final total.
                        </p>
                        <div id="booking-services" class="booking-service-grid">
                            <p class="text-body-secondary">Loading services…</p>
                        </div>
                        <h3 class="booking-addon-title">Optional add-ons</h3>
                        <div id="booking-addons" class="booking-addon-list">
                            <p class="text-body-secondary">Loading add-ons…</p>
                        </div>
                    </section>

                    <section class="booking-step" data-step="2" hidden>
                        <p class="booking-step-caption">2. Machine availability and queue</p>
                        <div id="booking-queue-preview" class="booking-queue-preview">Checking machine availability…</div>
                        <p class="booking-modal-note">
                            <i class="bi bi-info-circle" aria-hidden="true"></i> Your booking stays pending until staff weighs your laundry and confirms the price.
                        </p>
                    </section>

                    <section class="booking-step" data-step="3" hidden>
                        <p class="booking-step-caption">3. Choose pickup or delivery</p>
                        <div class="booking-fulfillment-options">
                            <label>
                                <input type="radio" name="delivery_method" value="Pickup" checked>
                                <span>
                                    <strong>Pickup</strong>
                                    <small>We’ll notify you when your laundry is ready for pickup.</small>
                                </span>
                            </label>
                            <label>
                                <input type="radio" name="delivery_method" value="Delivery">
                                <span>
                                    <strong>Delivery</strong>
                                    <small>We’ll notify you when your laundry is ready to be delivered.</small>
                                </span>
                            </label>
                        </div>

                        <div id="delivery-address-field" class="delivery-address-fields" hidden>
                            <p class="form-label mt-3">Delivery address</p>
                            <div class="delivery-address-grid">
                                <label>Barangay<input class="form-control" id="delivery-barangay" maxlength="120" autocomplete="address-level3"></label>
                                <label>Street<input class="form-control" id="delivery-street" maxlength="160" autocomplete="address-line1"></label>
                                <label>House no.<input class="form-control" id="delivery-house" maxlength="80" placeholder="Optional"></label>
                                <label>Landmark<input class="form-control" id="delivery-landmark" maxlength="160" placeholder="Optional"></label>
                            </div>
                        </div>

                        <div class="booking-schedule-box mt-3">
                            <p class="form-label mb-2" id="booking-schedule-label">Preferred pickup date &amp; time</p>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label class="form-label small mb-1" for="booking-schedule-date">Date</label>
                                    <input type="date" class="form-control" id="booking-schedule-date" name="schedule_date">
                                </div>
                                <div class="col-sm-6 position-relative">
                                    <label class="form-label small mb-1" for="booking-schedule-slot">Preferred time</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="booking-schedule-slot" name="schedule_slot" value="8:00 AM" readonly>
                                        <button type="button" class="btn btn-outline-secondary" id="booking-time-picker-toggle" aria-expanded="false" aria-controls="booking-time-popover">
                                            <i class="bi bi-clock" aria-hidden="true"></i>
                                        </button>
                                    </div>

                                    <div id="booking-time-popover" class="booking-time-popover" hidden>
                                        <div class="booking-time-wheels">
                                            <div class="booking-time-col">
                                                <label class="form-label small mb-1" for="time-hour-select">Hour</label>
                                                <select id="time-hour-select" class="form-select form-select-sm">
                                                    <option value="1">1</option>
                                                    <option value="2">2</option>
                                                    <option value="3">3</option>
                                                    <option value="4">4</option>
                                                    <option value="5">5</option>
                                                    <option value="6">6</option>
                                                    <option value="7">7</option>
                                                    <option value="8" selected>8</option>
                                                    <option value="9">9</option>
                                                    <option value="10">10</option>
                                                    <option value="11">11</option>
                                                    <option value="12">12</option>
                                                </select>
                                            </div>
                                            <div class="booking-time-col">
                                                <label class="form-label small mb-1" for="time-minute-select">Minute</label>
                                                <select id="time-minute-select" class="form-select form-select-sm"></select>
                                            </div>
                                            <div class="booking-time-col">
                                                <label class="form-label small mb-1" for="time-period-select">AM/PM</label>
                                                <select id="time-period-select" class="form-select form-select-sm">
                                                    <option value="AM" selected>AM</option>
                                                    <option value="PM">PM</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="booking-time-footer">
                                            <button type="button" class="btn btn-sm btn-light border" id="booking-time-cancel">Cancel</button>
                                            <button type="button" class="btn btn-sm btn-primary" id="booking-time-ok">OK</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="booking-review" class="booking-review"></div>
                    </section>

                    <section class="booking-step" data-step="4" hidden>
                        <div class="booking-success">
                            <span><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                            <h3>Booking placed</h3>
                            <p id="booking-success-message"></p>
                            <a class="btn account-book-button customer-book-button home-btn-primary" href="<?= site_url('account/orders') ?>">View order tracking</a>
                        </div>
                    </section>

                    <p id="booking-result" class="booking-result" role="status" aria-live="polite"></p>
                    <div class="booking-step-actions" data-booking-actions>
                        <button class="btn btn-outline-secondary" id="booking-back" type="button" hidden>Back</button>
                        <button class="btn account-book-button customer-book-button home-btn-primary" id="booking-next" type="button">Next <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                        <button class="btn account-book-button customer-book-button home-btn-primary" id="booking-submit" type="submit" hidden>Place pending booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>