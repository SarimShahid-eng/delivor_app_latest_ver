<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: the 35 admin rights, in the same order as
| the `permissions` seed in schema/new_schema.sql (id = position + 1).
*/

namespace App\Migration\Legacy\Support;

final class PermissionCatalog
{
    public const KEYS = [
        'routs_view', 'routs_add', 'routs_edit', 'routs_delete',
        'town_view', 'town_add', 'town_edit', 'town_delete',
        'company_view', 'company_add', 'company_edit', 'company_delete',
        'customer_view', 'customer_add', 'customer_edit',
        'product_view', 'product_add', 'product_edit', 'product_delete',
        'group_view', 'group_add', 'group_edit', 'group_delete',
        'employees_view', 'employees_add', 'employees_edit', 'employees_delete',
        'task_view', 'task_add', 'task_edit', 'task_delete',
        'orders_view', 'orders_update',
        'orders_return_view', 'orders_return_update',
    ];

    public static function idFor(string $key): ?int
    {
        $i = array_search($key, self::KEYS, true);

        return $i === false ? null : $i + 1;
    }
}
