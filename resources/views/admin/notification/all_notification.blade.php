@extends('layouts.admin')
@section('content')

<style>
    .pagination-rounded .page-link{
        border-radius: 0 !important;
        border-color: #fff !important;
    }
    .pagination.pagination-rounded{
        margin-top: 8px !important;
    }

    .page-item.active .page-link{
        color: #333 !important;
        border: 1px solid #979797;
        background-color: white;
        background: -webkit-gradient(linear, left top, left bottom, color-stop(0%, #fff), color-stop(100%, #dcdcdc)) !important;
        background: -webkit-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
        background: -moz-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
        background: -ms-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
        background: -o-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
        background: linear-gradient(to bottom, #fff 0%, #dcdcdc 100%) !important;
        border: 1px solid #dcdcdc!important;
    }
    .paginate_button.page-item a{
        padding: 0.5em 1em !important;
        border: 1px solid transparent;
    }
    .paginate_button.page-item a:hover{
    outline: none;
    background-color: #2b2b2b;
    background: -webkit-gradient(linear, left top, left bottom, color-stop(0%, #2b2b2b), color-stop(100%, #0c0c0c));
    background: -webkit-linear-gradient(top, #2b2b2b 0%, #0c0c0c 100%);
    background: -moz-linear-gradient(top, #2b2b2b 0%, #0c0c0c 100%);
    background: -ms-linear-gradient(top, #2b2b2b 0%, #0c0c0c 100%);
    background: -o-linear-gradient(top, #2b2b2b 0%, #0c0c0c 100%);
    background: linear-gradient(to bottom, #2b2b2b 0%, #0c0c0c 100%);
    box-shadow: inset 0 0 3px #111;
    color: #fff;
    border: 1px solid #111;
    }
    .table_main {
	    display: block;
	    overflow-x: scroll;
	}
</style>

<div class="row">
    <div class="col-12">
        <div class="page-title-box">
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Notification
                </ol>
            </div>
            <h4 class="page-title">{{ $title }}</h4>
        </div>
    </div>
</div>
    
<div class="row">
    <div class="col-lg-12">
        <div class="card-box">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="header-title">Notification</h4>
            </div>
            <p class="sub-header">List Of All Notification </p>
            {{-- Filters: every field is optional and they can be combined (sent as a normal GET search) --}}
            <form action="{{ route('admin.notification.all_notifications') }}" method="GET" class="dv-filters {{ ($active_filters ?? 0) ? 'has-active' : '' }}">
                <div class="dv-filters__head">
                    <p class="dv-filters__title">
                        <i class="fe-filter" aria-hidden="true"></i> Filters
                        @if ($active_filters ?? 0)
                            <span class="dv-filters__count" title="Active filters">{{ $active_filters }}</span>
                        @endif
                    </p>
                    <a href="{{ route('admin.notification.all_notifications') }}" class="btn btn-sm btn-light"><i class="fe-rotate-ccw mr-1"></i> Reset</a>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fe-search mr-1"></i> Search</button>
                </div>
                <div class="dv-filters__body">
                    <div class="dv-filter dv-filter--wide">
                        <label for="nf-customer">Customer</label>
                        <select name="search_customer" id="nf-customer" class="form-control" data-placeholder="All customers">
                            <option value="">All customers</option>
                            @foreach($customers as $customer)
                                <option value="{{$customer->hashid}}" @if(@$customer_id == $customer->id) selected @endif >{{ $customer->customer_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dv-filter">
                        <label for="nf-region">Route</label>
                        <select name="region" id="nf-region" class="form-control" data-placeholder="All routes">
                            <option value="">All routes</option>
                            @foreach($regions ?? [] as $region)
                                <option value="{{ $region->hashid }}" @selected(request('region') === $region->hashid)>{{ $region->region_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dv-filter">
                        <label for="nf-town">Town</label>
                        <select name="town" id="nf-town" class="form-control" data-placeholder="All towns">
                            <option value="">All towns</option>
                            @foreach($towns ?? [] as $town)
                                <option value="{{ $town->hashid }}" @selected(request('town') === $town->hashid)>{{ $town->town }}{{ $town->rout ? ' · ' . $town->rout->region_name : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="dv-filter dv-filter--wide">
                        <label>Request date</label>
                        <div class="dv-filter__range">
                            <input type="date" class="form-control" name="date_from" value="{{ request('date_from') }}" aria-label="Request date from">
                            <span>to</span>
                            <input type="date" class="form-control" name="date_to" value="{{ request('date_to') }}" aria-label="Request date to">
                        </div>
                    </div>
                </div>
            </form>
                <div class="table_main">
                    <table class="table dt_table table-bordered w-100 nowrap">
                        <thead>
                            <tr>
                                <th width="20">S.No</th> 
                                <th>Customer Name</th>
                                <th>Rout</th>
                                <th>Town</th>
                                <th>Order Amount</th>
                                <th>Status</th>
                                <th>Order Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                            @foreach($Records as $k => $data)
                                <tr>
                                    <td>{{ $Records->firstItem() + $k }}</td>
                                    <td>{{$data->customer_name}}</td>
                                    <td>{{$data->region_name}}</td>
                                    <td>{{$data->town}}</td>
                                    <td>{{$data->total_amount}}</td>
                                    <td>{{$data->status}}</td>
                                    <td>{{$data->created_at}}</td>
                                    <td>
                                        <a href="{{'orders/customer/search_pending_orders/'.hashids_encode($data->customer_id)}}" class="btn btn-outline-primary btn-rounded waves-effect waves-light"><i class="icon-pencil"></i></a>
                                    </td>    
                                </tr>
                            @endforeach
                                  
                            {{-- @else
                                <h5>EMPTYs</h5>--}} 
                            
                        </tbody>
                    </table>
                    {{ $Records->links() }}
                </div>
        </div>
    </div>
</div>
@endsection

@section('page-scripts')
<link  href="{{ asset('admin_assets/vendor/datatables/1.10.16/css/jquery.dataTables.min.css') }}" rel="stylesheet">
<script src="{{ asset('admin_assets/vendor/datatables/1.10.16/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.flash.min.js') }}"></script>
<script src="{{ asset('admin_assets/vendor/jszip/3.1.3/jszip.min.js') }}"></script>

<script src="{{ asset('admin_assets/vendor/pdfmake/0.1.53/pdfmake.min.js') }}"></script>
<script src="{{ asset('admin_assets/vendor/pdfmake/0.1.53/vfs_fonts.js') }}"></script>

<script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.html5.min.js') }}"></script>
<script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.print.min.js') }}"></script>

<link href="{{ asset('admin_assets/vendor/select2/4.1.0-rc.0/dist/css/select2.min.css') }}" rel="stylesheet" />
<script src="{{ asset('admin_assets/vendor/select2/4.1.0-rc.0/dist/js/select2.min.js') }}"></script>

<script>
    $(document).ready(function() {
        $('#customer_id').select2();
    });
</script>
<!-- <script>
$(document).ready(function () {

    $('#laravel_datatable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 0,
        lengthMenu: [10, 20, 50, 100, 200, 500],
        ajax: "{{ route('admin.orders_return.list') }}",
        columns: [
            {data: 'rownum', name: 'rownum'},
            {data: 'customer.customer_name', name: 'customer.customer_name'},
            {data: 'total_amount', name: 'total_amount'},
            {data: 'order_date', name: 'order_date'},
            {data: 'approval_date', name: 'approval_date'},
            {data: 'status',name: 'status'},
            {data: 'action',name: 'action',orderable: false}
        ]
    });
});
</script> -->
<!-- <script type="text/javascript">
    $(document).on('click' , '.model_btn' , function(){
        id = $(this).data("id"); $("#item_data").html(''); $('#loader').show();
        $.ajax({
                url: "{{ route('admin.orderRetuen.details') }}",
                method: 'post',
                data: {'id':id, "_token": "{{ csrf_token() }}",},
                success: function (result) {
                    var items = JSON.parse(result); 
                        let _html = '';
                        $(items.items).each(function(index, items){ 
                _html += `<tr><td> ${items.products.product_name} </td><td> ${items.item_price} </td><td> ${items.qty} </td><td> ${items.subtotal} </td><td> ${items.expiry_date } </td></tr>`;
                }); _html+='</tbody>';
                        $('#loader').hide();
                        $("#item_data").html(_html);
                },
                error: function (msg) {

                },
                
        }); 
    });
</script> -->
@endsection

