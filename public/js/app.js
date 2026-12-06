/**
 * HostelHub Client-Side Interactions
 * - Instant room filtering on index.php
 * - Confirmation prompts on bookings & destructive/admin actions
 * - Mobile navigation toggle, alert dismissal, register role toggle, receipt print
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navigation Toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Dismissible Flash Alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    // 3. Instant Client-Side Room Filtering (public/index.php)
    const roomGrid = document.getElementById('roomGrid');
    if (roomGrid) {
        const searchInput = document.getElementById('filterSearch');
        const maxPriceInput = document.getElementById('filterMaxPrice');
        const roomTypeSelect = document.getElementById('filterRoomType');
        const genderSelect = document.getElementById('filterGender');
        const maxDistanceInput = document.getElementById('filterMaxDistance');
        const resetBtn = document.getElementById('resetFiltersBtn');
        const visibleCountEl = document.getElementById('visibleCount');
        const noMatchesEl = document.getElementById('noFilterMatches');
        const roomCards = Array.from(roomGrid.querySelectorAll('.room-card'));

        const applyFilters = () => {
            const query = (searchInput?.value || '').trim().toLowerCase();
            const maxPriceVal = parseFloat(maxPriceInput?.value || '');
            const selectedType = roomTypeSelect?.value || '';
            const selectedGender = genderSelect?.value || '';
            const maxDistVal = parseFloat(maxDistanceInput?.value || '');

            let visibleCount = 0;

            roomCards.forEach((card) => {
                const searchText = card.dataset.search || '';
                const price = parseFloat(card.dataset.price || '0');
                const type = card.dataset.type || '';
                const gender = card.dataset.gender || '';
                const distance = parseFloat(card.dataset.distance || '0');

                const matchesSearch = query === '' || searchText.includes(query);
                const matchesPrice = Number.isNaN(maxPriceVal) || price <= maxPriceVal;
                const matchesType = selectedType === '' || type === selectedType;
                const matchesGender = selectedGender === '' || gender === selectedGender;
                const matchesDistance = Number.isNaN(maxDistVal) || distance <= maxDistVal;

                const isVisible = matchesSearch && matchesPrice && matchesType && matchesGender && matchesDistance;
                card.classList.toggle('hidden', !isVisible);
                if (isVisible) {
                    visibleCount += 1;
                }
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = String(visibleCount);
            }
            if (noMatchesEl) {
                noMatchesEl.classList.toggle('hidden', visibleCount > 0);
            }
        };

        [searchInput, maxPriceInput, maxDistanceInput].forEach((el) => {
            if (el) {
                el.addEventListener('input', applyFilters);
            }
        });

        [roomTypeSelect, genderSelect].forEach((el) => {
            if (el) {
                el.addEventListener('change', applyFilters);
            }
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                if (maxPriceInput) maxPriceInput.value = '';
                if (roomTypeSelect) roomTypeSelect.value = '';
                if (genderSelect) genderSelect.value = '';
                if (maxDistanceInput) maxDistanceInput.value = '';
                applyFilters();
            });
        }
    }

    // 4. Confirmation Prompts on Booking & Management Forms
    document.querySelectorAll('.confirm-booking-form, .confirm-action-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 5. Registration Role Toggle (show/require Student ID only for students)
    const roleSelect = document.getElementById('role');
    const studentIdGroup = document.getElementById('studentIdGroup');
    const studentIdInput = document.getElementById('student_id');
    if (roleSelect && studentIdGroup && studentIdInput) {
        const syncStudentIdField = () => {
            const isStudent = roleSelect.value === 'student';
            studentIdGroup.classList.toggle('hidden', !isStudent);
            studentIdInput.required = isStudent;
            if (!isStudent) {
                studentIdInput.value = '';
            }
        };
        roleSelect.addEventListener('change', syncStudentIdField);
        syncStudentIdField();
    }

    // 6. Printable Receipt Button
    const printBtn = document.getElementById('printReceiptBtn');
    if (printBtn) {
        printBtn.addEventListener('click', () => {
            window.print();
        });
    }
});
