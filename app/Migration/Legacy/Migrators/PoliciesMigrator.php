<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: policies -> policies + policy_items.
| The JSON array `policies` becomes one policy_items row per bullet (in
| order); the adapter returns the same JSON text. One active policy at most.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class PoliciesMigrator extends AbstractMigrator
{
    protected string $source = 'policies';

    protected string $target = 'policies';

    protected array $drop = ['policies'];

    private bool $activeSeen = false;

    public function transform(object $row): iterable
    {
        $items = $row->policies === null ? [] : json_decode($row->policies, true);
        if (! is_array($items) || ! array_is_list($items) || array_filter($items, fn ($i) => ! is_string($i))) {
            yield $this->reject($row, 'policies is not a JSON array of strings', true);

            return;
        }
        if ($row->policies !== null && json_encode($items) !== $row->policies) {
            yield $this->note($row, 'policies JSON text would be re-encoded differently (spacing/escaping)', true);
        }
        if ((string) $row->is_active === '1') {
            if ($this->activeSeen) {
                yield $this->reject($row, 'second active policy (only one may be active)', true);

                return;
            }
            $this->activeSeen = true;
        }
        yield new Output('policies', $this->map($row));
        foreach ($items as $i => $body) {
            yield new Output('policy_items', ['policy_id' => $row->id, 'position' => $i + 1, 'body' => $body], false);
        }
    }
}
