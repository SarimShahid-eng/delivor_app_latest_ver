<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Administrator;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Customers;
use App\Models\Regions;
use App\Models\Town;
use Illuminate\Support\Facades\DB;


class NotificationController extends Controller
{
    /**
     * Pending expiry returns ("notifications"), oldest first, 10 per page.
     *
     * Every filter is optional and can be combined: customer, route, town and a
     * request date range. The parameter names of the old search form are kept
     * (search_customer, date_from, date_to), so old links keep working.
     */
    public function all_notification(Request $request)
    {
        $decode = function ($hash) {
            if (! is_string($hash) || trim($hash) === '') {
                return null;
            }
            try {
                return (int) (\Hashids::decode($hash)[0] ?? 0);
            } catch (\Throwable $e) {
                return 0;
            }
        };
        $validDate = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null;

        $customerId = $decode($request->input('search_customer'));
        $regionId = $decode($request->input('region'));
        $townId = $decode($request->input('town'));
        $from = $validDate($request->input('date_from'));
        $to = $validDate($request->input('date_to'));

        $result = DB::table('order_return')
            ->join('customers', 'order_return.customer_id', '=', 'customers.id')
            ->join('town', 'customers.town_id', '=', 'town.id')
            ->join('regions', 'customers.region_id', '=', 'regions.id')
            ->select('order_return.*', 'customers.customer_name', 'town.town', 'regions.region_name')
            ->where('order_return.status', '=', 'pending')
            ->when($customerId !== null, fn ($q) => $q->where('customers.id', $customerId))
            ->when($regionId !== null, fn ($q) => $q->where('customers.region_id', $regionId))
            ->when($townId !== null, fn ($q) => $q->where('customers.town_id', $townId))
            ->when($from !== null, fn ($q) => $q->whereDate('order_return.created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('order_return.created_at', '<=', $to))
            ->orderby('order_return.created_at', 'ASC')
            ->paginate(10)
            // keep the filters when moving between pages
            ->withQueryString();

        $data = array(
            'title' => "All Notifications",
            'Records' => $result,
            'customer_id' => $customerId,
            'customers' => Customers::orderBy('customer_name')->get(),
            'regions' => Regions::orderBy('region_name')->get(),
            'towns' => Town::with('rout')->orderBy('town')->get(),
            'active_filters' => collect([$customerId, $regionId, $townId, $from, $to])->filter(fn ($v) => $v !== null)->count(),
        );

        return view('admin.notification.all_notification')->with($data);
    }
}
