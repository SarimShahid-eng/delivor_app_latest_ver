<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customers;
use App\Models\Groups;
use App\Models\Regions;
use App\Models\Tasks;
use App\Models\Employees;
use App\Models\Products;
use App\Models\Orders;
use App\Models\OrdersDetails;
use App\Models\OrderReturn;
use App\Models\OrderReturnDetails;
use DB;
use App\Models\AndroidVersion;

// GRK AFRIDI
class APIDataController extends Controller
{
    // GRK AFRIDI
    public function getAllDatta()
    {
        $data = array(
            'regions' => Regions::latest()->get(),
            'employees' => Employees::latest()->get(),
            'customers' => Customers::with(['regions'])->latest()->get(),
            'groups' =>  Groups::with(['Customers'])->latest()->get(),
            'products' => Products::latest()->get(), 
            'tasks' => Tasks::with(['Regions','Groups'])->orderBy('month', 'ASC') /* FIX: tasks has no `day` column */->get(),
            
        );
        return response()->json($data);
    }

    // GRK AFRIDI
    public function SyncData(request $request)
    {
        $data = json_decode($request->data);
        foreach ($data as $value) {
             $orders = new Orders();
             $orders->customer_id = $value->customer_id;
             $orders->employee_id = $value->employee_id;
             $orders->order_date = $value->order_date;
             $orders->delivery_date = $value->delivery_date;
             $orders->total_amount = $value->total_amount;
             $orders->status = $value->status;
             $orders->lat = $value->lat;
             $orders->lng = $value->lng;
             $orders->save();
             if ($value->status == 'booked') {
                 foreach ($value->order_details as $order_details) {
                    $details = new OrdersDetails();
                    $details->order_id = $orders->id;
                    $details->item_id = $order_details->item_id;
                    $details->item_price = $order_details->item_price;
                    $details->qty = $order_details->qty;
                    $details->subtotal = $order_details->subtotal;
                    $details->save();
                 }
             }
        }
       $datas = array(
            'status' => 'success',
        );
        return response()->json($datas);
    }

    // GRK AFRIDI
    public function customer_order(request $request)
    {
        $data = json_decode($request->data);
        foreach ($data as $value) {
             $orders = new Orders();
             $orders->customer_id = $value->customer_id;
           //  $orders->employee_id = $value->employee_id;
             $orders->order_date = $value->order_date;
             $orders->delivery_date = $value->delivery_date;
             $orders->total_amount = $value->total_amount;
             $orders->status = $value->status;
             $orders->lat = $value->lat;
             $orders->lng = $value->lng;
             $orders->order_by = $value->order_by;
             $orders->save();
             if ($value->status == 'booked') {
                 foreach ($value->order_details as $order_details) {
                    $details = new OrdersDetails();
                    $details->order_id = $orders->id;
                    $details->item_id = $order_details->item_id;
                    $details->item_price = $order_details->item_price;
                    $details->qty = $order_details->qty;
                    $details->subtotal = $order_details->subtotal;
                    $details->save();
                 }
             }
        }
       $datas = array(
            'status' => 'success',
        );
        return response()->json($datas);
    }
    // GRK AFRIDI
    public function get_my_order(request $request)
    {
        $data = array(
            'status' => 'success',
            'orders' => Orders::where('customer_id',$request->id)->latest()->get(), 
        );
        return response()->json($data);
    }
    // GRK AFRIDI
    public function order_details(request $request)
    {
        $order_data = DB::table('order_details')
            ->join('products', 'order_details.item_id', '=', 'products.id')
            ->where('order_id',$request->id)
            ->get();

        $data = array(
            'status' => 'success',
            'order_details' => $order_data, 
        );
        return response()->json($data);
    }
    // GRK AFRIDI
    public function customer_order_return(request $request)
    {
        $data = json_decode($request->data);
        foreach ($data as $value) {
             $orders = new OrderReturn();
             $orders->customer_id = $value->customer_id;
             $orders->total_amount = $value->total_amount;
             $orders->status = 'pending';
             $orders->save();
                 foreach ($value->order_return_details as $order_details) {
                    $details = new OrderReturnDetails();
                    $details->order_id = $orders->id;
                    $details->item_id = $order_details->item_id;
                    $details->item_price = $order_details->item_price;
                    $details->qty = $order_details->qty;
                    $details->subtotal = $order_details->subtotal;
                    $details->expiry_date = $order_details->expiry_date;
                    $details->save();
                 }
             
        }
       $datas = array(
            'status' => 'success',
        );
        return response()->json($datas);
    }

    // GRK AFRIDI
    public function get_my_order_return(request $request)
    {
        $data = array(
            'status' => 'success',
            'order_retur' => OrderReturn::where('customer_id',$request->id)->latest()->get(), 
        );
        return response()->json($data);
    }
    // GRK AFRIDI
    public function order_return_details(request $request)
    {
        $order_data = DB::table('order_return_details')
            ->join('products', 'order_return_details.item_id', '=', 'products.id')
            ->where('order_id',$request->id)
            ->get();
        $data = array(
            'status' => 'success',
            'order_details' => $order_data, 
        );
        return response()->json($data);
    }

// base auth
    // GRK AFRIDI
    public function get_All_Datta()
    {
        $data = array(
            'regions' => Regions::latest()->get(),
            'employees' => Employees::latest()->get(),
            'customers' => Customers::with(['regions'])->latest()->get(),
            'groups' =>  Groups::with(['Customers'])->latest()->get(),
            'products' => Products::with(['Companies'])->latest()->get(), 
            'tasks' => Tasks::with(['Regions','Groups'])->orderBy('month', 'ASC') /* FIX: tasks has no `day` column */->get(),
            
        );
        return response()->json($data);
    }
    
    // GRK AFRIDI
    public function androidVersion(){
        $data = array(
            'version' => AndroidVersion::first(),
        );
        return response()->json($data);
    }
}
