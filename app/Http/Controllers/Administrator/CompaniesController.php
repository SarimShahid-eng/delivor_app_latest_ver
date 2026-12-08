<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Administrator;

use App\Models\Companies;
use App\Http\Controllers\Administrator\AdminController;
use App\Models\Products;
use CommonHelpers;
use App\Http\Controllers\Concerns\IndexFilters;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Redirect,
    Response,
    DB,
    Config;

// GRK AFRIDI
class CompaniesController extends AdminController
{
    use IndexFilters;

    public function __construct()
    {
        // $this->middleware('is_admin');
    }

    // GRK AFRIDI
    public function index()
    {
        if (!CommonHelpers::rights('company_view')) {
            if (!$this->authorize('create', \App\Models\Admin::class)) {
                abort('403', config('app.error_403'));
            }
        }
        // $companies = Companies::whereNull('parent_id')
        //     ->orderBy('id')
        //     ->paginate(16);

        // $totals = DB::table('order_details')
        //     ->join('products', 'products.id', '=', 'order_details.item_id')
        //     ->whereIn('products.company_id', $companies->pluck('id'))
        //     ->whereNull('order_details.deleted_at')
        //     ->whereNull('products.deleted_at')
        //     ->groupBy('products.company_id')
        //     ->selectRaw('products.company_id, SUM(order_details.subtotal) as amt')
        //     ->pluck('amt', 'company_id');

        // $companies->each(function ($c) use ($totals) {
        //     $c->amt = $totals[$c->id] ?? 0;
        // });

        $data = array(
            'title' => 'All Companies',
            // 'company' => $companies,
        );
        //  dd($data);
        return view('admin.companies.all_companies')->with($data);
    }

    // GRK AFRIDI
    public function add()
    {
        if (!CommonHelpers::rights('company_add')) {
            if (!$this->authorize('create', \App\Models\Admin::class)) {
                abort('403', config('app.error_403'));
            }
        }
        $data = array(
            'title' => 'Add Company',
            'company_data' => Companies::where('parent_id', null)->latest()->get(),
        );
        return view('admin.companies.add_companies')->with($data);
    }

