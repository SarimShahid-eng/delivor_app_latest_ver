@extends('layouts.admin')
@section('content')
<style>
    #datatables_buttons_info h2{
        color: black !important;
    }
    #datatables_buttons_info{
        color: black !important;
    }
</style>
<div class="row">
    <div class="col-12">
        <div class="page-title-box">
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Regions</li>
                </ol>
            </div>
            <h4 class="page-title">{{ $title }}</h4>
        </div>
    </div>
</div>



@if(auth()->user()->is_admin || CommonHelpers::rights('routs_add'))
<div class="row">
    <div class="col-lg-6">
        <div class="card-box" style="height: 232px;">
            <h4 class="header-title m-t-0">{{ (@$is_edit) ? 'Edit' : 'Add New' }} Rout</h4>
            <p class="text-muted font-14 m-b-20">
                Here you can {{ (@$is_edit) ? 'update' : 'create' }} Rout.
            </p>

            <form action="{{ route('admin.region.save') }}" class="ajaxForm" method="post" enctype='multipart/form-data' novalidate>
                @csrf
                <div class="row">
                    <div class="col-lg-12">
                        <div class="form-group mb-3">
                            <label for="region_name">Rout Name<span class="text-danger">*</span></label>
                            <input type="text" name="region_name" parsley-trigger="change" required placeholder="Enter Rout Name" class="form-control" id="branch_name" value="{{ isset($region) ? $region->region_name : '' }}">

                        </div>
                    </div>
                </div>    





                <div class="form-group mb-3 text-right">
                    <input type="hidden" value="{{ @$region->hashid }}" name="category_id" />
                    <button class="btn btn-primary waves-effect waves-light" type="submit">
                        Submit
                    </button>
                    <button type="reset" class="btn btn-secondary waves-effect m-l-5">
                        Cancel
                    </button>
                </div>

            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-box">
            <h4 class="header-title m-t-0"> Rout Import</h4>
            <p class="text-muted font-14 m-b-20">
                Rout (Import CSV File)
            </p>
            <form action="{{ route('admin.region.import') }}" method="post" class="row align-items-end justify-content-center mb-2 ajaxForm" enctype='multipart/form-data'>
                @csrf

               
                <div class="form-group mb-3 ">
                        <label for="order_no" class="sr-onlys mr-1">Import CSV</label>
                        <input type="file" name="csv_file" accept=".csv,.CSV" id="csv" class="form-control" required="">
                       
                </div>
                    <div class="form-group mb-3 text-right">

                        <button type="submit" class="btn btn-primary waves-effect waves-light">Import</button>

                    </div>
                 <a href="{{ asset('uploads/csvsheet/routs.csv') }}" class="d-block ">Rout Format</a>

                 <span><b>Note</b>: Use only for additional new entries, or use edit to change the names of existing names</span>

            </form>
        </div>
    </div>
</div>
@endif
<x-filter-bar table="#route_cards" mode="client" hint="Filters the route cards below.">
    <x-filter.text name="name" label="Route name" col="0" placeholder="Type a route name…" />
    <x-filter.select name="has_customers" label="Customers" col="2" match="min" :options="['1' => 'With customers', '50' => '50 or more', '100' => '100 or more']" all="Any" />
    <x-filter.select name="has_orders" label="Orders" col="1" match="min" :options="['1' => 'With orders', '10' => '10 or more', '100' => '100 or more']" all="Any" />
</x-filter-bar>

<div class="row" id="route_cards">
    @foreach($rout_data as $rout_data)
    <div class="col-md-3 col-xl-3" data-filter-row>
        <div class="widget-rounded-circle card-box border">
            <div class="row border-bottom pb-2">
                <div class="col-10">
                    <div class="media">
                        <img src="{{ asset('admin_assets') }}/images/icons/mroute-icon.png" class="img-fluid mr-2"/>
                        <div class="media-body">
                            <h4 class="mt-2 mb-0" data-filter-cell>{{ $rout_data->region_name }}</h4>
                            <!--<h5 class="mt-0" style="color: #6b6b6b;font-size: 14px;">Employee</h5>-->
                        </div>
                    </div>
                </div>

                <div class="col-2">
                    <div class="text-right mt-2">
                        <div class="position-absolute" style="width: 107px;z-index: 8;top: -35px;left: -50px;">
                            <a type="button" name="edit" href="{{ route('admin.region.edit',['id'=>hashids_encode($rout_data->id)]) }}" class="btn btn-outline-primary btn-rounded waves-effect waves-light model_btn bg-white shadow-sm" style="padding: 5px 8px;"><i class="fas fa-pencil-alt text-primary"></i></a>
                            <button type="button" name="edit" style="padding: 5px 8px;" onclick="ajaxRequest(this)"  data-url="{{route('admin.region.delete', $rout_data->hashid)}}"  class="btn btn-outline-danger btn-rounded bg-white shadow-sm waves-effect waves-light"><i class="fas fa-trash-alt text-danger"></i></button>
                        </div>
                    </div>
                </div>
            </div> <!-- end row-->
            <div class="row mt-3">
                <div class="col-6 text-center border-right">
                    <h4 class="mt-0 mb-1" data-filter-cell>{{ @$total_orders[$rout_data->id]->total_order ?? 0 }}</h4>
                    <p class="mb-0">No. of orders</p>
                </div>
                <div class="col-6 text-center">
                    <h4 class="mt-0 mb-1" style="color: #ff531e" data-filter-cell>{{ $rout_data->total_customer }}</h4>
                    <p class="mb-0">Total Customer</p>
                </div>
            </div>
        </div> <!-- end widget-rounded-circle-->
    </div>
    @endforeach

</div>
<!-- <div class="row">
    <div class="col-lg-12">
        <div class="card-box">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="header-title">Routs</h4>
             </div>
            <p class="sub-header">Following is the list of all the Routs.</p>
           <div class="table-responsive">
            <table class="table dt_table table-bordered table-bordered w-100 nowrap" id="laravel_datatable">
                <thead>
                    <tr>
                        <th width="30">S.No</th>
                        <th width="10000px">Rout Name</th>
                        <th>Action</th>
                    </tr>
                </thead>

            </table>
        </div>
              </div>
           
    </div>
</div> -->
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

<script>
$(document).ready(function () {

    $('#laravel_datatable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 0,
        lengthMenu: [10, 20, 50, 100, 200, 500],
        ajax: "{{ route('admin.region.list') }}",
        columns: [
            {data: 'rownum', name: 'rownum'},
            {data: 'region_name', name: 'region_name'},
            // {data: 'area_name', name: 'area_name'},
            {data: 'action',name: 'action',orderable: false}
        ]
    });
});
</script>
@endsection

