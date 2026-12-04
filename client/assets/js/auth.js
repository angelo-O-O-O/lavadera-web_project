document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        if (btn.dataset.boundToggle === '1') {
            return;
        }
        btn.dataset.boundToggle = '1';

        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('aria-controls');
            const input = targetId
                ? document.getElementById(targetId)
                : this.closest('.password-field')?.querySelector('input');
            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');

            const openIcon = this.querySelector('[data-eye-open]');
            const closedIcon = this.querySelector('[data-eye-closed]');
            if (openIcon && closedIcon) {
                openIcon.hidden = isHidden;
                closedIcon.hidden = !isHidden;
            }
        });
    });

    const nameInput = document.querySelector('input[name="full_name"]');
    if (nameInput) {
        nameInput.addEventListener('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            const allowedKeys = [
                'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
                'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', ' '
            ];
            if (allowedKeys.includes(e.key)) {
                return;
            }
            if (!/^[\p{L}]$/u.test(e.key)) {
                e.preventDefault();
                this.setCustomValidity('Letters Only!');
                this.reportValidity();
            }
        });

        nameInput.addEventListener('input', function () {
            const raw = this.value;
            const cleaned = raw.replace(/[^\p{L}\s]+/gu, '');
            if (raw !== cleaned) {
                this.value = cleaned;
                this.setCustomValidity('Letters Only!');
                this.reportValidity();
                return;
            }
            this.setCustomValidity('');
        });

        nameInput.addEventListener('blur', function () {
            const val = this.value.trim();
            if (val !== '' && !/^[\p{L}\s]+$/u.test(val)) {
                this.setCustomValidity('Letters Only!');
                this.reportValidity();
            } else {
                this.setCustomValidity('');
            }
        });
    }

    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.setAttribute('inputmode', 'numeric');
        phoneInput.setAttribute('pattern', '09[0-9]{9}');
        phoneInput.setAttribute('maxlength', '11');

        function getPhoneError(val, strictLength) {
            if (val === '') {
                return '';
            }
            if (!/^\d+$/.test(val)) {
                return 'Valid Numbers Only!';
            }
            if (val.length >= 2 && !val.startsWith('09')) {
                return 'Valid Numbers Only!';
            }
            if (strictLength && !/^09\d{9}$/.test(val)) {
                return 'Valid Numbers Only!';
            }
            return '';
        }

        phoneInput.addEventListener('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            const allowedKeys = [
                'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
                'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'
            ];
            if (allowedKeys.includes(e.key)) {
                return;
            }
            if (!/^\d$/.test(e.key)) {
                e.preventDefault();
                this.setCustomValidity('Valid Numbers Only!');
                this.reportValidity();
            }
        });

        phoneInput.addEventListener('input', function () {
            const raw = this.value;
            if (raw === '') {
                this.setCustomValidity('');
                return;
            }
            const cleaned = raw.replace(/\D+/g, '').slice(0, 11);
            if (raw !== cleaned) {
                this.value = cleaned;
                this.setCustomValidity('Valid Numbers Only!');
                this.reportValidity();
                return;
            }
            const msg = getPhoneError(cleaned, false);
            this.setCustomValidity(msg);
            if (msg) {
                this.reportValidity();
            }
        });

        phoneInput.addEventListener('blur', function () {
            const val = this.value.trim();
            const msg = getPhoneError(val, true);
            this.setCustomValidity(msg);
            if (msg) {
                this.reportValidity();
            }
        });

        phoneInput.addEventListener('invalid', function () {
            const val = this.value.trim();
            if (val === '') {
                this.setCustomValidity('');
                return;
            }
            const msg = getPhoneError(val, true);
            this.setCustomValidity(msg || 'Valid Numbers Only!');
        });
    }

    const emailInput = document.querySelector('input[name="email"]');
    if (emailInput) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        function getEmailError(val, strictCheck) {
            if (val === '') {
                return '';
            }
            if (/\s/.test(val)) {
                return 'Enter a valid email address with @.';
            }
            if (strictCheck) {
                if (!val.includes('@')) {
                    return 'Please include an "@" in the email address.';
                }
                if (!emailRegex.test(val)) {
                    return 'Please enter a valid email address.';
                }
            }
            return '';
        }

        emailInput.addEventListener('input', function () {
            const val = this.value.trim();
            if (val === '') {
                this.setCustomValidity('');
                return;
            }
            if (/\s/.test(this.value)) {
                this.value = this.value.replace(/\s+/g, '');
                this.setCustomValidity('Enter a valid email address with @.');
                this.reportValidity();
                return;
            }
            if (emailRegex.test(val)) {
                this.setCustomValidity('');
            } else if (this.validationMessage) {
                this.setCustomValidity('');
            }
        });

        emailInput.addEventListener('blur', function () {
            const val = this.value.trim();
            const msg = getEmailError(val, true);
            this.setCustomValidity(msg);
            if (msg) {
                this.reportValidity();
            }
        });

        emailInput.addEventListener('invalid', function () {
            const val = this.value.trim();
            if (val === '') {
                this.setCustomValidity('');
                return;
            }
            const msg = getEmailError(val, true);
            this.setCustomValidity(msg || 'Please enter a valid email address.');
        });
    }
});