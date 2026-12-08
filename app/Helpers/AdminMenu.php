<?php

namespace App\Helpers;

/**
 * The admin panel navigation, shared by the sidebar layout and the top-menu layout.
 *
 * Every entry keeps the exact permission check the legacy top menu used
 * (CommonHelpers::rights(...) / is_admin / company role). Hidden entries and
 * sections with no visible entries are already removed from the result.
 */
class AdminMenu
{
    /**
     * @return array<int, array{title: string, items: array<int, array>}>
     */
    public static function sections(): array
    {
        $user = auth()->user();
        $can = fn ($right) => CommonHelpers::rights($right);

        $sections = [
            [
                'title' => 'Overview',
                'icon' => 'fe-grid',
                'items' => [
                    ['label' => 'Dashboard', 'icon' => 'fe-grid', 'route' => 'admin.home', 'active' => ['admin.home']],
                    ['label' => 'Company Products', 'icon' => 'fe-package', 'route' => 'admin.company.products', 'active' => ['admin.company.products'], 'show' => $user->user_role == 'company'],
                    ['label' => 'Notifications', 'icon' => 'fe-bell', 'route' => 'admin.notification.all_notifications', 'active' => ['admin.notification.*']],
                ],
            ],
            [
                'title' => 'Sales',
                'icon' => 'fe-shopping-cart',
                'items' => [
                    ['label' => 'Orders', 'icon' => 'fe-shopping-cart', 'show' => $can('orders_view'), 'active' => ['admin.orders', 'admin.view_order', 'admin.view.*', 'admin.order.*', 'admin.view_completed_order', 'admin.completed_order', 'admin.files', 'admin.orders.return', 'admin.order_return.*'],
                        'children' => [
                            ['label' => 'All Orders', 'route' => 'admin.orders', 'active' => ['admin.orders', 'admin.view_order', 'admin.view.*', 'admin.order.*']],
                            ['label' => 'Completed (Invoiced)', 'route' => 'admin.view_completed_order', 'params' => [1], 'active' => ['admin.view_completed_order', 'admin.completed_order']],
                            ['label' => 'File Import / Export', 'route' => 'admin.files', 'active' => ['admin.files']],
                        ]],
                    ['label' => 'Expiry Returns', 'icon' => 'fe-rotate-ccw', 'show' => $can('orders_return_view'), 'active' => ['admin.pending_orders', 'customer.*', 'admin.approved_orders*', 'admin.lifted_orders', 'admin.rejected_orders', 'admin.vendor_claim*'],
                        'children' => [
                            ['label' => 'Pending', 'route' => 'admin.pending_orders', 'active' => ['admin.pending_orders', 'customer.pending_orders*', 'customer.search_pending_orders']],
                            ['label' => 'Approved', 'route' => 'admin.approved_orders', 'active' => ['admin.approved_orders*']],
                            ['label' => 'Lifted', 'route' => 'admin.lifted_orders', 'active' => ['admin.lifted_orders', 'customer.lifted_orders.*']],
                            ['label' => 'Rejected', 'route' => 'admin.rejected_orders', 'active' => ['admin.rejected_orders', 'customer.rejected_orders.*']],
                            ['label' => 'Vendor Claim', 'route' => 'admin.vendor_claims', 'active' => ['admin.vendor_claims*', 'admin.vendor_claim_orders*', 'admin.vendor_claim_order_details*']],
                        ]],
                ],
            ],
            [
                'title' => 'Network',
                'icon' => 'fe-map',
                'items' => [
                    ['label' => 'Routes', 'icon' => 'fe-map', 'route' => 'admin.regions', 'show' => $can('routs_view'), 'active' => ['admin.regions', 'admin.region.*']],
                    ['label' => 'Towns', 'icon' => 'fe-map-pin', 'route' => 'admin.town', 'show' => $can('town_view'), 'active' => ['admin.town', 'admin.town.*']],
                    ['label' => 'Customers', 'icon' => 'fe-users', 'show' => $can('customer_view'), 'active' => ['admin.customers*', 'admin.customer.*'],
                        'children' => [
                            ['label' => 'View Customers', 'route' => 'admin.customers', 'active' => ['admin.customers', 'admin.customer.edit']],
                            ['label' => 'Add Customer', 'route' => 'admin.customers.add', 'show' => $can('customer_add'), 'active' => ['admin.customers.add']],
                        ]],
                ],
            ],
            [
                'title' => 'Catalog',
                'icon' => 'fe-package',
                'items' => [
                    ['label' => 'Companies', 'icon' => 'fe-briefcase', 'show' => $can('company_view'), 'active' => ['admin.company', 'admin.company.add', 'admin.company.edit'],
                        'children' => [
                            ['label' => 'View Companies', 'route' => 'admin.company', 'active' => ['admin.company', 'admin.company.edit']],
                            ['label' => 'Add Company', 'route' => 'admin.company.add', 'show' => $can('company_add'), 'active' => ['admin.company.add']],
                        ]],
                    ['label' => 'Products', 'icon' => 'fe-package', 'show' => $can('product_view'), 'active' => ['admin.products*'],
                        'children' => [
                            ['label' => 'View Products', 'route' => 'admin.products', 'active' => ['admin.products', 'admin.products.edit']],
                            ['label' => 'Add Product', 'route' => 'admin.products.add', 'show' => $can('product_add'), 'active' => ['admin.products.add']],
                        ]],
                    ['label' => 'Groups', 'icon' => 'fe-layers', 'route' => 'admin.groups', 'show' => $can('group_view'), 'active' => ['admin.groups', 'admin.group.*']],
                ],
            ],
            [
                'title' => 'Team',
                'icon' => 'fe-user-check',
                'items' => [
                    ['label' => 'Employees', 'icon' => 'fe-user-check', 'show' => $can('employees_view'), 'active' => ['admin.employee', 'admin.employee.*', 'admin.employees.*', 'admin.target.*'],
                        'children' => [
                            ['label' => 'View Employees', 'route' => 'admin.employee', 'active' => ['admin.employee', 'admin.employees.edit', 'admin.employee.view_task', 'admin.target.*']],
                            ['label' => 'Add Employee', 'route' => 'admin.employee.add', 'show' => $can('employees_add'), 'active' => ['admin.employee.add']],
                        ]],
                    ['label' => 'Tasks', 'icon' => 'fe-clipboard', 'show' => $can('task_add'), 'active' => ['admin.task*'],
                        'children' => [
                            ['label' => 'Assign Task', 'route' => 'admin.task', 'active' => ['admin.task', 'admin.task.*']],
                            ['label' => 'Task Workflows', 'route' => 'admin.task_workflow.index', 'active' => ['admin.task_workflow.*']],
                        ]],
                ],
            ],
            [
                'title' => 'Administration',
                'icon' => 'fe-settings',
                'items' => [
                    ['label' => 'Stock', 'icon' => 'fe-database', 'show' => (bool) $user->is_admin, 'active' => ['admin.imports.*', 'admin.uploads.*'],
                        'children' => [
                            ['label' => 'Stock', 'route' => 'admin.imports.show', 'active' => ['admin.imports.show', 'admin.imports.search', 'admin.imports.stock']],
                            ['label' => 'Bonus PDFs', 'route' => 'admin.uploads.bonus.pdf', 'active' => ['admin.uploads.bonus.pdf']],
                        ]],
                    ['label' => 'Users', 'icon' => 'fe-shield', 'show' => (bool) $user->is_admin, 'active' => ['admin.users*'],
                        'children' => [
                            ['label' => 'View Users', 'route' => 'admin.users', 'active' => ['admin.users', 'admin.users.edit']],
                            ['label' => 'Add User', 'route' => 'admin.users.add', 'active' => ['admin.users.add']],
                        ]],
                    ['label' => 'Policies', 'icon' => 'fe-file-text', 'route' => 'admin.policies.index', 'active' => ['admin.policies.*']],
                ],
            ],
        ];

        $isActive = fn (array $patterns) => $patterns !== [] && request()->routeIs(...$patterns);

        // Drop hidden entries, resolve URLs and active states once, for both layouts.
        return collect($sections)
            ->map(function (array $section) use ($isActive) {
                $section['items'] = collect($section['items'])
                    ->filter(fn ($item) => $item['show'] ?? true)
                    ->map(function (array $item) use ($isActive) {
                        $item['is_active'] = $isActive($item['active'] ?? []);
                        $item['children'] = collect($item['children'] ?? [])
                            ->filter(fn ($child) => $child['show'] ?? true)
                            ->map(function (array $child) use ($isActive) {
                                $child['url'] = route($child['route'], $child['params'] ?? []);
                                $child['is_active'] = $isActive($child['active'] ?? []);

                                return $child;
                            })
                            ->values()
                            ->all();
                        $item['url'] = isset($item['route']) ? route($item['route'], $item['params'] ?? []) : null;

                        return $item;
                    })
                    // An entry with children but none visible would be an empty dropdown.
                    ->filter(fn ($item) => $item['url'] !== null || $item['children'] !== [])
                    ->values()
                    ->all();
                $section['is_active'] = collect($section['items'])->contains('is_active', true);

                return $section;
            })
            ->filter(fn ($section) => $section['items'] !== [])
            ->values()
            ->all();
    }
}
