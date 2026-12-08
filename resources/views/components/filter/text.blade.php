{{--
    A free-text filter ("contains"). Sends filters[name].
      col : column index (or "1,2") to search in, for client-side filtering
--}}
@props(['name', 'label', 'col' => null, 'placeholder' => 'Type to search…', 'match' => 'contains'])

<div class="dv-filter">
    <label>{{ $label }}</label>
    <input type="text" class="form-control" data-filter="{{ $name }}" data-match="{{ $match }}" placeholder="{{ $placeholder }}" autocomplete="off"
           @if (! is_null($col)) data-col="{{ $col }}" @endif aria-label="{{ $label }}">
</div>
