{{--
    A dropdown filter (Select2 is applied automatically).
      name     : filter name (sent to the server as filters[name])
      label    : field label
      options  : [value => label]  or  [['value' => .., 'label' => .., 'parent' => ..], ...]
                 (ignored when auto = true: the options are read from the table column)
      col      : column index (or "2,3") to compare with, for client-side filtering
      auto     : build the options from the values found in the column (client-side tables)
      match    : exact (default) | contains | starts
      depends  : name of another filter; only options whose 'parent' equals its value are shown
      all      : label of the empty choice
      value    : preselected value (wins over the value remembered from the last visit)
--}}
@props([
    'name', 'label', 'options' => [], 'col' => null, 'auto' => false, 'match' => null,
    'depends' => null, 'all' => 'All', 'multiple' => false, 'wide' => false, 'value' => null,
])

@php($id = 'f-' . \Illuminate\Support\Str::slug($name) . '-' . \Illuminate\Support\Str::random(4))

<div class="dv-filter {{ $wide ? 'dv-filter--wide' : '' }}">
    <label for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" class="form-control" data-filter="{{ $name }}" data-placeholder="{{ $all }}"
            @if (! is_null($col)) data-col="{{ $col }}" @endif
            @if ($match) data-match="{{ $match }}" @endif
            @if ($auto) data-options="auto" @endif
            @if ($depends) data-depends="{{ $depends }}" @endif
            @if ($multiple) multiple @endif
            @if (! is_null($value) && $value !== '') data-initial="1" @endif
            {{ $attributes }}>
        @unless ($multiple)
            <option value="">{{ $all }}</option>
        @endunless
        @unless ($auto)
            @foreach ($options as $optionValue => $option)
                @if (is_array($option))
                    <option value="{{ $option['value'] }}" @isset($option['parent']) data-parent="{{ $option['parent'] }}" @endisset
                        @selected(! is_null($value) && (string) $value === (string) $option['value'])>{{ $option['label'] }}</option>
                @else
                    <option value="{{ $optionValue }}" @selected(! is_null($value) && (string) $value === (string) $optionValue)>{{ $option }}</option>
                @endif
            @endforeach
        @endunless
    </select>
</div>
