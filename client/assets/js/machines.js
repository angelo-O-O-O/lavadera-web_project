const machineGrid = document.querySelector('#customer-machine-grid');
        const customerCanBook = true;
        const serviceSelect = document.querySelector('#service');
        const bookingForm = document.querySelector('#booking-form');
        const bookingResult = document.querySelector('#booking-result');
        const scheduledField = document.querySelector('#schedule-field');
        const scheduledInput = document.querySelector('#scheduled-at');
        const scheduleHelp = document.querySelector('#schedule-help');
        const machineUpdate = document.querySelector('#customer-machine-update');
        const machineMessage = document.querySelector('#customer-machine-message');
        const bookingMachineId = document.querySelector('#booking-machine-id');
        const bookingMachineName = document.querySelector('#booking-machine-name');
        const bookingMachineState = document.querySelector('#booking-machine-state');
        let bookingModal = null;
        function sameOriginPath(url) {
            const parsed = new URL(url, window.location.href);
            return `${parsed.pathname}${parsed.search}`;
        }

        const api = {
            services: sameOriginPath(machineGrid.dataset.services),
            machines: sameOriginPath(machineGrid.dataset.url),
            book: sameOriginPath(machineGrid.dataset.book),
            bootstrap: sameOriginPath(machineGrid.dataset.bootstrap)
        };

        fetch(api.services, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(response => {
                if (!response.ok) throw new Error('Services could not be loaded. Please refresh the page.');
                return response.json();
            })
            .then(services => {
                serviceSelect.replaceChildren();
                if (!services.length) {
                    serviceSelect.add(new Option('No services are available yet', ''));
                    return;
                }
                serviceSelect.add(new Option('Choose a service', ''));
                services.forEach(service => {
                    serviceSelect.add(new Option(`${service.service_name} — ₱${Number(service.price).toFixed(2)} / ${service.pricing_unit}`, service.service_id));
                });
            })
            .catch(error => {
                serviceSelect.replaceChildren(new Option('Services are temporarily unavailable', ''));
                bookingResult.textContent = error.message;
            });

        function machineState(value) {
            const key = String(value || '').trim().toLowerCase().replace(/[_-]+/g, ' ');
            const states = {
                available: ['Available', 'is-available', true],
                idle: ['Available', 'is-available', true],
                ready: ['Available', 'is-available', true],
                'in use': ['In use', 'is-in-use', true],
                occupied: ['In use', 'is-in-use', true],
                running: ['In use', 'is-in-use', true],
                busy: ['In use', 'is-in-use', true],
                maintenance: ['Maintenance', 'is-maintenance', false],
                offline: ['Offline', 'is-offline', false],
                error: ['Offline', 'is-offline', false]
            };
            return states[key] || ['Status unknown', 'is-unknown', false];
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

        function machineEstimate(machine) {
            if (machine.cycle_finished_at) return 'Cycle finished · staff confirmation pending';
            if (!machine.cycle_started_at || !Number(machine.estimated_cycle_minutes)) return 'Estimated availability: time not set';
            const start = new Date(String(machine.cycle_started_at).replace(' ', 'T'));
            if (Number.isNaN(start.getTime())) return 'Estimated availability: time unavailable';
            const finish = new Date(start.getTime() + Number(machine.estimated_cycle_minutes) * 60000);
            if (finish <= new Date()) return 'Estimated finish passed · staff confirmation pending';
            return `Estimated cycle finish around ${finish.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} · staff confirms availability`;
        }

        function setScheduleMode(isInUse) {
            scheduledField.hidden = !isInUse;
            scheduledInput.required = isInUse;
            scheduleHelp.textContent = isInUse
                ? 'This machine is in use. Choose a time in the future. Your request will stay pending until the machine is available.'
                : 'Leave blank to request service as soon as possible.';
            if (!isInUse) scheduledInput.value = '';
        }

        function nextLocalTime() {
            const now = new Date();
            now.setMinutes(Math.ceil((now.getMinutes() + 1) / 15) * 15, 0, 0);
            const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
            return local.toISOString().slice(0, 16);
        }

        const bookingModalElement = document.querySelector('#machineBookingModal');
        bookingModal = window.bootstrap.Modal.getOrCreateInstance(bookingModalElement);
        bookingModalElement.addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget;
            if (!trigger) return;
            const machine = {
                machine_id: trigger.dataset.machineId,
                machine_name: trigger.dataset.machineName,
                status: trigger.dataset.machineStatus
            };
            const [statusLabel, statusClass, canBook] = machineState(machine.status);
            if (!customerCanBook || !canBook) {
                event.preventDefault();
                return;
            }
            bookingForm.reset();
            bookingResult.textContent = '';
            bookingMachineId.value = machine.machine_id;
            bookingMachineName.textContent = machine.machine_name || `Machine ${machine.machine_id}`;
            bookingMachineState.textContent = `Status: ${statusLabel}`;
            bookingMachineState.className = `booking-machine-state ${statusClass}`;
            document.querySelector('#machineBookingTitle').textContent = `Book ${machine.machine_name || `Machine ${machine.machine_id}`}`;
            setScheduleMode(statusClass === 'is-in-use');
            scheduledInput.min = nextLocalTime();
        });

        function renderMachines(machines) {
            if (!machines.length) {
                machineGrid.innerHTML = '<p class="customer-machine-message">No machines have been registered yet.</p>';
                return;
            }

            const fragment = document.createDocumentFragment();
            machines.forEach(machine => {
            const [label, stateClass, statusAllowsBooking] = machineState(machine.status);
            const canBook = customerCanBook && statusAllowsBooking;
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
                status.className = `customer-machine-pill ${stateClass}`;
                const dot = document.createElement('i');
                dot.setAttribute('aria-hidden', 'true');
                status.append(dot, document.createTextNode(label));
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'customer-machine-book-btn';
                button.disabled = !canBook;
                button.dataset.bsToggle = 'modal';
                button.dataset.bsTarget = '#machineBookingModal';
                button.dataset.machineId = machine.machine_id;
                button.dataset.machineName = machine.machine_name || `Machine ${machine.machine_id}`;
                button.dataset.machineStatus = machine.status || '';
                button.textContent = !customerCanBook
                    ? 'Customer sign-in required'
                    : stateClass === 'is-in-use'
                    ? 'Book for later'
                    : (canBook ? 'Book this machine' : (stateClass === 'is-maintenance' ? 'Under maintenance' : 'Unavailable'));
                button.setAttribute('aria-label', canBook
                    ? `${button.textContent}: ${name.textContent}`
                    : (!customerCanBook ? `${name.textContent}: customer sign-in required to book` : `${name.textContent} is ${label.toLowerCase()}`));
                details.append(name, type, status);
                if (machine.sensor_connection) {
                    const connection = document.createElement('span');
                    connection.className = `customer-machine-connection is-${String(machine.sensor_connection).toLowerCase()}`;
                    connection.textContent = `Sensor ${machine.sensor_connection}`;
                    details.append(connection);
                }
                if (stateClass === 'is-in-use') {
                    const estimate = document.createElement('span');
                    estimate.className = 'customer-machine-estimate';
                    estimate.textContent = machineEstimate(machine);
                    details.append(estimate);
                }
                details.append(button);
                card.append(image, details);
                fragment.append(card);
            });
            machineGrid.replaceChildren(fragment);
        }

        let hasMachineUpdate = false;
        async function refreshCustomerMachines() {
            try {
                const response = await fetch(api.machines, { cache: 'no-store', headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Machine status could not be loaded.');
                const machines = await response.json();
                if (!Array.isArray(machines)) throw new Error('Machine status response was invalid.');
                renderMachines(machines);
                hasMachineUpdate = true;
                machineUpdate.innerHTML = `<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Updated ${new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })} · every 5 sec`;
                machineMessage.textContent = 'Status is read from the shop database.';
            } catch {
                if (!hasMachineUpdate) machineGrid.innerHTML = '<p class="customer-machine-message">Machine availability is temporarily unavailable.</p>';
                machineMessage.textContent = hasMachineUpdate
                    ? 'Could not refresh. Showing the last successful machine status.'
                    : 'Unable to connect to machine status.';
            } finally {
                window.setTimeout(refreshCustomerMachines, 5000);
            }
        }
        const initialMachines = JSON.parse(document.querySelector('#initial-machine-data').textContent || '[]');
        renderMachines(initialMachines);
        hasMachineUpdate = initialMachines.length > 0;
        machineUpdate.textContent = 'Showing latest saved status';
        refreshCustomerMachines();

        bookingForm.addEventListener('submit', async event => {
            event.preventDefault();
            const submitButton = bookingForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            bookingResult.textContent = 'Submitting your booking request…';
            try {
                const response = await fetch(api.book, {
                    method: 'POST',
                    body: new FormData(bookingForm),
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                if (result.code === 'schedule_required') {
                    setScheduleMode(true);
                    scheduledInput.min = nextLocalTime();
                    scheduledInput.focus();
                }
                bookingResult.textContent = result.success
                    ? `${result.message} Tracking number: ${result.tracking_no}.`
                    : (result.message || 'Your booking could not be submitted.');
                bookingResult.classList.toggle('is-success', Boolean(result.success));
                bookingResult.classList.toggle('is-error', !result.success);
                if (result.success) {
                    bookingForm.reset();
                    window.setTimeout(() => bookingModal.hide(), 1800);
                }
            } catch {
                bookingResult.textContent = 'Your booking could not be submitted. Please try again.';
                bookingResult.classList.add('is-error');
            } finally {
                submitButton.disabled = false;
            }
        });
