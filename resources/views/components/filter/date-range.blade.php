{{--
    A from / to date filter. Sends filters[{name}_from] and filters[{name}_to] (Y-m-d).
      col : column index holding the date, for client-side filtering
--}}
@props(['name', 'label', 'col' => null])

<div class="dv-filter dv-filter--wide">
    <label>{{ $label }}</label>
    <div class="dv-filter__range">
        <input type="date" class="form-control" data-filter="{{ $name }}_from" data-match="date-from" aria-label="{{ $label }} from"
               @if (! is_null($col)) data-col="{{ $col }}" @endif>
        <span>to</span>
        <input type="date" class="form-control" data-filter="{{ $name }}_to" data-match="date-to" aria-label="{{ $label }} to"
               @if (! is_null($col)) data-col="{{ $col }}" @endif>
    </div>
</div>
