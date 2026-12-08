/*!
 * Delivor admin panel enhancements
 *  1. Select2 on every dropdown of the app (searchable, same look everywhere).
 *  2. Filter bars for list (index) pages.
 *
 * Loaded right after jQuery (bundled.min.js) and BEFORE the page scripts, so the
 * filter values are ready for the very first DataTables request. DV.boot() is
 * called once at the end of the layout, after every page / theme script ran.
 *
 * Filter bar markup (see resources/views/components/filter-bar.blade.php):
 *   <div class="dv-filters" data-dv-filters data-table="#laravel_datatable" data-mode="auto|server|client">
 *     <select data-filter="region" data-col="5" data-match="exact" data-options="auto">...</select>
 *     <input type="date" data-filter="from" data-col="4" data-match="date-from">
 *   </div>
 *
 *  - server mode: values are sent with every DataTables request as filters[name]=value
 *    and applied by the controller.
 *  - client mode: rows already in the page are filtered in the browser, by column
 *    (works for DataTables and for plain HTML tables).
 *  - auto: server when the DataTable is server-side, client otherwise.
 */
(function ($, window, document) {
    'use strict';

    if (!$) { return; }

    var DV = window.DV = window.DV || {};

    /* ------------------------------------------------------------------ */
    /* Helpers                                                              */
    /* ------------------------------------------------------------------ */
    var stripDiv = document.createElement('div');

    function textOf(value) {
        if (value === null || value === undefined) { return ''; }
        var s = String(value);
        if (s.indexOf('<') !== -1) {
            stripDiv.innerHTML = s;
            s = stripDiv.textContent || stripDiv.innerText || '';
        }
        return s.replace(/\s+/g, ' ').trim();
    }

    function norm(value) { return textOf(value).toLowerCase(); }

    var MONTHS = { jan: 0, feb: 1, mar: 2, apr: 3, may: 4, jun: 5, jul: 6, aug: 7, sep: 8, oct: 9, nov: 10, dec: 11 };

    /** Parse the date formats used in the panel to a comparable yyyymmdd number (or null). */
    function dateKey(value) {
        var s = textOf(value);
        if (!s) { return null; }
        var m;
        // 2024-01-31, 2024-01-31 10:20:00, 2024/01/31
        if ((m = s.match(/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/))) { return +m[1] * 10000 + +m[2] * 100 + +m[3]; }
        // 31-01-2024, 31/01/2024, 31.01.2024
        if ((m = s.match(/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/))) { return +m[3] * 10000 + +m[2] * 100 + +m[1]; }
        // 31 Jan, 2024 / 31, Jan 2024 / 31 January 2024 / 31-Jan-2024
        if ((m = s.match(/^(\d{1,2})[\s,\-]+([A-Za-z]{3,})[\s,\-]+(\d{4})/)) && MONTHS[m[2].slice(0, 3).toLowerCase()] !== undefined) {
            return +m[3] * 10000 + (MONTHS[m[2].slice(0, 3).toLowerCase()] + 1) * 100 + +m[1];
        }
        // Jan 31, 2024
        if ((m = s.match(/^([A-Za-z]{3,})\s+(\d{1,2}),?\s+(\d{4})/)) && MONTHS[m[1].slice(0, 3).toLowerCase()] !== undefined) {
            return +m[3] * 10000 + (MONTHS[m[1].slice(0, 3).toLowerCase()] + 1) * 100 + +m[2];
        }
        // 01-2024 (month-year)
        if ((m = s.match(/^(\d{1,2})[-\/](\d{4})$/))) { return +m[2] * 10000 + +m[1] * 100 + 1; }
        return null;
    }

    function numberOf(value) {
        var n = parseFloat(textOf(value).replace(/[^0-9.\-]/g, ''));
        return isNaN(n) ? null : n;
    }

    function store(key, value) {
        try {
            if (value === null) { window.sessionStorage.removeItem(key); } else { window.sessionStorage.setItem(key, JSON.stringify(value)); }
        } catch (e) { /* storage disabled: filters simply are not remembered */ }
    }

    function load(key) {
        try { return JSON.parse(window.sessionStorage.getItem(key) || 'null'); } catch (e) { return null; }
    }

    function dataTables() { return $.fn.dataTable || null; }

    function isDataTable(node) {
        var DT = dataTables();
        return !!(DT && DT.isDataTable && DT.isDataTable(node));
    }

    /* ------------------------------------------------------------------ */
    /* 1. Select2 everywhere                                                */
    /* ------------------------------------------------------------------ */
    var SKIP_SELECTS = [
        '.no-select2', '[data-no-select2]', '.select2-hidden-accessible',
        '.dataTables_length select', '.swal2-container select',
        'select[size]:not([size="1"])', 'template select'
    ].join(',');

    function select2Options($select) {
        var $first = $select.find('option').first();
        var inFilterBar = $select.closest('[data-dv-filters]').length > 0;
        var opts = {
            // Selects sized with a grid class (e.g. "custom-select col-lg-11" next to a button) keep their width.
            width: /(^|\s)col(-\w+)*-\d+/.test($select.attr('class') || '') ? 'element' : '100%',
            // The search box appears as soon as the list is long enough to need it.
            minimumResultsForSearch: inFilterBar ? 6 : 8
        };
        var placeholder = $select.data('placeholder');
        if (!placeholder && $first.length && $first.val() === '') { placeholder = textOf($first.text()) || 'Select…'; }
        if (placeholder) {
            opts.placeholder = placeholder;
            // A small "x" to clear the choice, for optional dropdowns only.
            opts.allowClear = !$select.prop('multiple') && !$select.prop('required') && ($first.val() === '' || $select.data('allow-clear') === true);
        }
        if ($select.prop('multiple')) { opts.closeOnSelect = false; }
        var $modal = $select.closest('.modal');
        if ($modal.length) { opts.dropdownParent = $modal; }
        return opts;
    }

    DV.enhanceSelects = function (root) {
        if (!$.fn.select2) { return; }
        var $root = $(root || document);
        $root.find('select').addBack('select').not(SKIP_SELECTS).each(function () {
            // Leave alone selects that the page hides on purpose (their own display is none).
            var display = window.getComputedStyle ? window.getComputedStyle(this).display : this.style.display;
            if (display === 'none' || $(this).data('select2')) { return; }
            var $select = $(this);
            try {
                $select.select2(select2Options($select));
                watchSelectedOptions(this);
            } catch (e) {
                if (window.console) { console.warn('Select2 could not enhance', this, e); }
            }
        });
    };

    /** Keep the Select2 display in step when a script changes the value or the "selected" attribute. */
    function syncSelect2(select) {
        var $select = $(select);
        if ($select.data('select2')) { $select.trigger('change.select2'); }
    }

    function watchSelectedOptions(select) {
        if (!window.MutationObserver || select._dvObserved) { return; }
        select._dvObserved = true;
        new MutationObserver(function (records) {
            for (var i = 0; i < records.length; i++) {
                if (records[i].type === 'childList' || records[i].attributeName === 'selected') { syncSelect2(select); return; }
            }
        }).observe(select, { subtree: true, childList: true, attributes: true, attributeFilter: ['selected'] });
    }

    // $(select).val(x) from page scripts updates the Select2 display too.
    (function patchValHook() {
        var hook = $.valHooks.select;
        if (!hook || !hook.set || hook._dvPatched) { return; }
        var originalSet = hook.set;
        hook.set = function (elem) {
            var result = originalSet.apply(this, arguments);
            syncSelect2(elem);
            return result;
        };
        hook._dvPatched = true;
    })();

    // <button type="reset"> clears the native select; refresh Select2 after the browser did it.
    $(document).on('reset', 'form', function () {
        var form = this;
        setTimeout(function () { $(form).find('select').each(function () { syncSelect2(this); }); }, 0);
    });

    // Selects that arrive later (AJAX content, modals) are enhanced when they appear.
    function watchNewSelects() {
        if (!window.MutationObserver) { return; }
        var pending = false;
        new MutationObserver(function (records) {
            if (pending) { return; }
            for (var i = 0; i < records.length; i++) {
                var nodes = records[i].addedNodes;
                for (var j = 0; j < nodes.length; j++) {
                    var n = nodes[j];
                    if (n.nodeType === 1 && (n.tagName === 'SELECT' || (n.querySelector && n.querySelector('select'))) &&
                        !$(n).closest('.select2-container').length) {
                        pending = true;
                        setTimeout(function () { pending = false; DV.enhanceSelects(document.body); }, 30);
                        return;
                    }
                }
            }
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* ------------------------------------------------------------------ */
    /* 2. Filter bars                                                       */
    /* ------------------------------------------------------------------ */
    var bars = [];

    function FilterBar(el) {
        this.el = el;
        this.$el = $(el);
        this.tableSelector = this.$el.data('table');
        this.mode = this.$el.data('mode') || 'auto';
        this.key = 'dv.filters:' + window.location.pathname + ':' + (this.$el.data('key') || this.tableSelector);
        this.$fields = this.$el.find('[data-filter]');
        this.clientReady = false;
        this.restore();
        this.updateCount();
    }

    FilterBar.prototype.table = function () { return $(this.tableSelector).first(); };

    FilterBar.prototype.isServer = function () {
        if (this.mode === 'server') { return true; }
        if (this.mode === 'client') { return false; }
        var node = this.table()[0];
        if (!node || !isDataTable(node)) { return false; }
        var settings = $(node).DataTable().settings()[0];
        return !!(settings && settings.oFeatures && settings.oFeatures.bServerSide);
    };

    FilterBar.prototype.values = function () {
        var values = {};
        this.$fields.each(function () {
            var v = $(this).val();
            if (Array.isArray(v)) { v = v.filter(function (x) { return x !== ''; }); if (!v.length) { return; } }
            else if (v === null || v === undefined || String(v).trim() === '') { return; }
            values[$(this).data('filter')] = v;
        });
        return values;
    };

    FilterBar.prototype.restore = function () {
        var saved = load(this.key);
        if (!saved) { return; }
        this.$fields.each(function () {
            var name = $(this).data('filter');
            if (!Object.prototype.hasOwnProperty.call(saved, name)) { return; }
            if ($(this).attr('data-initial')) { return; } // a value chosen by the page (e.g. from the URL) wins
            var $f = $(this);
            // "auto" option lists are built later; remember the value until then.
            if ($f.is('select') && $f.data('options') === 'auto') { $f.data('pending', saved[name]); }
            if ($f.is('select') && !$f.find('option').filter(function () { return this.value == saved[name]; }).length && !$f.prop('multiple')) {
                $f.data('pending', saved[name]);
                return;
            }
            $f.val(saved[name]);
        });
    };

    FilterBar.prototype.save = function () {
        var v = this.values();
        store(this.key, Object.keys(v).length ? v : null);
    };

    FilterBar.prototype.updateCount = function () {
        var n = Object.keys(this.values()).length;
        this.$el.find('[data-filter-count]').text(n).prop('hidden', n === 0);
        this.$el.toggleClass('has-active', n > 0);
    };

    /** Rebuild dependent dropdowns (e.g. Town follows Route): options carry data-parent="<parent value>". */
    FilterBar.prototype.syncDependents = function (changedName) {
        var bar = this;
        this.$fields.filter('select[data-depends]').each(function () {
            var $child = $(this);
            var parentName = $child.data('depends');
            if (changedName && changedName !== parentName) { return; }
            if (!$child.data('allOptions')) { $child.data('allOptions', $child.find('option').clone()); }
            var parentValue = bar.$fields.filter('[data-filter="' + parentName + '"]').val() || '';
            var current = $child.val() || $child.data('pending') || '';
            var $options = $child.data('allOptions').filter(function () {
                var p = $(this).attr('data-parent');
                return this.value === '' || !parentValue || p === undefined || String(p) === String(parentValue);
            }).clone();
            $child.empty().append($options);
            $child.val($options.filter(function () { return this.value === current; }).length ? current : '');
            $child.removeData('pending');
        });
    };

    FilterBar.prototype.bind = function () {
        var bar = this;
        var timer = null;
        this.$fields.on('change', function () {
            bar.syncDependents($(this).data('filter'));
            bar.apply();
        });
        this.$fields.filter('input[type="text"], input[type="search"], input[type="number"]').on('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { bar.apply(); }, 300);
        });
        // Show / hide the fields (remembered for all list pages in this browser).
        try { if (window.localStorage.getItem('dv.filters.collapsed') === '1') { this.$el.addClass('is-collapsed'); } } catch (e) { /* ignore */ }
        this.$el.on('click', '[data-filter-collapse]', function (e) {
            e.preventDefault();
            bar.$el.toggleClass('is-collapsed');
            try { window.localStorage.setItem('dv.filters.collapsed', bar.$el.hasClass('is-collapsed') ? '1' : '0'); } catch (err) { /* ignore */ }
            if (!bar.$el.hasClass('is-collapsed')) { bar.$fields.filter('select').each(function () { syncSelect2(this); }); }
        });
        this.$el.on('click', '[data-filter-reset]', function (e) {
            e.preventDefault();
            bar.$fields.each(function () { $(this).val($(this).prop('multiple') ? [] : ''); });
            bar.syncDependents();
            bar.$fields.each(function () { syncSelect2(this); });
            bar.apply();
        });
    };

    FilterBar.prototype.apply = function () {
        this._active = null;
        this.save();
        this.updateCount();
        var $table = this.table();
        var node = $table[0];
        if (!node) { return; }
        if (isDataTable(node)) {
            var api = $table.DataTable();
            if (this.isServer()) { api.ajax.reload(); } else { api.draw(); }
        } else {
            this.filterPlainTable();
        }
    };

    /** The active column filters, computed once per draw instead of once per row. */
    FilterBar.prototype.activeFilters = function () {
        if (this._active) { return this._active; }
        var list = [];
        this.$fields.each(function () {
            var $f = $(this);
            var col = $f.data('col');
            if (col === undefined || col === '') { return; }
            var value = $f.val();
            if (value === null || value === undefined || value === '' || (Array.isArray(value) && !value.length)) { return; }
            list.push({
                cols: String(col).split(',').map(function (c) { return parseInt(c, 10); }),
                value: value,
                match: $f.data('match') || ($f.is('select') ? 'exact' : 'contains')
            });
        });
        this._active = list;
        return list;
    };

    /** Client mode: does this row (array of cell texts) pass every active filter? */
    FilterBar.prototype.matches = function (cells) {
        var active = this.activeFilters();
        for (var i = 0; i < active.length; i++) {
            var f = active[i];
            var passed = false;
            for (var j = 0; j < f.cols.length && !passed; j++) {
                passed = cellPasses(cells[f.cols[j]], f.value, f.match);
            }
            if (!passed) { return false; }
        }
        return true;
    };

    function cellPasses(cell, value, match) {
        var values = Array.isArray(value) ? value : [value];
        for (var i = 0; i < values.length; i++) {
            var v = values[i];
            switch (match) {
                case 'exact': if (norm(cell) === norm(v)) { return true; } break;
                case 'starts': if (norm(cell).indexOf(norm(v)) === 0) { return true; } break;
                case 'date-from': { var a = dateKey(cell), b = dateKey(v); if (a !== null && b !== null && a >= b) { return true; } break; }
                case 'date-to': { var c = dateKey(cell), d = dateKey(v); if (c !== null && d !== null && c <= d) { return true; } break; }
                case 'min': { var x = numberOf(cell), y = numberOf(v); if (x !== null && y !== null && x >= y) { return true; } break; }
                case 'max': { var p = numberOf(cell), q = numberOf(v); if (p !== null && q !== null && p <= q) { return true; } break; }
                default: if (norm(cell).indexOf(norm(v)) !== -1) { return true; }
            }
        }
        return false;
    }

    /** Client mode: fill data-options="auto" dropdowns from the values found in the column. */
    FilterBar.prototype.buildAutoOptions = function (columnValues) {
        this.$fields.filter('select[data-options="auto"]').each(function () {
            var $f = $(this);
            var col = parseInt(String($f.data('col')).split(',')[0], 10);
            var seen = {};
            var list = [];
            (columnValues(col) || []).forEach(function (raw) {
                var t = textOf(raw);
                if (t && t !== '-' && t !== '—' && !seen[t.toLowerCase()]) { seen[t.toLowerCase()] = true; list.push(t); }
            });
            list.sort(function (a, b) { return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }); });
            var keep = $f.data('pending') !== undefined ? $f.data('pending') : $f.val();
            $f.find('option').filter(function () { return this.value !== ''; }).remove();
            list.forEach(function (t) { $f.append($('<option>').val(t).text(t)); });
            if (keep !== undefined && keep !== null && keep !== '') { $f.val(keep); }
            $f.removeData('pending');
            syncSelect2(this);
        });
        this._active = null;
        this.updateCount();
    };

    /** Client mode for a DataTable (rows in the browser). */
    FilterBar.prototype.initClientDataTable = function () {
        if (this.clientReady) { return; }
        this.clientReady = true;
        var DT = dataTables();
        if (DT && !DT.ext.search._dvRegistered) {
            DT.ext.search.push(function (settings, searchData, index, rowData) {
                // Only client-side tables reach this hook (DataTables skips it for server-side ones).
                var bar = barForTable(settings.nTable);
                if (!bar) { return true; }
                // searchData has the HTML already stripped; fall back to the raw row for safety.
                return bar.matches(searchData || rowData || []);
            });
            DT.ext.search._dvRegistered = true;
        }
        var api = this.table().DataTable();
        this.buildAutoOptions(function (col) { return api.column(col).data().toArray(); });
        if (Object.keys(this.values()).length) { api.draw(); }
    };

    /**
     * Rows and cells of a plain container: a <table> (tbody rows / td cells) or any element whose
     * items carry data-filter-row, with their values in data-filter-cell elements (in column order).
     */
    FilterBar.prototype.rows = function () {
        var $target = this.table();
        return $target.is('table') ? $target.find('tbody > tr').not('.dv-filters-empty') : $target.find('[data-filter-row]');
    };

    function cellsOf(row) {
        var $row = $(row);
        var $cells = $row.is('tr') ? $row.children('td') : $row.find('[data-filter-cell]');
        return $cells.map(function () { return $(this).text(); }).get();
    }

    /** Client mode for a plain HTML table or card list (no DataTables). */
    FilterBar.prototype.initPlainTable = function () {
        if (this.clientReady) { return; }
        this.clientReady = true;
        var $rows = this.rows();
        this.buildAutoOptions(function (col) {
            return $rows.map(function () { return cellsOf(this)[col]; }).get();
        });
        this.filterPlainTable();
    };

    FilterBar.prototype.filterPlainTable = function () {
        var bar = this;
        var $target = this.table();
        var shown = 0;
        this.rows().each(function () {
            var $row = $(this);
            if ($row.is('tr') && $row.children('td').length <= 1 && $row.children('td').attr('colspan')) { return; } // "no data" row
            var ok = bar.matches(cellsOf(this));
            $row.toggleClass('d-none', !ok);
            if (ok) { shown++; }
        });
        var active = Object.keys(this.values()).length > 0;
        if ($target.is('table')) {
            var $empty = $target.find('tbody > tr.dv-filters-empty');
            if (!shown && active) {
                if (!$empty.length) {
                    var cols = $target.find('thead tr').first().children().length || 1;
                    $target.find('tbody').append('<tr class="dv-filters-empty"><td colspan="' + cols + '" class="text-center text-muted py-4">No rows match the filters</td></tr>');
                }
            } else {
                $empty.remove();
            }
        } else {
            var $note = $target.find('.dv-filters-empty');
            if (!shown && active) {
                if (!$note.length) { $target.append('<div class="dv-filters-empty col-12 text-center text-muted py-4">Nothing matches the filters</div>'); }
            } else {
                $note.remove();
            }
        }
    };

    FilterBar.prototype.initClient = function () {
        var node = this.table()[0];
        if (!node) { return; }
        if (isDataTable(node)) {
            if (!this.isServer()) { this.initClientDataTable(); }
        } else {
            this.initPlainTable();
        }
    };

    function barForTable(node) {
        for (var i = 0; i < bars.length; i++) {
            if ($(node).is(bars[i].tableSelector)) { return bars[i]; }
        }
        return null;
    }

    DV.filterBars = bars;
    DV.filterBarFor = function (tableSelector) { return barForTable($(tableSelector)[0]); };

    // Early phase (before the page scripts): read the bars and their remembered values,
    // so even the first server-side request already carries the filters.
    $('[data-dv-filters]').each(function () { bars.push(new FilterBar(this)); });
    bars.forEach(function (bar) { bar.syncDependents(); });

    $(document).on('preXhr.dt', function (e, settings, data) {
        var bar = barForTable(settings.nTable);
        if (bar && data && typeof data === 'object') { data.filters = bar.values(); }
    });

    // Client-side DataTables created after DV.boot() (or re-created) are picked up here.
    $(document).on('init.dt', function (e, settings) {
        var bar = barForTable(settings.nTable);
        if (bar && DV.booted && !bar.isServer()) { bar.clientReady = false; bar.initClientDataTable(); }
    });

    /* ------------------------------------------------------------------ */
    /* Boot (called at the end of the layout, after all page scripts)       */
    /* ------------------------------------------------------------------ */
    DV.boot = function () {
        if (DV.booted) { return; }
        DV.booted = true;
        bars.forEach(function (bar) { bar.bind(); bar.initClient(); });
        DV.enhanceSelects(document);
        watchNewSelects();
        // Bootstrap modals: enhance their selects when shown (width is right once visible).
        $(document).on('shown.bs.modal', '.modal', function () { DV.enhanceSelects(this); });
    };
})(window.jQuery, window, document);
