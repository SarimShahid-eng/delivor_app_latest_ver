<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Reads the values sent by a list page's filter bar (filters[name]=value,
 * see resources/views/components/filter-bar.blade.php). Missing or empty
 * values come back as null, so a filter is simply skipped when it is not set.
 */
trait IndexFilters
{
    /** A trimmed text value, or null. */
    protected function filterValue(Request $request, string $name): ?string
    {
        $value = $request->input('filters.' . $name);

        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * A hashed id decoded to the real id, or null when the filter is not set.
     * An invalid hash gives 0 (matches nothing) instead of an error page.
     */
    protected function filterId(Request $request, string $name): ?int
    {
        $value = $this->filterValue($request, $name);

        if ($value === null) {
            return null;
        }

        try {
            return (int) (\Hashids::decode($value)[0] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** A Y-m-d date, or null when it is not set or not a valid date. */
    protected function filterDate(Request $request, string $name): ?string
    {
        $value = $this->filterValue($request, $name);

        if ($value === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y) ? $value : null;
    }

    /** "1" / "0" style flags, or null. */
    protected function filterBool(Request $request, string $name): ?bool
    {
        $value = $this->filterValue($request, $name);

        return $value === null ? null : in_array(strtolower($value), ['1', 'true', 'yes', 'active', 'on'], true);
    }
}
