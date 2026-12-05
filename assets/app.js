/**
 * Bencyha Enterprises - by Cynthia Akhangwa (techCynthia)
 *
 * Views contain no inline scripts; they opt into behaviour with js-* classes
 * and data-* attributes handled here.
 */
(function () {
    'use strict';

    function number(value) {
        var parsed = parseFloat(value);
        return isNaN(parsed) ? 0 : parsed;
    }

    function formatNumber(value) {
        return Math.round(value).toLocaleString('en-US');
    }

    /** Quantities may be halves (2.5 packs). */
    function formatQuantity(value) {
        return (Math.round(value * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 });
    }

    /**
     * Daily sheet: recalculate sold, value and the day's money while typing.
     * sold = opening + received - closing; money received = sales - expenses.
     * The server does the same calculation when the sheet is saved.
     */
    function recalculate(form) {
        var currency = form.getAttribute('data-currency') + ' ';
        var totals = { units_sold: 0, sales_value: 0, expenses: 0 };

        form.querySelectorAll('.js-stock-line').forEach(function (line) {
            var opening = line.getAttribute('data-opening');
            var closing = line.querySelector('.js-closing').value;
            var soldCell = line.querySelector('.js-sold');
            var valueCell = line.querySelector('.js-value');

            if (opening === '' || closing === '') {
                soldCell.innerHTML = '&mdash;';
                valueCell.textContent = currency + '0';
                line.classList.remove('row-danger');
                return;
            }
            var sold = number(opening) + number(line.querySelector('.js-received').value) - number(closing);
            var value = sold * number(line.getAttribute('data-price'));
            soldCell.textContent = formatQuantity(sold);
            valueCell.textContent = currency + formatNumber(value);
            line.classList.toggle('row-danger', sold < 0);
            totals.units_sold += sold;
            totals.sales_value += value;
        });

        form.querySelectorAll('.js-expense-amount').forEach(function (input) {
            totals.expenses += number(input.value);
        });
        totals.money_received = totals.sales_value - totals.expenses;

        form.querySelectorAll('[data-total]').forEach(function (element) {
            var key = element.getAttribute('data-total');
            element.textContent = key === 'units_sold' ? formatQuantity(totals[key]) : currency + formatNumber(totals[key]);
        });
    }

    function addExpenseRow(form) {
        var template = form.querySelector('.js-expense-template');
        var html = template.innerHTML.replace(/__INDEX__/g, 'n' + Date.now());
        form.querySelector('.js-expense-rows').insertAdjacentHTML('beforeend', html);
    }

    /** Confirm, then POST (with the CSRF token) to the button's data-url. */
    function confirmDelete(button) {
        if (!window.confirm(button.getAttribute('data-confirm') || 'Delete this?')) {
            return;
        }
        var form = document.getElementById('delete-form');
        form.action = button.getAttribute('data-url');
        form.submit();
    }

    document.addEventListener('input', function (event) {
        var form = event.target.closest('.js-daily-sheet');
        if (form) {
            recalculate(form);
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('.js-date-nav') && event.target.value) {
            window.location.href = event.target.getAttribute('data-url') + '/' + event.target.value;
        }
    });

    document.addEventListener('click', function (event) {
        var target = event.target.closest('button');
        if (!target) {
            return;
        }
        if (target.matches('.js-add-expense')) {
            addExpenseRow(target.closest('form'));
        } else if (target.matches('.js-remove-expense')) {
            var form = target.closest('form');
            target.closest('.js-expense-row').remove();
            recalculate(form);
        } else if (target.matches('.js-delete')) {
            confirmDelete(target);
        } else if (target.matches('.js-print')) {
            window.print();
        } else if (target.matches('.js-menu-toggle')) {
            document.querySelector('.js-sidebar').classList.toggle('open');
        }
    });
})();
