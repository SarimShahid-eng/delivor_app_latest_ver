<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: insertable columns of every NEW table,
| in table order, with the value used when a migrator does not set one
| ([has_default, default]). Generated from database/legacy/new_schema.sql
| (generated columns such as live_key are left out — MySQL computes them).
| Every output row is normalised against this list, so a typo in a migrator
| fails loudly instead of writing a wrong column.
*/

namespace App\Migration\Legacy\Support;

final class TargetSchema
{
    public const SQL_DEFAULT = "\0DEFAULT";

    public const TABLES = [
        'admins' => ['id' => [true, null], 'firstname' => [false, null], 'lastname' => [true, null], 'image' => [true, null], 'email' => [false, null], 'user_role' => [true, 'user'], 'password' => [false, null], 'is_active' => [true, '1'], 'created_by' => [true, null], 'remember_token' => [true, null], 'company_id' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'companies' => ['id' => [true, null], 'company_name' => [false, null], 'division' => [true, null], 'ph_num' => [true, null], 'parent_id' => [true, null], 'status' => [true, '1'], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'is_placeholder' => [true, '0'], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'users' => ['id' => [true, null], 'user_name' => [false, null], 'password' => [false, null], 'user_role' => [false, null], 'is_active' => [true, '1'], 'device_token' => [true, null], 'api_token' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'regions' => ['id' => [true, null], 'region_name' => [false, null], 'area_name' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'towns' => ['id' => [true, null], 'region_id' => [false, null], 'town_name' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'customers' => ['id' => [true, null], 'user_id' => [false, null], 'customer_code' => [false, null], 'customer_name' => [false, null], 'address' => [true, null], 'contact_person' => [true, null], 'ph_num' => [true, null], 'region_id' => [false, null], 'town_id' => [false, null], 'username' => [false, null], 'user_role' => [true, 'customer'], 'license_no' => [true, null], 'license_exp' => [true, null], 'value' => [true, null], 'is_active' => [true, '1'], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'employees' => ['id' => [true, null], 'user_id' => [false, null], 'emp_code' => [true, null], 'employee_name' => [false, null], 'reminder' => [true, null], 'home_phone' => [true, null], 'imei' => [false, null], 'sim_number' => [false, null], 'category' => [false, null], 'username' => [false, null], 'password' => [false, null], 'shop_close_pattern' => [true, null], 'no_order_pattern' => [true, null], 'order_recieved_pattern' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'address' => [true, null], 'user_role' => [true, 'employee'], 'device_token' => [false, null], 'is_active' => [true, '1'], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'groups' => ['id' => [true, null], 'group_name' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'company_group' => ['id' => [true, null], 'group_id' => [false, null], 'company_id' => [false, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'customer_group' => ['id' => [true, null], 'group_id' => [false, null], 'customer_id' => [false, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'products' => ['id' => [true, null], 'company_id' => [false, null], 'sub_company_id' => [true, null], 'product_code' => [true, null], 'product_name' => [false, null], 'packing' => [true, null], 'enlist_code' => [true, null], 'unit_price' => [true, '0.00'], 'max_qty' => [true, '10.00'], 'retail_price' => [true, '0.00'], 'gst' => [true, '0.00'], 'gst_amt' => [true, '0.00'], 'image' => [true, null], 'bonus' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'is_bonus' => [true, '0'], 'status' => [true, '1'], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'stocks' => ['id' => [true, null], 'product_code' => [true, null], 'product_title' => [false, null], 'batch_no' => [false, null], 'expiry_date' => [false, null], 'qty' => [false, null], 'rate' => [false, null], 'product_id' => [true, null]],
        'bonus_pdfs' => ['id' => [true, null], 'file_name' => [false, null], 'file_path' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'tasks' => ['id' => [true, null], 'employee_id' => [false, null], 'period' => [false, null], 'group_id' => [true, null], 'target' => [true, null], 'achieve_target' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'region_task' => ['id' => [true, null], 'region_id' => [false, null], 'task_id' => [false, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'task_targets' => ['id' => [true, null], 'task_id' => [false, null], 'company_id' => [false, null], 'target_amt' => [false, null], 'achieve_target' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'task_workflows' => ['id' => [true, null], 'title' => [false, null], 'employee_id' => [false, null], 'period' => [false, null], 'group_id' => [true, null], 'target' => [true, null], 'achieve_target' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'region_task_workflow' => ['id' => [true, null], 'task_workflow_id' => [false, null], 'region_id' => [false, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'task_workflow_targets' => ['id' => [true, null], 'task_workflow_id' => [false, null], 'company_id' => [false, null], 'target_amt' => [false, null], 'achieve_target' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'employee_targets' => ['id' => [true, null], 'employee_id' => [false, null], 'period' => [false, null], 'target' => [false, null], 'achieve_target' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'orders' => ['id' => [true, null], 'customer_id' => [false, null], 'employee_id' => [true, null], 'order_date' => [true, null], 'delivery_date' => [true, null], 'total_amount' => [true, '0.00'], 'visit_status' => [false, null], 'lat' => [false, null], 'lng' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'order_status' => [false, null], 'order_by' => [true, 'employee'], 'order_at' => [true, null]],
        'order_items' => ['id' => [true, null], 'order_id' => [false, null], 'product_id' => [false, null], 'item_price' => [false, null], 'qty' => [false, null], 'subtotal' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'batch_code' => [true, null], 'expiry_date' => [true, null]],
        'order_returns' => ['id' => [true, null], 'customer_id' => [false, null], 'total_amount' => [true, '0.00'], 'status' => [true, 'pending'], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'approval_date' => [true, null], 'lifted_by' => [true, null]],
        'order_return_items' => ['id' => [true, null], 'order_return_id' => [false, null], 'product_id' => [false, null], 'item_price' => [false, null], 'qty' => [false, null], 'subtotal' => [false, null], 'status' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'batch_code' => [true, null], 'expiry_date' => [true, null]],
        'vendor_claims' => ['id' => [true, null], 'company_id' => [false, null], 'total_amount' => [true, '0.00'], 'status' => [true, 'vendor_claim'], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null]],
        'vendor_claim_items' => ['id' => [true, null], 'vendor_claim_id' => [false, null], 'product_id' => [false, null], 'item_price' => [false, null], 'qty' => [false, null], 'subtotal' => [false, null], 'status' => [true, 'vendor_claim'], 'batch_code' => [false, null], 'expiry_date' => [false, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'booked_orders' => ['id' => [true, null], 'invoice_number' => [false, null], 'customer_code' => [false, null], 'employee_code' => [false, null], 'total_amount' => [false, null], 'status' => [false, null], 'order_process_date' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'customer_id' => [true, null], 'employee_id' => [true, null]],
        'booked_order_items' => ['id' => [true, null], 'invoice_number' => [true, null], 'product_code' => [true, null], 'rate' => [true, null], 'qty' => [true, null], 'bonus' => [true, null], 'subtotal' => [true, null], 'batch_code' => [true, null], 'expiry_date' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null], 'booked_order_id' => [true, null], 'product_id' => [true, null]],
        'booked_order_imports' => ['id' => [true, null], 'file_name' => [false, null], 'created_at' => [false, null], 'updated_at' => [false, null]],
        'policies' => ['id' => [true, null], 'title' => [false, null], 'is_active' => [true, '1'], 'created_at' => [true, null], 'updated_at' => [true, null], 'created_by' => [true, null], 'updated_by' => [true, null]],
        'app_versions' => ['id' => [true, null], 'android_version' => [false, null], 'ios_version' => [true, null], 'created_at' => [true, self::SQL_DEFAULT], 'updated_at' => [true, null]],
        'api_logs' => ['id' => [true, null], 'user_id' => [true, null], 'url' => [true, null], 'device_info' => [true, null], 'endpoint' => [true, null], 'response' => [true, null], 'ip' => [true, null], 'request_data' => [true, null], 'created_at' => [true, self::SQL_DEFAULT]],
        'sites' => ['id' => [true, null], 'site_name' => [false, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'locations' => ['id' => [true, null], 'location_name' => [false, null], 'site' => [true, null], 'deleted_at' => [true, null], 'created_at' => [true, null], 'updated_at' => [true, null]],
        'password_resets' => ['email' => [false, null], 'token' => [false, null], 'created_at' => [true, null]],
        'migrations' => ['id' => [true, null], 'migration' => [false, null], 'batch' => [false, null]],
        'failed_jobs' => ['id' => [true, null], 'connection' => [false, null], 'queue' => [false, null], 'payload' => [false, null], 'exception' => [false, null], 'failed_at' => [true, self::SQL_DEFAULT], 'uuid' => [true, null]],
        'permissions' => ['id' => [true, null], 'key' => [false, null], 'module' => [false, null], 'action' => [false, null], 'label' => [false, null], 'sort_order' => [true, '0']],
        'admin_permissions' => ['admin_id' => [false, null], 'permission_id' => [false, null], 'created_at' => [true, null]],
        'policy_items' => ['id' => [true, null], 'policy_id' => [false, null], 'position' => [false, null], 'body' => [false, null]],
        'legacy_archived_rows' => ['id' => [true, null], 'source_table' => [false, null], 'source_id' => [true, null], 'reason' => [false, null], 'payload' => [false, null], 'archived_at' => [true, self::SQL_DEFAULT]],
    ];

    /** @return list<string> */
    public static function columns(string $table): array
    {
        return array_keys(self::TABLES[$table] ?? throw new \InvalidArgumentException("Unknown new table [$table]"));
    }

    /** Puts the row in table column order and fills the columns the migrator left out. */
    public static function normalise(string $table, array $row): array
    {
        $spec = self::TABLES[$table] ?? throw new \InvalidArgumentException("Unknown new table [$table]");
        if ($unknown = array_diff(array_keys($row), array_keys($spec))) {
            throw new \LogicException("Migrator for [$table] produced unknown column(s): ".implode(', ', $unknown));
        }
        $out = [];
        foreach ($spec as $col => [$hasDefault, $default]) {
            if (array_key_exists($col, $row)) {
                $out[$col] = $row[$col];
            } elseif ($hasDefault) {
                $out[$col] = $default;
            } else {
                throw new \LogicException("Migrator for [$table] did not set required column [$col]");
            }
        }

        return $out;
    }
}
