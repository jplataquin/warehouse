import './bootstrap';

function initMultiPartDates() {
    document.querySelectorAll('[data-date-container]:not([data-initialized])').forEach(container => {
        container.setAttribute('data-initialized', 'true');

        const monthInput = container.querySelector('.date-part-month');
        const dayInput = container.querySelector('.date-part-day');
        const yearInput = container.querySelector('.date-part-year');
        const hiddenInput = container.querySelector('input[type="hidden"]');
        const errorFeedback = container.querySelector('.date-error-feedback');

        if (!monthInput || !dayInput || !yearInput || !hiddenInput) return;

        const inputs = [monthInput, dayInput, yearInput];

        function validateAndSync() {
            const mStr = monthInput.value.trim();
            const dStr = dayInput.value.trim();
            const yStr = yearInput.value.trim();

            // If completely empty, valid empty state
            if (!mStr && !dStr && !yStr) {
                hiddenInput.value = '';
                clearError();
                return;
            }

            // If partially filled, don't validate full date yet unless all 3 have content
            if (!mStr || !dStr || !yStr || yStr.length < 4) {
                hiddenInput.value = '';
                return;
            }

            const m = parseInt(mStr, 10);
            const d = parseInt(dStr, 10);
            const y = parseInt(yStr, 10);

            // Basic range checks
            if (m < 1 || m > 12 || y < 1900 || y > 2100) {
                showError();
                hiddenInput.value = '';
                return;
            }

            // Days in month logic
            const daysInMonth = new Date(y, m, 0).getDate();
            if (d < 1 || d > daysInMonth) {
                showError();
                hiddenInput.value = '';
                return;
            }

            // Valid date!
            clearError();
            const formattedMonth = String(m).padStart(2, '0');
            const formattedDay = String(d).padStart(2, '0');
            hiddenInput.value = `${y}-${formattedMonth}-${formattedDay}`;
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function showError() {
            inputs.forEach(input => input.classList.add('is-invalid'));
            if (errorFeedback) errorFeedback.classList.remove('d-none');
        }

        function clearError() {
            inputs.forEach(input => input.classList.remove('is-invalid'));
            if (errorFeedback) errorFeedback.classList.add('d-none');
        }

        // Auto-advance & formatting logic
        monthInput.addEventListener('input', (e) => {
            monthInput.value = monthInput.value.replace(/[^0-9]/g, '');
            if (parseInt(monthInput.value, 10) > 12) {
                monthInput.value = '12';
            }
            if (monthInput.value.length === 2 || (monthInput.value.length === 1 && parseInt(monthInput.value, 10) > 1)) {
                if (monthInput.value.length === 1) {
                    monthInput.value = '0' + monthInput.value;
                }
                dayInput.focus();
                dayInput.select();
            }
            validateAndSync();
        });

        dayInput.addEventListener('input', (e) => {
            dayInput.value = dayInput.value.replace(/[^0-9]/g, '');
            if (parseInt(dayInput.value, 10) > 31) {
                dayInput.value = '31';
            }
            if (dayInput.value.length === 2 || (dayInput.value.length === 1 && parseInt(dayInput.value, 10) > 3)) {
                if (dayInput.value.length === 1) {
                    dayInput.value = '0' + dayInput.value;
                }
                yearInput.focus();
                yearInput.select();
            }
            validateAndSync();
        });

        yearInput.addEventListener('input', (e) => {
            yearInput.value = yearInput.value.replace(/[^0-9]/g, '');
            validateAndSync();
        });

        // Backspace to previous input
        dayInput.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && dayInput.value === '') {
                monthInput.focus();
            }
        });

        yearInput.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && yearInput.value === '') {
                dayInput.focus();
            }
        });

        // Validate completely on blur
        inputs.forEach(input => {
            input.addEventListener('blur', () => {
                const mStr = monthInput.value.trim();
                const dStr = dayInput.value.trim();
                const yStr = yearInput.value.trim();

                // Pad single digits on blur
                if (mStr && mStr.length === 1) monthInput.value = '0' + mStr;
                if (dStr && dStr.length === 1) dayInput.value = '0' + dStr;

                validateAndSync();
            });
        });

        // Initial validation if pre-filled
        validateAndSync();
    });
}

document.addEventListener('DOMContentLoaded', initMultiPartDates);

// Support both names for backwards compatibility
window.initMultiPartDates = initMultiPartDates;
window.initDateMasks = initMultiPartDates;
