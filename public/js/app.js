(function () {
    'use strict';

    // Confirm destructive submits.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Transaction form: show only the fields that belong to the chosen type.
    function syncTypeFields() {
        var checked = document.querySelector('input[name="type"]:checked');
        if (!checked) return;
        var type = checked.value;

        document.querySelectorAll('[data-type-only]').forEach(function (el) {
            var types = el.getAttribute('data-type-only').split(',');
            el.classList.toggle('hide', types.indexOf(type) === -1);
        });

        document.querySelectorAll('[data-category-type]').forEach(function (el) {
            var wanted = type === 'income' ? 'income' : 'expense';
            el.classList.toggle('hide', type === 'transfer' || el.getAttribute('data-category-type') !== wanted);
        });
    }

    document.querySelectorAll('input[name="type"]').forEach(function (input) {
        input.addEventListener('change', syncTypeFields);
    });
    syncTypeFields();

    // Account picker on the transfer form: hint at the target currency.
    var fromSelect = document.querySelector('[data-transfer-from]');
    var toSelect = document.querySelector('[data-transfer-to]');
    if (fromSelect && toSelect) {
        var hint = document.getElementById('transfer-hint');
        var sync = function () {
            var from = fromSelect.options[fromSelect.selectedIndex];
            var to = toSelect.options[toSelect.selectedIndex];
            if (!hint || !from || !to) return;
            var different = from.dataset.currency && to.dataset.currency && from.dataset.currency !== to.dataset.currency;
            hint.textContent = different
                ? from.dataset.currency + ' → ' + to.dataset.currency
                : '';
        };
        fromSelect.addEventListener('change', sync);
        toSelect.addEventListener('change', sync);
        sync();
    }


    // Dates are typed as dd/mm/yyyy. Native date inputs follow the browser
    // locale, which differs between Arabic and English, so the format is ours.
    document.querySelectorAll('input[data-date]').forEach(function (input) {
        var format = function (raw) {
            var digits = raw.replace(/\D/g, '').slice(0, 8);
            if (digits.length > 4) return digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
            if (digits.length > 2) return digits.slice(0, 2) + '/' + digits.slice(2);
            return digits;
        };
        input.addEventListener('input', function () {
            var atEnd = input.selectionStart === input.value.length;
            input.value = format(input.value);
            if (atEnd) input.setSelectionRange(input.value.length, input.value.length);
        });
        input.addEventListener('blur', function () {
            var m = input.value.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
            if (m) {
                input.value = ('0' + m[1]).slice(-2) + '/' + ('0' + m[2]).slice(-2) + '/' + m[3];
            }
        });
    });

    // A calendar button beside every date field. The visible field stays the
    // typed dd/mm/yyyy text; the hidden native input only supplies the picker,
    // so the format never follows the browser locale.
    document.querySelectorAll('input[data-date]').forEach(function (input) {
        var wrap = document.createElement('div');
        wrap.className = 'date-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var proxy = document.createElement('input');
        proxy.type = 'date';
        proxy.className = 'date-proxy';
        proxy.tabIndex = -1;
        proxy.setAttribute('aria-hidden', 'true');

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'date-pick';
        button.setAttribute('aria-label', 'calendar');
        button.innerHTML = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';

        var open = function () {
            var m = input.value.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
            if (m) proxy.value = m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2);
            if (typeof proxy.showPicker === 'function') {
                try { proxy.showPicker(); return; } catch (e) { /* fall through */ }
            }
            proxy.click();
        };

        proxy.addEventListener('change', function () {
            var m = proxy.value.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (m) input.value = m[3] + '/' + m[2] + '/' + m[1];
        });
        button.addEventListener('click', open);

        wrap.appendChild(button);
        wrap.appendChild(proxy);
    });

    // Amount inputs: keep the numeric keypad on mobile and strip spaces.
    document.querySelectorAll('input[data-amount]').forEach(function (input) {
        input.setAttribute('inputmode', 'decimal');
        input.addEventListener('blur', function () {
            var value = input.value.replace(/\s/g, '').replace(/,/g, '');
            if (value !== '') input.value = value;
        });
    });
})();
