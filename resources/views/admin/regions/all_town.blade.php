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
                    <li class="breadcrumb-item active">Towns</li>
                </ol>
            </div>
            <h4 class="page-title">{{ $title }}</h4>
        </div>
    </div>
</div>
@if(auth()->user()->is_admin || CommonHelpers::rights('town_add'))
<div class="row">
    <div class="col-lg-6">
        <div class="card-box" style="height: 232px;">
            <h4 class="header-title m-t-0">{{ (@$is_edit) ? 'Edit' : 'Add New' }} Town</h4>
            <p class="text-muted font-14 m-b-20">
                Here you can {{ (@$is_edit) ? 'update' : 'create' }} Town.
            </p>

            <form action="{{ route('admin.town.save') }}" class="ajaxForm" method="post" enctype='multipart/form-data' novalidate>
                @csrf
                <div class="row">
                    <div class="col-lg-6">
                        <div class="form-group mb-3">
                            <label for="area_name">Rout</label>
                            <select class="form-control" name="rout_id">
                                <option value="">select...</option>
                                @foreach($rout_data as $rout_data)
                                <option value="{{ $rout_data->hashid }}" {{ isset($rout_data) && @$rout_data->id == @$region->rout_id ? 'selected' : ''}}>{{ $rout_data->region_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="form-group mb-3">
                            <label for="region_name">Town Name<span class="text-danger">*</span></label>
                            <input type="text" name="town_name" parsley-trigger="change" required placeholder="Enter Town Name" class="form-control" id="branch_name" value="{{ isset($region) ? $region->town : '' }}">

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
            <h4 class="header-title m-t-0"> Town Import</h4>
            <p class="text-muted font-14 m-b-20">
                Town (Import CSV File)
            </p>
            <form action="{{ route('admin.town.import') }}" method="post" class="row align-items-end justify-content-center mb-2 ajaxForm" enctype='multipart/form-data'>
                @csrf

               
                <div class="form-group mb-3 ">
                        <label for="order_no" class="sr-onlys mr-1">Import CSV</label>
                        <input type="file" name="csv_file" accept=".csv,.CSV" id="csv" class="form-control" required="">
                       
                </div>
                    <div class="form-group mb-3 text-right">

                        <button type="submit" class="btn btn-primary waves-effect waves-light">Import</button>

                    </div>
                 <a href="{{ asset('uploads/csvsheet/towns.csv') }}" class="d-block ">Town Format</a>

                 <span><b>Note</b>: Use only for additional new entries, or use edit to change the names of existing names</span>

            </form>
        </div>
    </div>
</div>
@endif
<x-filter-bar table="#laravel_datatable" mode="server">
    <x-filter.select name="region" label="Route" :options="$filter_regions" all="All routes" />
</x-filter-bar>

<div class="row">
    <div class="col-lg-12">
        <div class="card-box">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="header-title">Towns</h4>
             </div>
            <p class="sub-header">Following is the list of all the Towns.</p>
           <div class="table-responsive">
            <table class="table dt_table table-bordered table-bordered w-100 nowrap" id="laravel_datatable">
                <thead>
                    <tr>
                        <th width="30">S.No</th>
                        <th>Rout Name</th>
                        <th>Town Name</th>
                       <!--  <th>Area name</th> -->
                        <th>Action</th>
                    </tr>
                </thead>

            </table>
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

<script>
$(document).ready(function () {

    $('#laravel_datatable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 0,
        lengthMenu: [10, 20, 50, 100, 200, 500],
        ajax: "{{ route('admin.town.list') }}",
        columns: [
            {data: 'rownum', name: 'rownum'},
            {data: 'rout.region_name', name: 'rout.region_name'},
             {data: 'town', name: 'town'},
            {data: 'action',name: 'action',orderable: false}
        ]
    });
});
</script>
@endsection

