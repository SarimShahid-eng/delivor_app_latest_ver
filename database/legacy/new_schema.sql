-- =============================================================================
-- Pharmex Distribution System (Delivor) — NEW DATABASE SCHEMA  (Phase 2, rev 2)
-- GRK AFRIDI — 2026-12-07 — rev 2: DATETIME everywhere, no column shrinks,
--   API-visible columns kept in their original order, emp_code unique among
--   live rows, tested on MySQL 8.0.36 and MariaDB 10.11.
--
-- Target  : MySQL 8.0.16+ (production: 8.0.30). Charset utf8mb4_unicode_ci.
--
-- Rules (details per column in docs/mapping.md):
--  * IDs: every table keeps its old integer IDs (hashid URLs + Android app).
--  * Every legacy column keeps its position, NULL-ability, default and size
--    (Eloquent serialises columns in table order -> the API JSON key order
--    stays identical). New columns are appended at the end and hidden from JSON.
--  * Dates: DATETIME, values copied as the same wall-clock app time
--    (Asia/Karachi), no time-zone conversion anywhere.
--  * Money: DOUBLE(M,D) -> DECIMAL(M+4,D) (prints the same text). Plain DOUBLE
--    columns stay DOUBLE: the API prints them verbatim and a DECIMAL could
--    print float sums differently.
--  * Soft-deleted rows don't block uniqueness: live_key = 1 / NULL.
--  * Foreign keys are added at the end (ALTER TABLE) so the file can be run
--    in any order and the converter can load parents/children freely.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Admin panel users
CREATE TABLE `admins` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `firstname` varchar(191) NOT NULL,
    `lastname` varchar(191) NULL DEFAULT NULL,
    `image` text NULL DEFAULT NULL,
    `email` varchar(191) NOT NULL,
    `user_role` enum('admin','user','company') NOT NULL DEFAULT 'user',
    `password` varchar(191) NOT NULL COMMENT 'bcrypt hash, copied byte-for-byte',
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_by` bigint unsigned NULL DEFAULT NULL COMMENT 'old: added_by_id',
    `remember_token` varchar(100) NULL DEFAULT NULL,
    `company_id` bigint unsigned NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `admins_email_live_unique` (`email`, `live_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Admin panel users';

