document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-auth-toggle]').forEach((toggle) => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!panel) {
            return;
        }

        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            const isOpening = panel.hidden;
            panel.hidden = !isOpening;
            toggle.setAttribute('aria-expanded', String(isOpening));

            const shell = panel.closest('.auth-shell');
            if (shell) {
                shell.classList.toggle('auth-panel-hidden', !isOpening);
            }

            const url = window.location.pathname + window.location.search + (isOpening ? `#${panel.id}` : '');
            window.history.replaceState(null, '', url);

            if (isOpening) {
                panel.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'center',
                });
            } else {
                toggle.focus();
            }
        });
    });

    const registrationRole = document.querySelector('#registration-role');
    const registrationReference = document.querySelector('#registration-reference');
    const referenceLabel = document.querySelector('#reference-label');
    const courseField = document.querySelector('#course-field');
    const courseLabel = document.querySelector('#course-label');
    const registrationCourse = document.querySelector('#registration-course');

    if (registrationRole && registrationReference && referenceLabel && courseField && courseLabel && registrationCourse) {
        const updateRegistrationFields = () => {
            const isParent = registrationRole.value === 'parent';
            const isTeacher = registrationRole.value === 'teacher';
            const isTreasurer = registrationRole.value === 'class_treasurer';

            referenceLabel.textContent = isParent
                ? 'Student ID number'
                : isTeacher
                    ? 'Employee ID number (optional)'
                    : isTreasurer
                        ? 'Treasurer / student ID number'
                        : 'Student ID number';
            registrationReference.placeholder = isParent || !isTeacher
                ? (isTreasurer ? 'e.g. TREAS-2026' : 'e.g. 2024-00121')
                : 'e.g. EMP-33102';
            registrationReference.required = !isTeacher || isTreasurer;

            courseField.hidden = isParent;
            courseLabel.textContent = isTeacher
                ? 'Department / faculty (optional)'
                : isTreasurer
                    ? 'Class section / treasurer role'
                    : 'Course & section';
            registrationCourse.placeholder = isTeacher
                ? 'e.g. BSCS Department'
                : isTreasurer
                    ? 'e.g. BSCS 3-A Treasurer'
                    : 'e.g. BSCS 2 - Section A';
            registrationCourse.required = registrationRole.value === 'student' || isTreasurer;
        };

        registrationRole.addEventListener('change', updateRegistrationFields);
        updateRegistrationFields();
    }

    const paymentStudent = document.querySelector('#payment-student');
    const contributionType = document.querySelector('#payment-contribution-type');
    const paymentAmount = document.querySelector('#payment-amount');
    const contributionStatus = document.querySelector('#payment-contribution-status');
    if (paymentStudent && contributionType && paymentAmount) {
        const getStudentState = (option) => {
            const states = JSON.parse(option.dataset.studentStates || '{}');
            return states[paymentStudent.value] || null;
        };
        const updateSelectedAmount = () => {
            const selectedOption = contributionType.options[contributionType.selectedIndex];
            const state = selectedOption && selectedOption.value
                ? getStudentState(selectedOption)
                : null;
            if (!state || state.disabled) {
                paymentAmount.value = '';
                paymentAmount.removeAttribute('max');
                return;
            }
            paymentAmount.value = state.remaining;
            paymentAmount.max = state.remaining;
        };
        const updateContributionAvailability = () => {
            let hasExpiredTypes = false;
            let hasPendingTypes = false;
            let hasPaidTypes = false;
            Array.from(contributionType.options).forEach((option) => {
                if (!option.value) {
                    return;
                }

                const state = getStudentState(option);
                option.disabled = !state || state.disabled;
                hasExpiredTypes = hasExpiredTypes || Boolean(state && state.expired);
                hasPendingTypes = hasPendingTypes || Boolean(state && state.pending);
                hasPaidTypes = hasPaidTypes || Boolean(state && state.paid);
            });

            const selectedOption = contributionType.options[contributionType.selectedIndex];
            if (selectedOption && selectedOption.value && selectedOption.disabled) {
                contributionType.value = '';
            }
            updateSelectedAmount();
            if (contributionStatus) {
                const messages = [];
                if (hasExpiredTypes) {
                    messages.push('Past-deadline contributions cannot be selected.');
                }
                if (hasPendingTypes) {
                    messages.push('A pending request blocks another payment until reviewed.');
                }
                if (hasPaidTypes) {
                    messages.push('Fully paid contributions are unavailable.');
                }
                contributionStatus.textContent = messages.join(' ');
            }
        };

        paymentStudent.addEventListener('change', updateContributionAvailability);
        contributionType.addEventListener('change', updateSelectedAmount);
        updateContributionAvailability();
    }

    const failedLoginForm = document.querySelector('[data-clear-credentials]');
    if (failedLoginForm) {
        const clearCredentials = () => {
            failedLoginForm.querySelectorAll('input[type="email"], input[type="password"]').forEach((input) => {
                input.value = '';
                input.setAttribute('value', '');
            });
        };

        clearCredentials();
        window.setTimeout(clearCredentials, 150);
    }

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.classList.toggle('is-visible', showPassword);
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        });
    });

    const menuToggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.querySelector('#sidebar');

    if (menuToggle && sidebar) {
        const mobileNav = window.matchMedia('(max-width: 760px)');
        const setMenuOpen = (isOpen, returnFocus = false) => {
            const shouldOpen = mobileNav.matches && isOpen;
            sidebar.classList.toggle('is-open', shouldOpen);
            sidebar.inert = mobileNav.matches && !shouldOpen;
            menuToggle.setAttribute('aria-expanded', String(shouldOpen));
            menuToggle.setAttribute('aria-label', shouldOpen ? 'Close navigation menu' : 'Open navigation menu');
            if (returnFocus) {
                menuToggle.focus();
            }
        };

        setMenuOpen(false);
        menuToggle.addEventListener('click', () => {
            setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('click', (event) => {
            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                setMenuOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
                setMenuOpen(false, true);
            }
        });

        mobileNav.addEventListener('change', () => setMenuOpen(false));
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
