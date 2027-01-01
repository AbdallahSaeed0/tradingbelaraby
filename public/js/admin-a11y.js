/*
 * Accessible names for dashboard controls that only show an icon or a placeholder.
 * Text comes from what is already on the page (label, placeholder, first option, column title);
 * window.adminA11yText supplies translated names for icon buttons and checkboxes.
 */
(function () {
    var text = window.adminA11yText || {};
    var icons = [
        ['fa-eye', 'view'], ['fa-edit', 'edit'], ['fa-pen', 'edit'], ['fa-trash', 'delete'], ['fa-times', 'remove'],
        ['fa-chart', 'analytics'], ['fa-filter', 'filter'], ['fa-search', 'search'], ['fa-sync', 'reset'], ['fa-refresh', 'reset'], ['fa-redo', 'reset'],
        ['fa-th', 'grid'], ['fa-list', 'list'], ['fa-copy', 'copy'], ['fa-download', 'download'], ['fa-external', 'open'],
        ['fa-exchange', 'status'], ['fa-toggle', 'status'], ['fa-reply', 'reply'], ['fa-plus', 'add'], ['fa-globe', 'language']
    ];

    function clean(value) { return (value || '').replace(/\s+/g, ' ').replace(/\*\s*$/, '').trim(); }

    function nameField(field) {
        if (field.type === 'hidden' || field.getAttribute('aria-label') || field.getAttribute('aria-labelledby') || (field.labels && field.labels.length)) return;
        var name = '';
        if (field.type === 'checkbox' || field.type === 'radio') {
            if (/select_?all/i.test(field.id)) name = text.selectAll;
            else if (/toggle/i.test(field.className)) name = text.status;
            else if (field.closest('tr, .card')) name = text.selectRow;
        } else {
            var group = field.closest('.mb-3, .form-group, [class*="col"]');
            var label = group && group.querySelector('label');
            if (label && !label.control) name = label.textContent;
            name = clean(name) || field.placeholder || field.title;
            if (!name && field.tagName === 'SELECT' && field.options.length) name = field.options[0].text;
        }
        if (clean(name)) field.setAttribute('aria-label', clean(name));
    }

    function nameButton(button) {
        if (button.getAttribute('aria-label') || clean(button.textContent) || button.querySelector('img[alt]:not([alt=""])')) return;
        var name = button.title || button.dataset.bsOriginalTitle;
        var icon = !name && button.querySelector('i');
        if (icon) {
            var match = icons.find(function (entry) { return icon.className.indexOf(entry[0]) !== -1; });
            name = match && text[match[1]];
        }
        if (name) {
            button.setAttribute('aria-label', name);
            if (!button.title) button.title = name;
        }
    }

    function run() {
        document.querySelectorAll('main input, main select, main textarea').forEach(nameField);
        document.querySelectorAll('main button, main a.btn').forEach(nameButton);
        // Each page needs one main heading; older pages use an h2-h5 title
        if (!document.querySelector('main h1')) {
            var title = document.querySelector('main .page-title, main h2, main h3, main h4');
            if (title) { title.setAttribute('role', 'heading'); title.setAttribute('aria-level', '1'); }
        }
    }

    var queued = false;
    function queue() {
        if (queued) return;
        queued = true;
        setTimeout(function () { queued = false; run(); }, 150);
    }

    document.addEventListener('DOMContentLoaded', function () {
        run();
        var main = document.querySelector('main');
        if (main) new MutationObserver(queue).observe(main, { childList: true, subtree: true });
    });
})();
