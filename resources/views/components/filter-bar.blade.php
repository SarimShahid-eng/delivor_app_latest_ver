{{--
    Filter bar for a list page. Fields go in the slot (<x-filter.select>, <x-filter.date-range>, <x-filter.text>).
    Handled by public/admin_assets/ui/dv-enhance.js:
      - server-side DataTables send the values as filters[name]=value (the controller applies them),
      - client-side DataTables and plain tables are filtered in the browser by column.
    Values are remembered for the browser tab (sessionStorage) until "Reset".

    Props:
      table : CSS selector of the table to filter (e.g. "#laravel_datatable")
      mode  : auto (default) | server | client
      key   : optional storage key when a page has several bars for the same table
      hint  : optional help line under the fields
--}}
@props(['table', 'mode' => 'auto', 'key' => null, 'title' => 'Filters', 'hint' => null])

<div {{ $attributes->merge(['class' => 'dv-filters']) }} data-dv-filters data-table="{{ $table }}" data-mode="{{ $mode }}"
     @if ($key) data-key="{{ $key }}" @endif>
    <div class="dv-filters__head">
        <p class="dv-filters__title">
            <i class="fe-filter" aria-hidden="true"></i> {{ $title }}
            <span class="dv-filters__count" data-filter-count hidden title="Active filters">0</span>
        </p>
        <button type="button" class="btn btn-sm btn-light" data-filter-reset>
            <i class="fe-rotate-ccw mr-1" aria-hidden="true"></i> Reset
        </button>
        <button type="button" class="dv-filters__toggle" data-filter-collapse aria-label="Show or hide the filters" title="Show / hide filters">
            <i class="fe-chevron-down" aria-hidden="true"></i>
        </button>
    </div>
    <div class="dv-filters__body">
        {{ $slot }}
    </div>
    @if ($hint)
        <p class="dv-filters__hint">{{ $hint }}</p>
    @endif
</div>