    // GRK AFRIDI
    public function save(Request $request)
    {
        //checking if its edit or add
        if ($request->customer_id) {
            $branch = Companies::hashidFind($request->customer_id);
            $msg = 'Company has been updated successfully';
        } else {
            $branch = new Companies();
            $msg = 'Company has been added successfully';
        }

        $branch->company_name = $request->company_name;
        $branch->ph_num = $request->ph_num;
        $branch->division = $request->division;
        if ($request->parent_id != '') {
            $branch->parent_id = hashids_decode($request->parent_id);
        }
        $branch->save();
        return response()->json([
            'success' => $msg,
            'redirect' => route('admin.company')
        ]);
    }
    // public function Companies_list(Request $request)
    // { 
    // 	DB::statement('set @rownum=0');   
    //     $locations = Companies::latest()->get(['companies.*',
    //         DB::raw('@rownum  := @rownum  + 1 AS rownum')]);
    //     return datatables()->of($locations)
    //               ->addColumn('action', function($locations){
    //                 $button = '';
    //                 if(CommonHelpers::rights('company_edit')){   
    //                     $button = '<a type="button" name="edit" href="'.route('admin.company.edit', $locations->hashid).'" class="btn btn-outline-primary btn-rounded waves-effect waves-light"><i class="fas fa-pencil-alt"></i></a>';
    //                 }if(CommonHelpers::rights('company_delete')){ 
    //                     $button .= '&nbsp;&nbsp;&nbsp;<button type="button" name="edit" onclick="ajaxRequest(this)"  data-url="'.route('admin.company.delete', $locations->hashid).'"  class="btn btn-outline-danger btn-rounded waves-effect waves-light"><i class="fas fa-trash-alt"></i></button>';
    //                 }    
    //                     return $button;
    //                 })
    //                 ->rawColumns(['action'])
    //         ->make(true);
    // }
    // GRK AFRIDI
    public function list(Request $request)
    {
        $query = Companies::whereNull('parent_id')->orderBy('id');

        // Filter bar values (all optional)
        $status = $this->filterValue($request, 'status');
        $divisions = $this->filterValue($request, 'divisions');
        $sales = $this->filterValue($request, 'sales');
        $query
            ->when($status === 'active', fn ($q) => $q->where('companies.status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where(fn ($w) => $w->where('companies.status', 0)->orWhereNull('companies.status')))
            ->when($divisions === 'yes', fn ($q) => $q->whereHas('parent'))
            ->when($divisions === 'no', fn ($q) => $q->whereDoesntHave('parent'));
        if ($sales === 'yes' || $sales === 'no') {
            $hasSales = function ($q) {
                $q->select(DB::raw(1))
                    ->from('order_details')
                    ->join('products', 'products.id', '=', 'order_details.item_id')
                    ->whereColumn('products.company_id', 'companies.id')
                    ->whereNull('order_details.deleted_at')
                    ->whereNull('products.deleted_at');
            };
            $sales === 'yes' ? $query->whereExists($hasSales) : $query->whereNotExists($hasSales);
        }

        if ($request->filled('company_id')) {
            // Replace with your Hashids decoder if needed:
            // $decoded = Hashids::decode($request->company_id);
            // $id = $decoded[0] ?? null;
            $id = $request->company_id;
            if ($id) {
                $query->where('id', $id);
            }
        }

        // Read DataTables pagination parameters
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        // Clone query so we can fetch just the visible page's IDs for the aggregate query
        $pageQuery = clone $query;
        if ($length > 0) {
            $pageQuery->skip($start)->take($length);
        }

        $pageCompanyIds = $pageQuery->pluck('id');

        $totals = DB::table('order_details')
            ->join('products', 'products.id', '=', 'order_details.item_id')
            ->whereIn('products.company_id', $pageCompanyIds)
            ->whereNull('order_details.deleted_at')
            ->whereNull('products.deleted_at')
            ->groupBy('products.company_id')
            ->selectRaw('products.company_id, SUM(order_details.subtotal) as amt')
            ->pluck('amt', 'company_id');

        if ($request->filled('company_id')) {
            // Replace with your hashid decoder if you encode IDs, e.g.:
            // $decoded = Hashids::decode($request->company_id);
            // $id = $decoded[0] ?? null;
            $id = $request->company_id;
            if ($id) {
                $query->where('id', $id);
            }
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('rownum', function ($row) {
                return $row->DT_RowIndex;
            })
            ->addColumn('company_sale', function ($row) use ($totals) {
                $amt = $totals[$row->id] ?? 0;
                return 'Rs. ' . ($amt ?: 0);
            })
            ->addColumn('status', function ($locations) {
                $checked = $locations->status ? 'checked' : '';

                $status = "<div class='custom-control custom-switch'>
                        <input type='checkbox' class='custom-control-input status-switch'
                            id='status_{$locations->id}' data-id='{$locations->id}'
                            {$checked}>
                        <label class='custom-control-label' for='status_{$locations->id}'></label>
                    </div>";
                return $status;
            })
            ->addColumn('action', function ($row) {
                $editUrl = route('admin.company.edit', $row->hashid ?? $row->id);
                return '<a href="' . $editUrl . '" class="btn btn-outline-primary btn-sm"><i class="fas fa-pencil-alt"></i></a>';
            })
            ->rawColumns(['action', 'status'])
            ->make(true);
    }
    // GRK AFRIDI
    public function edit(Request $request)
    {
        if (!CommonHelpers::rights('company_edit')) {
            if (!$this->authorize('create', \App\Models\Admin::class)) {
                abort('403', config('app.error_403'));
            }
        }
        $data = array(
            'title' => 'Add Customers',
            'is_edit' => true,
            'company_data' => Companies::where('parent_id', null)->latest()->get(),
            'customer' => Companies::hashidOrFail($request->id),
        );
        return view('admin.companies.add_companies')->with($data);
    }
    // GRK AFRIDI
    public function delete(Request $request)
    {
        if (!CommonHelpers::rights('company_delete')) {
            if (!$this->authorize('create', \App\Models\Admin::class)) {
                abort('403', config('app.error_403'));
            }
        }
        Companies::hashidFind($request->id)->delete();
        return response()->json([
            'success' => 'Company Deleted Successfully',
            'reload' => true
        ]);
    }
    // GRK AFRIDI
    public function status(Request $request)
    {
        Companies::where('id', $request->id)->update(['status' => $request->status]);
        Products::where('company_id', $request->id)
            ->orWhere('sub_company_id', $request->id)
            ->update(['status' => $request->status]);
        return response()->json(['success' => true]);
    }
}
