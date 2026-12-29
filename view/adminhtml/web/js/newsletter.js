define([], function () {
    'use strict';

    return function (config, form) {
        form.querySelectorAll('.admin__table-secondary').forEach(function (table) {
            Array.from(table.rows).slice(1).forEach(function (row) {
                row.querySelectorAll('input[type="checkbox"], select').forEach(function (control) {
                    var header = table.rows[0].cells[control.closest('td').cellIndex];

                    control.setAttribute(
                        'aria-label',
                        header.textContent.trim() + ' - ' + row.cells[0].textContent.trim()
                    );
                });
            });
        });
        form.querySelector('[data-customer-newsletter-save]').disabled = false;
        form.addEventListener('keypress', function (event) {
            if (event.key === 'Enter' && event.target.matches('#queueGrid input')) {
                event.preventDefault();
            }
        });
        form.addEventListener('submit', function () {
            form.querySelectorAll('input[type="checkbox"][name^="subscription_status["]').forEach(function (input) {
                var hidden;
                input.value = '1';
                if (!input.checked && !input.disabled) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = input.name;
                    hidden.value = '0';
                    form.appendChild(hidden);
                }
            });
        });
    };
});
