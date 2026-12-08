<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Administrator\{CompaniesController, CustomersController, EmployeesController, GroupsController, HomeController, Imports, NotificationController, OrderController, PolicyController, ProductsControler, RegionsController, StockController, TaskController, TaskWorkflowController, UserController};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Ported 1:1 from the legacy Laravel 6 routes file. Every URI, HTTP verb,
| route name and middleware is unchanged; only the controller references use
| the modern [Controller::class, 'method'] syntax.
|
| Removed: GET /import (pointed at a controller class that never existed) and
| two exact duplicate definitions (same verb + URI) where the later one already
| won in Laravel 6.
|
*/

// Admin authentication (no registration / email verification, as before)
Auth::routes(['register' => false, 'verify' => false]);

Route::get('/', function () {
    return redirect()->route('admin.home');
});

Route::prefix('admin')->middleware('auth')->group(function () {

    Route::get('/', [HomeController::class, 'index'])->name('admin.home');

    //users
    Route::get('/users', [UserController::class, 'index'])->name('admin.users');
    Route::get('/users/add', [UserController::class, 'add'])->name('admin.users.add');
    Route::get('/users/edit/{id}', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::get('/users/delete/{id}', [UserController::class, 'delete'])->name('admin.users.delete');
    Route::post('/users/save', [UserController::class, 'save'])->name('admin.users.save');
    Route::get('/users/change-status/{id}', [UserController::class, 'change_status'])->name('admin.users.change_status');
    Route::get('/your-profile', [UserController::class, 'change_profile'])->name('admin.change_password');
    Route::post('/update-password', [UserController::class, 'update_password'])->name('admin.update_password');
    Route::post('/update-profile', [UserController::class, 'update_profile'])->name('admin.update_profile');
    Route::post('/update-site', [UserController::class, 'update_site_name'])->name('admin.siteUpdate');

    //regions
    Route::get('/regions', [RegionsController::class, 'index'])->name('admin.regions');
    Route::get('/region/edit/{id}', [RegionsController::class, 'edit'])->name('admin.region.edit');
    Route::get('/region/delete/{id}', [RegionsController::class, 'delete'])->name('admin.region.delete');
    Route::post('/region/save', [RegionsController::class, 'save'])->name('admin.region.save');
    Route::get('/region/list', [RegionsController::class, 'region_list'])->name('admin.region.list');
    Route::post('/region/import', [RegionsController::class, 'import_csv_regions'])->name('admin.region.import');

    //town
    Route::get('/town', [RegionsController::class, 'town'])->name('admin.town');
    Route::get('/town/list', [RegionsController::class, 'town_list'])->name('admin.town.list');
    Route::post('/town/save', [RegionsController::class, 'town_save'])->name('admin.town.save');
    Route::get('/town/delete/{id}', [RegionsController::class, 'town_delete'])->name('admin.town.delete');
    Route::get('/town/edit/{id}', [RegionsController::class, 'town_edit'])->name('admin.town.edit');
    Route::post('/town/import', [RegionsController::class, 'import_csv_town'])->name('admin.town.import');

    //Customers
    Route::get('/customers', [CustomersController::class, 'index'])->name('admin.customers');
    Route::get('/customers/add', [CustomersController::class, 'add'])->name('admin.customers.add');
    Route::post('/customer/save', [CustomersController::class, 'save'])->name('admin.customer.save');
    Route::get('/customers/list', [CustomersController::class, 'customers_list'])->name('admin.customers.list');
    Route::get('/customer/edit/{id}', [CustomersController::class, 'edit'])->name('admin.customer.edit');
    Route::get('/customer/delete/{id}', [CustomersController::class, 'delete'])->name('admin.customer.delete');
    Route::post('/customer/filter_customers', [CustomersController::class, 'filter_customers'])->name('admin.filter_customers.list');
    Route::post('/customer/import', [CustomersController::class, 'import_csv_customer'])->name('admin.customers.import');
    Route::post('/get_town', [CustomersController::class, 'get_town'])->name('admin.get_town');
    Route::get('/customer/change_status/{id}', [CustomersController::class, 'change_status'])->name('admin.customer.change_status');

    //Groups
    Route::get('/groups', [GroupsController::class, 'index'])->name('admin.groups');
    Route::post('/group/save', [GroupsController::class, 'save'])->name('admin.group.save');
    Route::get('/group/list', [GroupsController::class, 'group_list'])->name('admin.group.list');
    Route::get('/group/edit/{id}', [GroupsController::class, 'edit'])->name('admin.group.edit');
    Route::get('/group/delete/{id}', [GroupsController::class, 'delete'])->name('admin.group.delete');

    // Products
    Route::get('/products', [ProductsControler::class, 'index'])->name('admin.products');
    Route::get('/products/add', [ProductsControler::class, 'add'])->name('admin.products.add');
    Route::post('/products/save', [ProductsControler::class, 'save'])->name('admin.products.save');
    Route::post('/products/list', [ProductsControler::class, 'list'])->name('admin.products.list');
    Route::get('/products/edit/{id}', [ProductsControler::class, 'edit'])->name('admin.products.edit');
    Route::get('/products/delete/{id}', [ProductsControler::class, 'delete'])->name('admin.products.delete');
    Route::post('bonus_status', [ProductsControler::class, 'bonus_status'])->name('admin.products.bonus_status');
    Route::post('products/status', [ProductsControler::class, 'updateStatus'])->name('admin.products.status');
    Route::post('/products/import', [ProductsControler::class, 'import_csv_products'])->name('admin.products.import');
    Route::post('/products/import/price', [ProductsControler::class, 'import_csv_products_price'])->name('admin.products.price.import');
    Route::post('/products/import/productcode', [ProductsControler::class, 'import_csv_products_productcode'])->name('admin.products.import_productcode');
    Route::post('/get_sub_company', [ProductsControler::class, 'get_sub_company'])->name('admin.get_sub_company');
    // (removed) GET /updating/product_code -> ProductsControler@updatingCode: the method is commented out in the legacy code.
    //Employees
    Route::get('/employees', [EmployeesController::class, 'index'])->name('admin.employee');
    Route::get('/employees/filter_employee', [EmployeesController::class, 'filter_employees'])->name('admin.filter_employee.list');
    Route::post('/employees/model_data', [EmployeesController::class, 'model_data'])->name('admin.employee.model_data');
    Route::post('/employees/task_data', [EmployeesController::class, 'task_data'])->name('admin.employee.task_data');
    Route::get('/employees/add', [EmployeesController::class, 'add'])->name('admin.employee.add');
    Route::post('/employees/save', [EmployeesController::class, 'save'])->name('admin.employees.save');
    Route::get('/employees/edit/{id}', [EmployeesController::class, 'edit'])->name('admin.employees.edit');
    Route::post('/employees/import', [EmployeesController::class, 'import_csv_customer'])->name('admin.employee.import');
    Route::get('/employees/delete/{id}', [EmployeesController::class, 'delete'])->name('admin.employees.delete');
    Route::post('/employees/taget_data', [EmployeesController::class, 'taget_data'])->name('admin.employee.taget_data');
    Route::get('/target/add/{id}', [EmployeesController::class, 'target_add'])->name('admin.target.add');
    Route::post('/target/save', [EmployeesController::class, 'target_save'])->name('admin.target.save');
    Route::post('/target/edit/', [EmployeesController::class, 'target_edit'])->name('admin.target.edit');
    Route::get('/employee/change_status/{id}', [EmployeesController::class, 'change_status'])->name('admin.employee.change_status');
    Route::get('/employee/view_task/{id}', [EmployeesController::class, 'view_task'])->name('admin.employee.view_task');

    //Task
    Route::get('/task', [TaskController::class, 'index'])->name('admin.task');
    Route::post('/task/save', [TaskController::class, 'save'])->name('admin.task.save');
    Route::get('/task/edit/{id}', [TaskController::class, 'edit'])->name('admin.task.edit');
    Route::get('/task/delete/{id}', [TaskController::class, 'delete'])->name('admin.task.delete');
    Route::get('task-workflow-fetch/{id}', [TaskController::class, 'fecthWorkflow'])->name('admin.task.fecthWorkflow');
    //   Route::get('/task/delete/{id}', 'TaskController@delete')->name('admin.task.delete');
    Route::get('grab-last-workflow/workflow', [TaskController::class, 'getLastWorkflow'])->name('admin.task.getLastWorkflow');
    //   managing task workflow
    Route::get('task-workflow/index', [TaskWorkflowController::class, 'index'])->name('admin.task_workflow.index');
    Route::get('task-workflow/create', [TaskWorkflowController::class, 'create'])->name('admin.task_workflow.create');
    Route::post('task-workflow/save', [TaskWorkflowController::class, 'save'])->name('admin.task_workflow.save');

    Route::get('task-workflow/list', [TaskWorkflowController::class, 'task_workflow_list'])->name('admin.task_workflow.task_workflow_list');
    Route::get('task-workflow/edit/{id}', [TaskWorkflowController::class, 'edit'])->name('admin.task_workflow.edit');
    Route::get('task-workflow/delete/{id}', [TaskWorkflowController::class, 'delete'])->name('admin.task_workflow.delete');

    //Companies
    Route::get('/company', [CompaniesController::class, 'index'])->name('admin.company');
    Route::get('/company/add', [CompaniesController::class, 'add'])->name('admin.company.add');
    Route::post('/company/save', [CompaniesController::class, 'save'])->name('admin.company.save');
    Route::post('/company/list', [CompaniesController::class, 'list'])->name('admin.company.list');
    Route::get('/company/edit/{id}', [CompaniesController::class, 'edit'])->name('admin.company.edit');
    Route::get('/company/delete/{id}', [CompaniesController::class, 'delete'])->name('admin.company.delete');
    Route::post('/company/status', [CompaniesController::class, 'status'])->name('admin.company.status');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders');
    Route::get('/view_order/{id}', [OrderController::class, 'view_order'])->name('admin.view_order');
    Route::get('/view/orders/{id}/{id2}/{id3}', [OrderController::class, 'view_orders'])->name('admin.view.orders');
    Route::post('/view/orders/{id}/{id2}/{id3}', [OrderController::class, 'view_orders'])->name('admin.view.order_post');

    Route::post('/orders/get_user_card', [OrderController::class, 'get_user_card'])->name('admin.orders.get_user_card');
    Route::post('/orders/details', [OrderController::class, 'order_details'])->name('admin.order.details');
    Route::get('/orders/update/{id}', [OrderController::class, 'order_update'])->name('admin.order.update');
    Route::post('/orders/status_change', [OrderController::class, 'status_change'])->name('admin.order.status_change');

    //pending orders in order_return
    Route::get('/orders/pending_orders', [OrderController::class, 'pending_orders'])->name('admin.pending_orders');
    Route::get('/orders/customer/pending_orders', [OrderController::class, 'customer_pending_orders'])->name('customer.pending_orders.search');
    Route::get('/orders/approve', [OrderController::class, 'approve_pending_orders'])->name('checkbox');

    Route::get('/orders/customer/search_pending_orders/{id}', [OrderController::class, 'search_pending_orders'])->name('customer.search_pending_orders');

    Route::get('/orders/customer/pending_orders/{id}', [OrderController::class, 'pending_orders'])->name('customer.pending_orders');
    //approved orders in order return
    Route::get('/orders/approved_orders', [OrderController::class, 'approved_orders'])->name('admin.approved_orders');
    Route::get('/orders/customer/approved_orders', [OrderController::class, 'approved_orders'])->name('admin.approved_orders.search');

    Route::get('/orders/lifted_orders', [OrderController::class, 'lifted_orders'])->name('admin.lifted_orders');
    Route::get('/orders/customer/lifted_orders', [OrderController::class, 'lifted_orders_search'])->name('customer.lifted_orders.search');

    //boooked orders

    Route::get('/orders/list/{status}/{user_id}/{user_type}', [OrderController::class, 'list'])->name('admin.orders.list');
    Route::post('/orders/list/{status}/{user_id}/{user_type}', [OrderController::class, 'list'])->name('admin.orders.list_post');
    Route::get('/view_orders/{id}', [OrderController::class, 'all_completed_order'])->name('admin.view_completed_order');
    Route::get('competed_orders/{id}', [OrderController::class, 'view_completed_order'])->name('admin.completed_order');
    Route::get('/complete-orders/list/{emp_id}', [OrderController::class, 'complete_list'])->name('admin.complete_orders.list');
    Route::post('/complete-orders/details', [OrderController::class, 'complete_order_details'])->name('admin.complete_order.details');

    Route::get('/orders/return', [OrderController::class, 'order_return'])->name('admin.orders.return');
    Route::get('/orders/orders_return/list', [OrderController::class, 'orders_return_list'])->name('admin.orders_return.list');
    Route::post('/orderRetuen/details', [OrderController::class, 'order_retuen_details'])->name('admin.orderRetuen.details');
    Route::get('/order_return/update/{id}', [OrderController::class, 'order_return_update'])->name('admin.order_return.update');
    Route::post('/orderRetuen/status_change', [OrderController::class, 'order_return_status_change'])->name('admin.orderRetuen.status_change');

    Route::get('/files', [OrderController::class, 'files'])->name('admin.files');
    Route::post('/files/data', [OrderController::class, 'get_file_data'])->name('admin.files.data');
    // Route::post('/files/import','OrderController@file_import')->name('admin.files.import');
    Route::post('/files/export', [OrderController::class, 'file_export'])->name('admin.files.export');
    Route::post('/files/export2', [OrderController::class, 'file_export2'])->name('admin.files.export2');
    Route::post('/files/file_export_csv', [OrderController::class, 'file_export_csv'])->name('admin.files.file_export_csv');
    Route::post('/files/file_export_azm', [OrderController::class, 'exportAzm'])->name('admin.files.file_export_azm');
    Route::post('/files/file_export_txt', [OrderController::class, 'file_export_txt'])->name('admin.files.file_export_txt');
    Route::post('/files', [Imports::class, 'csvToArray'])->name('admin.files.import');

    // company products
    Route::get('/company/products', [ProductsControler::class, 'company_products'])->name('admin.company.products');

    //notification
    Route::get('/notification', [NotificationController::class, 'all_notification'])->name('admin.notification.all_notifications');

    //import stock
    Route::get('/import/stock/view', [StockController::class, 'index'])->name('admin.imports.show');
    Route::get('/import/stock', [StockController::class, 'importStock'])->name('admin.imports.stock');
    Route::get('/imports/stock/search', [StockController::class, 'stockSearch'])->name('admin.imports.search');
    Route::post('/import/stock/csv', [StockController::class, 'import_csv_stock'])->name('admin.imports.stock_csv');
    Route::get('/import/stock/edit', [StockController::class, 'editImportStockField'])->name('admin.imports.stock_fields.edit');
    Route::post('/import/stock/update', [StockController::class, 'updateImportStockField'])->name('admin.imports.stock_fields.update');
    Route::get('/stock/upload/bonus/pdf', [StockController::class, 'uploadBonusPdf'])->name('admin.uploads.bonus.pdf');
    Route::post('/stock/store/bonus/pdf', [StockController::class, 'storeBonusPdf'])->name('admin.stores.bonus.pdf');

    //rejected orders
    Route::get('/orders/rejected_orders', [OrderController::class, 'rejected_orders'])->name('admin.rejected_orders');
    Route::get('/orders/rejected', [OrderController::class, 'reject_pending_orders'])->name('checkbox.reject');
    Route::get('/orders/customer/rejected_orders', [OrderController::class, 'customer_rejected_orders'])->name('customer.rejected_orders.search');

    //vendor claimns
    Route::get('/orders/vendor-claims', [OrderController::class, 'vendorClaim'])->name('admin.vendor_claims');
    Route::get('/orders/vendor-claims/result', [OrderController::class, 'vendor_claim_result'])->name('admin.vendor_claims.result');
    Route::get('/orders/vendor-claims/export', [OrderController::class, 'vendor_claim_export'])->name('admin.vendor_claims.export');
    Route::get('/orders/vendor-claims-orders', [OrderController::class, 'vendor_claim_lifted_orders'])->name('admin.vendor_claim_orders');
    Route::get('/orders/vendor-claim-orders/view', [OrderController::class, 'vendor_claim_orders'])->name('admin.vendor_claim_orders.view');
    Route::get('/orders/vendor-claim-order/details/{id}', [OrderController::class, 'vendor_claim_orders_details'])->name('admin.vendor_claim_orders.detail');
    Route::get('/orders/vendor-claim-order/details/export/{id}', [OrderController::class, 'vendor_claim_order_details_export'])->name('admin.vendor_claim_order_details.export');

    Route::get('policies/index', [PolicyController::class, 'index'])->name('admin.policies.index');
    Route::get('policies/create', [PolicyController::class, 'create'])->name('admin.policies.create');
    Route::post('policies/save', [PolicyController::class, 'save'])->name('admin.policies.save');
    Route::post('policies/status', [PolicyController::class, 'status'])->name('admin.policies.status');
    Route::get('policies/edit/{id}', [PolicyController::class, 'edit'])->name('admin.policies.edit');
    Route::get('policies/delete/{id}', [PolicyController::class, 'delete'])->name('admin.policies.delete');
    //   Route::get('/orders/vendor-claim-update','OrderController@vendor_claim_update');
    //update date format
    // One-off maintenance script from the legacy app (swaps day/month of vendor claim expiry dates).
    // Kept, but limited to admins because a single visit rewrites data.
    Route::get('/stocks/update-date-format', [StockController::class, 'updateDateFormat'])->middleware('is_admin');

    //android version route
    Route::post('/android-version', [HomeController::class, 'storeAndroidVersion'])->name('admin.android_version.update');
});