-- Companies; parent_id NULL = main company, else sub company
CREATE TABLE `companies` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `company_name` varchar(191) NOT NULL,
    `division` varchar(191) NULL DEFAULT NULL,
    `ph_num` varchar(50) NULL DEFAULT NULL,
    `parent_id` bigint unsigned NULL DEFAULT NULL,
    `status` tinyint(1) NOT NULL DEFAULT 1,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `is_placeholder` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'NEW: created by the data conversion for IDs referenced but missing',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    KEY `companies_name_index` (`company_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Companies; parent_id NULL = main company, else sub company';

-- Mobile app logins (employees and customers). Passwords/tokens copied byte-for-byte.
CREATE TABLE `users` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_name` varchar(191) NOT NULL,
    `password` varchar(191) NOT NULL COMMENT 'bcrypt hash, copied byte-for-byte',
    `user_role` enum('employee','customer') NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `device_token` varchar(225) NULL DEFAULT NULL,
    `api_token` varchar(225) NULL DEFAULT NULL COMMENT 'kept at the old size (VARCHAR 225): part of app authentication',
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `api_token` (`api_token`),
    UNIQUE KEY `users_user_name_live_unique` (`user_name`, `live_key`),
    KEY `users_role_active_index` (`user_role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mobile app logins (employees and customers). Passwords/tokens copied byte-for-byte.';

-- Delivery routes ("Rout" in the panel)
CREATE TABLE `regions` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `region_name` varchar(191) NOT NULL,
    `area_name` varchar(191) NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `regions_name_live_unique` (`region_name`, `live_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Delivery routes ("Rout" in the panel)';

-- Towns on a route (old: town)
CREATE TABLE `towns` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `region_id` bigint unsigned NOT NULL COMMENT 'old: rout_id',
    `town_name` varchar(191) NOT NULL COMMENT 'old: town',
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `towns_region_name_live_unique` (`region_id`, `town_name`, `live_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Towns on a route (old: town)';

-- Customers (pharmacies). Login lives in users (user_id).
CREATE TABLE `customers` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL COMMENT 'old: u_id',
    `customer_code` varchar(191) NOT NULL,
    `customer_name` varchar(191) NOT NULL,
    `address` varchar(191) NULL DEFAULT NULL,
    `contact_person` varchar(200) NULL DEFAULT NULL,
    `ph_num` varchar(50) NULL DEFAULT NULL,
    `region_id` bigint unsigned NOT NULL,
    `town_id` bigint unsigned NOT NULL,
    `username` varchar(50) NOT NULL COMMENT 'kept: returned by the mobile API (mirror of users.user_name)',
    `user_role` varchar(50) NOT NULL DEFAULT 'customer' COMMENT 'kept: returned by the mobile API',
    `license_no` varchar(225) NULL DEFAULT NULL,
    `license_exp` date NULL DEFAULT NULL,
    `value` varchar(191) NULL DEFAULT NULL,
    `is_active` tinyint NOT NULL DEFAULT 1 COMMENT 'kept: returned by the mobile API and shown in the panel; app LOGIN uses users.is_active',
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `customers_user_id_unique` (`user_id`),
    UNIQUE KEY `customers_code_live_unique` (`customer_code`, `live_key`),
    KEY `customers_region_id_index` (`region_id`),
    KEY `customers_town_id_index` (`town_id`),
    KEY `customers_name_index` (`customer_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Customers (pharmacies). Login lives in users (user_id).';

-- Order bookers (old: employee). Login lives in users (user_id).
CREATE TABLE `employees` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL COMMENT 'old: u_id',
    `emp_code` int NULL DEFAULT NULL,
    `employee_name` varchar(191) NOT NULL,
    `reminder` varchar(191) NULL DEFAULT NULL,
    `home_phone` varchar(191) NULL DEFAULT NULL,
    `imei` varchar(191) NOT NULL,
    `sim_number` varchar(191) NOT NULL,
    `category` varchar(191) NOT NULL,
    `username` varchar(191) NOT NULL COMMENT 'kept: returned by the mobile API',
    `password` varchar(191) NOT NULL COMMENT 'legacy double-base64 copy (feeds simple_password) — copied byte-for-byte',
    `shop_close_pattern` text NULL DEFAULT NULL,
    `no_order_pattern` text NULL DEFAULT NULL,
    `order_recieved_pattern` text NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `address` text NULL DEFAULT NULL,
    `user_role` varchar(50) NOT NULL DEFAULT 'employee' COMMENT 'kept: returned by the mobile API',
    `device_token` varchar(225) NOT NULL COMMENT 'kept: returned by the mobile API',
    `is_active` tinyint NOT NULL DEFAULT 1 COMMENT 'kept: returned by the mobile API',
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `employees_user_id_unique` (`user_id`),
    UNIQUE KEY `employees_emp_code_live_unique` (`emp_code`, `live_key`),
    KEY `employees_name_index` (`employee_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Order bookers (old: employee). Login lives in users (user_id).';

-- Groups of companies / customers
CREATE TABLE `groups` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `group_name` varchar(225) NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Groups of companies / customers';

-- Pivot groups <-> companies (old: companies_groups)
CREATE TABLE `company_group` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `group_id` bigint unsigned NOT NULL COMMENT 'old: groups_id',
    `company_id` bigint unsigned NOT NULL COMMENT 'old: companies_id',
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `company_group_unique` (`group_id`, `company_id`),
    KEY `company_group_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pivot groups <-> companies (old: companies_groups)';

-- Pivot groups <-> customers (old: customers_groups)
CREATE TABLE `customer_group` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `group_id` bigint unsigned NOT NULL COMMENT 'old: groups_id',
    `customer_id` bigint unsigned NOT NULL COMMENT 'old: customers_id',
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `customer_group_unique` (`group_id`, `customer_id`),
    KEY `customer_group_customer_id_index` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pivot groups <-> customers (old: customers_groups)';

-- Products. product_code is the business key used by stock and invoices.
CREATE TABLE `products` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `company_id` bigint unsigned NOT NULL,
    `sub_company_id` bigint unsigned NULL DEFAULT NULL,
    `product_code` varchar(20) NULL DEFAULT NULL,
    `product_name` varchar(225) NOT NULL,
    `packing` varchar(225) NULL DEFAULT NULL,
    `enlist_code` varchar(225) NULL DEFAULT NULL,
    `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
    `max_qty` decimal(10,2) NOT NULL DEFAULT 10.00,
    `retail_price` decimal(10,2) NOT NULL DEFAULT 0.00,
    `gst` decimal(12,2) NULL DEFAULT 0.00,
    `gst_amt` decimal(12,2) NULL DEFAULT 0.00,
    `image` text NULL DEFAULT NULL,
    `bonus` text NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `is_bonus` tinyint(1) NOT NULL DEFAULT 0,
    `status` tinyint(1) NOT NULL DEFAULT 1,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `products_code_live_unique` (`product_code`, `live_key`),
    KEY `products_company_status_index` (`company_id`, `status`),
    KEY `products_sub_company_status_index` (`sub_company_id`, `status`),
    KEY `products_name_index` (`product_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Products. product_code is the business key used by stock and invoices.';

-- Stock batches imported from CSV
CREATE TABLE `stocks` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `product_code` varchar(255) NULL DEFAULT NULL COMMENT 'old: product_id — it always held the product CODE',
    `product_title` varchar(255) NOT NULL,
    `batch_no` varchar(255) NOT NULL,
    `expiry_date` date NOT NULL,
    `qty` double NOT NULL,
    `rate` double NOT NULL,
    `product_id` bigint unsigned NULL COMMENT 'NEW: resolved from product_code',
    PRIMARY KEY (`id`),
    KEY `stocks_code_batch_index` (`product_code`(50), `batch_no`(50)),
    KEY `stocks_product_id_index` (`product_id`),
    KEY `stocks_expiry_index` (`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stock batches imported from CSV';

-- Bonus list PDFs (old table had no primary key)
CREATE TABLE `bonus_pdfs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `file_name` varchar(190) NOT NULL,
    `file_path` text NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bonus list PDFs (old table had no primary key)';

-- Monthly task of an employee
CREATE TABLE `tasks` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `employee_id` bigint unsigned NOT NULL,
    `period` date NOT NULL COMMENT 'old: month ''m-Y'' + month_name ''F Y'' — API values are derived',
    `group_id` bigint unsigned NULL DEFAULT NULL COMMENT 'old: groups_id; 0 -> NULL, API still returns "0"',
    `target` double NULL DEFAULT NULL,
    `achieve_target` double NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `tasks_employee_period_live_unique` (`employee_id`, `period`, `live_key`),
    KEY `tasks_period_index` (`period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Monthly task of an employee';

-- Pivot tasks <-> routes (old: regions_tasks)
CREATE TABLE `region_task` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `region_id` bigint unsigned NOT NULL COMMENT 'old: regions_id',
    `task_id` bigint unsigned NOT NULL COMMENT 'old: tasks_id',
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `region_task_unique` (`task_id`, `region_id`),
    KEY `region_task_region_id_index` (`region_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pivot tasks <-> routes (old: regions_tasks)';

-- Per-company target inside a monthly task (old: company_task)
-- month dropped: always equal to the parent task month; the adapter returns it.
CREATE TABLE `task_targets` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `task_id` bigint unsigned NOT NULL,
    `company_id` bigint unsigned NOT NULL,
    `target_amt` double NOT NULL,
    `achieve_target` double NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `live_key` tinyint GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) STORED COMMENT 'NEW: 1 for live rows, NULL for soft-deleted (unique-among-live helper)',
    PRIMARY KEY (`id`),
    KEY `task_targets_task_company_index` (`task_id`, `company_id`),
    KEY `task_targets_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Per-company target inside a monthly task (old: company_task)';

-- Reusable task templates (old: task_workflow)
CREATE TABLE `task_workflows` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `employee_id` bigint unsigned NOT NULL,
    `period` date NOT NULL COMMENT 'old: month',
    `group_id` bigint unsigned NULL DEFAULT NULL COMMENT 'old: groups_id',
    `target` double NULL DEFAULT NULL,
    `achieve_target` double NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    KEY `task_workflows_employee_id_index` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reusable task templates (old: task_workflow)';

-- Pivot task workflows <-> routes (old: regions_task_workflow)
CREATE TABLE `region_task_workflow` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `task_workflow_id` bigint unsigned NOT NULL,
    `region_id` bigint unsigned NOT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `region_task_workflow_unique` (`task_workflow_id`, `region_id`),
    KEY `region_task_workflow_region_id_index` (`region_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pivot task workflows <-> routes (old: regions_task_workflow)';

-- Per-company target inside a task workflow template (old: company_task_workflow)
CREATE TABLE `task_workflow_targets` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `task_workflow_id` bigint unsigned NOT NULL,
    `company_id` bigint unsigned NOT NULL,
    `target_amt` double NOT NULL,
    `achieve_target` double NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `task_workflow_targets_workflow_index` (`task_workflow_id`),
    KEY `task_workflow_targets_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Per-company target inside a task workflow template (old: company_task_workflow)';

-- Monthly target per employee (old: employee_target)
CREATE TABLE `employee_targets` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `employee_id` bigint unsigned NOT NULL COMMENT 'old: user_id (it held employee.id)',
    `period` date NOT NULL COMMENT 'old: month ''m-Y'' (+ month_name) — first day of the month',
    `target` double NOT NULL,
    `achieve_target` double NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `employee_targets_employee_period_index` (`employee_id`, `period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Monthly target per employee (old: employee_target)';

-- Sales orders booked from the mobile app
CREATE TABLE `orders` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` bigint unsigned NOT NULL,
    `employee_id` bigint unsigned NULL DEFAULT NULL COMMENT 'NULL = customer self-order (old value 0; API still returns "0")',
    `order_date` date NULL DEFAULT NULL,
    `delivery_date` date NULL DEFAULT NULL,
    `total_amount` decimal(12,2) NULL DEFAULT 0.00,
    `visit_status` enum('booked','close','noOrder') NOT NULL COMMENT 'old: status (shop visit outcome) — API key stays "status"',
    `lat` varchar(30) NOT NULL,
    `lng` varchar(30) NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `order_status` enum('booked','processed','completed','cancel') NOT NULL,
    `order_by` enum('customer','employee') NOT NULL DEFAULT 'employee',
    `order_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `orders_customer_status_index` (`customer_id`, `order_status`),
    KEY `orders_employee_date_index` (`employee_id`, `order_date`),
    KEY `orders_status_date_index` (`order_status`, `order_date`),
    KEY `orders_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sales orders booked from the mobile app';

-- Order lines (old: order_details)
CREATE TABLE `order_items` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id` bigint unsigned NOT NULL,
    `product_id` bigint unsigned NOT NULL COMMENT 'old: item_id',
    `item_price` decimal(12,2) NOT NULL,
    `qty` bigint NOT NULL,
    `subtotal` decimal(12,2) NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `batch_code` varchar(191) NULL DEFAULT NULL,
    `expiry_date` date NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `order_items_order_id_index` (`order_id`),
    KEY `order_items_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Order lines (old: order_details)';

-- Expiry returns (old: order_return)
CREATE TABLE `order_returns` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `customer_id` bigint unsigned NOT NULL,
    `total_amount` decimal(12,2) NULL DEFAULT 0.00,
    `status` enum('pending','approved','cancel','lifted','rejected','vendor_claim') NOT NULL DEFAULT 'pending',
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `approval_date` date NULL DEFAULT NULL,
    `lifted_by` bigint unsigned NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `order_returns_customer_status_index` (`customer_id`, `status`),
    KEY `order_returns_status_created_index` (`status`, `created_at`),
    KEY `order_returns_lifted_by_index` (`lifted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Expiry returns (old: order_return)';

-- Expiry return lines (old: order_return_details)
CREATE TABLE `order_return_items` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_return_id` bigint unsigned NOT NULL COMMENT 'old: order_id',
    `product_id` bigint unsigned NOT NULL COMMENT 'old: item_id',
    `item_price` decimal(12,2) NOT NULL,
    `qty` bigint NOT NULL,
    `subtotal` decimal(12,2) NOT NULL,
    `status` enum('pending','approved','rejected','lifted','vendor_claim') NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `batch_code` varchar(191) NULL DEFAULT NULL,
    `expiry_date` date NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `order_return_items_return_id_index` (`order_return_id`),
    KEY `order_return_items_claim_index` (`product_id`, `batch_code`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Expiry return lines (old: order_return_details)';

-- Claims sent to companies (old: vendor_claim_orders)
CREATE TABLE `vendor_claims` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `company_id` bigint unsigned NOT NULL,
    `total_amount` decimal(12,2) NULL DEFAULT 0.00,
    `status` enum('vendor_claim') NOT NULL DEFAULT 'vendor_claim',
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    KEY `vendor_claims_company_created_index` (`company_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Claims sent to companies (old: vendor_claim_orders)';

-- Claim lines (old: vendor_claim_order_details)
CREATE TABLE `vendor_claim_items` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `vendor_claim_id` bigint unsigned NOT NULL COMMENT 'old: vendor_claim_order_id',
    `product_id` bigint unsigned NOT NULL COMMENT 'old: item_id',
    `item_price` decimal(12,2) NOT NULL,
    `qty` bigint NOT NULL,
    `subtotal` decimal(12,2) NOT NULL,
    `status` enum('vendor_claim') NOT NULL DEFAULT 'vendor_claim',
    `batch_code` varchar(191) NOT NULL,
    `expiry_date` date NOT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `vendor_claim_items_claim_id_index` (`vendor_claim_id`),
    KEY `vendor_claim_items_product_id_index` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Claim lines (old: vendor_claim_order_details)';

-- Invoices imported from the distribution software TXT files
CREATE TABLE `booked_orders` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `invoice_number` varchar(191) NOT NULL,
    `customer_code` varchar(191) NOT NULL,
    `employee_code` int NOT NULL COMMENT 'old: employee_id — it always held employees.emp_code',
    `total_amount` decimal(14,4) NOT NULL,
    `status` enum('S','R','') NOT NULL,
    `order_process_date` date NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `customer_id` bigint unsigned NULL COMMENT 'NEW: resolved from customer_code',
    `employee_id` bigint unsigned NULL COMMENT 'NEW: resolved from employee_code (= employees.emp_code)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `invoice_number` (`invoice_number`),
    KEY `booked_orders_employee_code_index` (`employee_code`, `order_process_date`),
    KEY `booked_orders_customer_code_index` (`customer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Invoices imported from the distribution software TXT files';

-- Invoice lines (old: booked_order_details)
CREATE TABLE `booked_order_items` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `invoice_number` varchar(100) NULL DEFAULT NULL,
    `product_code` varchar(100) NULL DEFAULT NULL,
    `rate` decimal(14,4) NULL DEFAULT NULL,
    `qty` decimal(14,4) NULL DEFAULT NULL,
    `bonus` decimal(14,2) NULL DEFAULT NULL,
    `subtotal` decimal(14,4) NULL DEFAULT NULL,
    `batch_code` varchar(191) NULL DEFAULT NULL,
    `expiry_date` date NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `booked_order_id` bigint unsigned NULL COMMENT 'NEW: resolved from invoice_number',
    `product_id` bigint unsigned NULL COMMENT 'NEW: resolved from product_code',
    PRIMARY KEY (`id`),
    KEY `invoice_number` (`invoice_number`),
    KEY `booked_order_items_code_batch_index` (`product_code`, `batch_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Invoice lines (old: booked_order_details)';

-- TXT files already imported (old: booked_order_table_logs)
CREATE TABLE `booked_order_imports` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `file_name` varchar(191) NOT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `booked_order_imports_file_name_index` (`file_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='TXT files already imported (old: booked_order_table_logs)';

-- Announcements shown in the app; bullets are in policy_items
CREATE TABLE `policies` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    `active_key` tinyint GENERATED ALWAYS AS (IF(`is_active` = 1, 1, NULL)) STORED COMMENT 'NEW: at most one active policy',
    `created_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    `updated_by` bigint unsigned NULL COMMENT 'NEW: admins.id',
    PRIMARY KEY (`id`),
    UNIQUE KEY `policies_single_active_unique` (`active_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Announcements shown in the app; bullets are in policy_items';

-- Minimum mobile app version (old: android_versions)
CREATE TABLE `app_versions` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `android_version` decimal(10,2) NOT NULL,
    `ios_version` decimal(10,2) NULL DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Minimum mobile app version (old: android_versions)';

-- Mobile API request log (old: api_log). No FK on purpose.
CREATE TABLE `api_logs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NULL DEFAULT NULL,
    `url` varchar(225) NULL DEFAULT NULL,
    `device_info` longtext NULL DEFAULT NULL,
    `endpoint` varchar(225) NULL DEFAULT NULL COMMENT 'old: method',
    `response` longtext NULL DEFAULT NULL COMMENT 'old: responce',
    `ip` varchar(225) NULL DEFAULT NULL,
    `request_data` longtext NULL DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `api_logs_created_at_index` (`created_at`),
    KEY `api_logs_user_created_index` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mobile API request log (old: api_log). No FK on purpose.';

-- Site names (kept)
CREATE TABLE `sites` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `site_name` varchar(100) NOT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Site names (kept)';

-- Unused legacy table (kept, see audit)
CREATE TABLE `locations` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `location_name` varchar(191) NOT NULL,
    `site` varchar(191) NULL DEFAULT NULL,
    `deleted_at` datetime NULL DEFAULT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    `updated_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Unused legacy table (kept, see audit)';

-- Laravel password reset tokens for admins
CREATE TABLE `password_resets` (
    `email` varchar(191) NOT NULL,
    `token` varchar(191) NOT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Laravel password reset tokens for admins';

-- Laravel framework table
CREATE TABLE `migrations` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `migration` varchar(191) NOT NULL,
    `batch` int NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Laravel framework table';

-- Laravel framework table (queue is sync; kept)
CREATE TABLE `failed_jobs` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `connection` text NOT NULL,
    `queue` text NOT NULL,
    `payload` longtext NOT NULL,
    `exception` longtext NOT NULL,
    `failed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `uuid` varchar(191) NULL DEFAULT NULL COMMENT 'NEW: required by Laravel 13 failed-job provider',
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Laravel framework table (queue is sync; kept)';

-- NEW: lookup of every right the panel checks with CommonHelpers::rights('<key>')
CREATE TABLE `permissions` (
    `id` smallint unsigned NOT NULL AUTO_INCREMENT,
    `key` varchar(64) NOT NULL COMMENT 'exact legacy key, e.g. routs_view',
    `module` varchar(32) NOT NULL,
    `action` enum('view','add','edit','delete','update') NOT NULL,
    `label` varchar(100) NOT NULL,
    `sort_order` smallint unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `permissions_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NEW: replaces the JSON column admins.rights (one row per granted right)
CREATE TABLE `admin_permissions` (
    `admin_id` bigint unsigned NOT NULL,
    `permission_id` smallint unsigned NOT NULL,
    `created_at` datetime NULL DEFAULT NULL,
    PRIMARY KEY (`admin_id`, `permission_id`),
    KEY `admin_permissions_permission_id_index` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NEW: replaces the JSON array policies.policies (one row per bullet, in order)
CREATE TABLE `policy_items` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `policy_id` bigint unsigned NOT NULL,
    `position` smallint unsigned NOT NULL,
    `body` text NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `policy_items_position_unique` (`policy_id`, `position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NEW: rows that cannot satisfy a foreign key are archived verbatim (nothing is lost)
CREATE TABLE `legacy_archived_rows` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `source_table` varchar(64) NOT NULL,
    `source_id` bigint unsigned NULL DEFAULT NULL,
    `reason` varchar(255) NOT NULL,
    `payload` json NOT NULL COMMENT 'the original row, column => value',
    `archived_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `legacy_archived_rows_source_index` (`source_table`, `source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Foreign keys
-- -----------------------------------------------------------------------------
ALTER TABLE `admins` ADD CONSTRAINT `admins_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `admins` ADD CONSTRAINT `admins_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `companies` ADD CONSTRAINT `companies_parent_id_fk` FOREIGN KEY (`parent_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `companies` ADD CONSTRAINT `companies_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `companies` ADD CONSTRAINT `companies_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `regions` ADD CONSTRAINT `regions_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `regions` ADD CONSTRAINT `regions_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `towns` ADD CONSTRAINT `towns_region_id_fk` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `towns` ADD CONSTRAINT `towns_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `towns` ADD CONSTRAINT `towns_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_region_id_fk` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_town_id_fk` FOREIGN KEY (`town_id`) REFERENCES `towns` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `employees` ADD CONSTRAINT `employees_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `employees` ADD CONSTRAINT `employees_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `employees` ADD CONSTRAINT `employees_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `groups` ADD CONSTRAINT `groups_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `groups` ADD CONSTRAINT `groups_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `company_group` ADD CONSTRAINT `company_group_group_id_fk` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `company_group` ADD CONSTRAINT `company_group_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `customer_group` ADD CONSTRAINT `customer_group_group_id_fk` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `customer_group` ADD CONSTRAINT `customer_group_customer_id_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_sub_company_id_fk` FOREIGN KEY (`sub_company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `stocks` ADD CONSTRAINT `stocks_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `tasks` ADD CONSTRAINT `tasks_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `tasks` ADD CONSTRAINT `tasks_group_id_fk` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `tasks` ADD CONSTRAINT `tasks_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `tasks` ADD CONSTRAINT `tasks_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `region_task` ADD CONSTRAINT `region_task_region_id_fk` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `region_task` ADD CONSTRAINT `region_task_task_id_fk` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `task_targets` ADD CONSTRAINT `task_targets_task_id_fk` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `task_targets` ADD CONSTRAINT `task_targets_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `task_workflows` ADD CONSTRAINT `task_workflows_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `task_workflows` ADD CONSTRAINT `task_workflows_group_id_fk` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `task_workflows` ADD CONSTRAINT `task_workflows_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `task_workflows` ADD CONSTRAINT `task_workflows_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `region_task_workflow` ADD CONSTRAINT `region_task_workflow_region_id_fk` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `region_task_workflow` ADD CONSTRAINT `region_task_workflow_task_workflow_id_fk` FOREIGN KEY (`task_workflow_id`) REFERENCES `task_workflows` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `task_workflow_targets` ADD CONSTRAINT `task_workflow_targets_task_workflow_id_fk` FOREIGN KEY (`task_workflow_id`) REFERENCES `task_workflows` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `task_workflow_targets` ADD CONSTRAINT `task_workflow_targets_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `employee_targets` ADD CONSTRAINT `employee_targets_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `orders` ADD CONSTRAINT `orders_customer_id_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `orders` ADD CONSTRAINT `orders_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_order_id_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `order_returns` ADD CONSTRAINT `order_returns_customer_id_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `order_returns` ADD CONSTRAINT `order_returns_lifted_by_fk` FOREIGN KEY (`lifted_by`) REFERENCES `employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `order_return_items` ADD CONSTRAINT `order_return_items_order_return_id_fk` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `order_return_items` ADD CONSTRAINT `order_return_items_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `vendor_claims` ADD CONSTRAINT `vendor_claims_company_id_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `vendor_claims` ADD CONSTRAINT `vendor_claims_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `vendor_claim_items` ADD CONSTRAINT `vendor_claim_items_vendor_claim_id_fk` FOREIGN KEY (`vendor_claim_id`) REFERENCES `vendor_claims` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `vendor_claim_items` ADD CONSTRAINT `vendor_claim_items_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `booked_orders` ADD CONSTRAINT `booked_orders_customer_id_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `booked_orders` ADD CONSTRAINT `booked_orders_employee_id_fk` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `booked_order_items` ADD CONSTRAINT `booked_order_items_booked_order_id_fk` FOREIGN KEY (`booked_order_id`) REFERENCES `booked_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `booked_order_items` ADD CONSTRAINT `booked_order_items_product_id_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `policies` ADD CONSTRAINT `policies_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `policies` ADD CONSTRAINT `policies_updated_by_fk` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `admin_permissions` ADD CONSTRAINT `admin_permissions_admin_id_fk` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `admin_permissions` ADD CONSTRAINT `admin_permissions_permission_id_fk` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `policy_items` ADD CONSTRAINT `policy_items_policy_id_fk` FOREIGN KEY (`policy_id`) REFERENCES `policies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed: lookup tables
INSERT INTO `permissions` (`key`, `module`, `action`, `label`, `sort_order`) VALUES
('routs_view','routs','view','View routes',10),('routs_add','routs','add','Add routes',11),('routs_edit','routs','edit','Edit routes',12),('routs_delete','routs','delete','Delete routes',13),
('town_view','town','view','View towns',20),('town_add','town','add','Add towns',21),('town_edit','town','edit','Edit towns',22),('town_delete','town','delete','Delete towns',23),
('company_view','company','view','View companies',30),('company_add','company','add','Add companies',31),('company_edit','company','edit','Edit companies',32),('company_delete','company','delete','Delete companies',33),
('customer_view','customer','view','View customers',40),('customer_add','customer','add','Add customers',41),('customer_edit','customer','edit','Edit customers',42),
('product_view','product','view','View products',50),('product_add','product','add','Add products',51),('product_edit','product','edit','Edit products',52),('product_delete','product','delete','Delete products',53),
('group_view','group','view','View groups',60),('group_add','group','add','Add groups',61),('group_edit','group','edit','Edit groups',62),('group_delete','group','delete','Delete groups',63),
('employees_view','employees','view','View employees',70),('employees_add','employees','add','Add employees',71),('employees_edit','employees','edit','Edit employees',72),('employees_delete','employees','delete','Delete employees',73),
('task_view','task','view','View tasks',80),('task_add','task','add','Add tasks',81),('task_edit','task','edit','Edit tasks',82),('task_delete','task','delete','Delete tasks',83),
('orders_view','orders','view','View orders',90),('orders_update','orders','update','Update orders',91),
('orders_return_view','orders_return','view','View expiry returns',100),('orders_return_update','orders_return','update','Update expiry returns',101);

-- =============================================================================
-- Scale notes
--  * api_logs is append-only (~40 rows/day): archive or partition by month
--    (created_at) once it passes a few million rows.
--  * orders / order_items / booked_order_items: indexed by (status, date) and
--    id -> keyset pagination friendly; archive closed years if > ~10M rows.
-- =============================================================================
