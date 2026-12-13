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

    /** Opening of a line: typed in on the first sheet, otherwise carried over. */
    function openingOf(line, inputClass) {
        var input = line.querySelector(inputClass);
        return input ? input.value : line.getAttribute('data-opening');
    }

    /**
     * Daily sheet: recalculate while typing (the server does the same on save).
     *   sold    = (opening + received) - closing
     *   value   = sold x price
     *   money received = value of sales - expenses
     *   empties = all glass crates sold (200ml + 300ml + 500ml)
     *   empties in store = opening empties + empties - empties collected
     */
    function recalculate(form) {
        var currency = form.getAttribute('data-currency') + ' ';
        var totals = { units_sold: 0, sales_value: 0, expenses: 0, empties: 0, empties_in_store: 0 };
        var soldByProduct = {};

        form.querySelectorAll('.js-stock-line').forEach(function (line) {
            var opening = openingOf(line, '.js-opening');
            var closing = line.querySelector('.js-closing').value;
            var soldCell = line.querySelector('.js-sold');
            var valueCell = line.querySelector('.js-value');

            if (opening === '' || closing === '') {
                soldCell.innerHTML = '&mdash;';
                valueCell.textContent = currency + '0';
                line.classList.remove('row-danger');
                return;
            }
            var sold = (number(opening) + number(line.querySelector('.js-received').value)) - number(closing);
            var value = sold * number(line.getAttribute('data-price'));
            soldCell.textContent = formatQuantity(sold);
            valueCell.textContent = currency + formatNumber(value);
            line.classList.toggle('row-danger', sold < 0);
            soldByProduct[line.getAttribute('data-product')] = sold;
            totals.units_sold += sold;
            totals.sales_value += value;
        });

        var emptiesSums = { opening: 0, collected: 0 };
        form.querySelectorAll('.js-empties-line').forEach(function (line) {
            var product = line.getAttribute('data-product');
            var collectedInput = form.querySelector('.js-empties-collected[data-product="' + product + '"]');
            var opening = number(openingOf(line, '.js-empties-opening'));
            var fromSales = soldByProduct[product] || 0;
            var collected = collectedInput ? number(collectedInput.value) : 0;
            var inStore = opening + fromSales - collected;

            line.querySelector('.js-empties-sold').textContent = formatQuantity(fromSales);
            line.querySelector('.js-empties-collected-view').textContent = formatQuantity(collected);
            line.querySelector('.js-empties-closing').textContent = formatQuantity(inStore);
            line.classList.toggle('row-danger', inStore < 0);
            emptiesSums.opening += opening;
            emptiesSums.collected += collected;
            totals.empties += fromSales;
            totals.empties_in_store += inStore;
        });
        form.querySelectorAll('[data-empties-sum]').forEach(function (element) {
            element.textContent = formatQuantity(emptiesSums[element.getAttribute('data-empties-sum')]);
        });

        form.querySelectorAll('.js-expense-amount').forEach(function (input) {
            totals.expenses += number(input.value);
        });
        totals.money_received = totals.sales_value - totals.expenses;

        form.querySelectorAll('[data-total]').forEach(function (element) {
            var key = element.getAttribute('data-total');
            element.textContent = element.hasAttribute('data-money')
                ? currency + formatNumber(totals[key])
                : formatQuantity(totals[key]);
        });
    }

    /** Add a row from the section's <template> (expenses, deliveries). */
    function addRow(section) {
        var html = section.querySelector('.js-row-template').innerHTML.replace(/__INDEX__/g, 'n' + Date.now());
        section.querySelector('.js-rows').insertAdjacentHTML('beforeend', html);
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
        if (target.matches('.js-add-row')) {
            addRow(target.closest('.js-repeatable'));
        } else if (target.matches('.js-remove-row')) {
            var form = target.closest('form');
            target.closest('.js-row').remove();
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

// Printable documents (layouts/print.php) open the print dialog by themselves.
if (document.body.hasAttribute('data-auto-print')) {
    window.addEventListener('load', function () {
        window.print();
    });
}

// Every password box gets a "Show password" tick box to see what was typed.
document.querySelectorAll('input[type=password]').forEach(function (box) { box.insertAdjacentHTML('afterend', '<label class="small muted"><input type="checkbox" style="display:inline;width:auto;margin-right:6px"> Show password</label>'); box.nextElementSibling.firstChild.onchange = function () { box.type = this.checked ? 'text' : 'password'; }; });
