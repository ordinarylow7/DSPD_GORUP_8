document.addEventListener('DOMContentLoaded', function () {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');

    if (navToggle && nav) {
        navToggle.addEventListener('click', function () {
            nav.classList.toggle('is-open');
        });
    }

    const startDate = document.querySelector('[data-start-date]');
    const endDate = document.querySelector('[data-end-date]');
    const totalDays = document.querySelector('[data-total-days]');

    function updateTotalDays() {
        if (!startDate || !endDate || !totalDays || !startDate.value || !endDate.value) {
            return;
        }

        const start = new Date(startDate.value + 'T00:00:00');
        const end = new Date(endDate.value + 'T00:00:00');
        const diff = Math.round((end - start) / 86400000) + 1;
        totalDays.value = diff > 0 ? diff : 0;
    }

    if (startDate && endDate) {
        startDate.addEventListener('change', updateTotalDays);
        endDate.addEventListener('change', updateTotalDays);
        updateTotalDays();
    }

    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
});
