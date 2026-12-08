@extends('layouts.admin')
@section('content')
    <style>
        .pagination-rounded .page-link {
            border-radius: 0 !important;
            border-color: #fff !important;
        }

        .pagination.pagination-rounded {
            margin-top: 8px !important;
        }

        .page-item.active .page-link {
            color: #333 !important;
            border: 1px solid #979797;
            background-color: white;
            background: -webkit-gradient(linear, left top, left bottom, color-stop(0%, #fff), color-stop(100%, #dcdcdc)) !important;
            background: -webkit-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
            background: -moz-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
            background: -ms-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
            background: -o-linear-gradient(top, #fff 0%, #dcdcdc 100%) !important;
            background: linear-gradient(to bottom, #fff 0%, #dcdcdc 100%) !important;
            border: 1px solid #dcdcdc !important;
        }

        .paginate_button.page-item a {
            padding: 0.5em 1em !important;
            border: 1px solid transparent;
        }

        .paginate_button.page-item a:hover {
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
    </style>
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">products</li>
                    </ol>
                </div>
                <h4 class="page-title">All Products</h4>
            </div>
        </div>
    </div>
    @if (isset($product))
        @dd('sss')
    @endif
    @php
        // After saving a product the app comes back here with ?hashedId=<company> to show that company.
        $hashId = request()->get('hashedId');
    @endphp
    <x-filter-bar table="#laravel_datatable" mode="server">
        <x-filter.select name="company" label="Company" :options="$filter_companies" :value="$hashId" all="All companies" />
        <x-filter.select name="group" label="Company group" :options="$filter_groups" depends="company" all="All groups" />
        <x-filter.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" all="Any status" />
        <x-filter.select name="bonus" label="Bonus" :options="['yes' => 'Bonus products', 'no' => 'No bonus']" all="Any" />
    </x-filter-bar>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-box">
                <div class="d-flex align-items-center justify-content-between">
                    <h4 class="header-title">Products</h4>
                    @if (CommonHelpers::rights('product_add'))
                        <a class="d-inline-block btn btn-primary waves-effect waves-light"
                            href="{{ route('admin.products.add') }}">Add New Product</a>
                    @endif
                </div>
                <p class="sub-header">Following is the list of all the product.</p>
                <div class="table-responsive">
                    <table class="table dt_table table-bordered w-100 nowrap" id="laravel_datatable">
                        <thead>
                            <tr>
                                <th width="20">S.No</th>
                                <th>Company <br> Name</th>
                                <th>Company <br> Group</th>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Max qty</th>
                                <th>Packing</th>
                                <th>Enlist.Code</th>
                                <th>Unit Price</th>
                                <th>Retail Price</th>
                                <th>Gst %</th>
                                <th>Gst Amt</th>
                                <!-- <th>Image</th> -->
                                <th>Is Bonus</th>
                                <th>Status</th>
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
    <link href="{{ asset('admin_assets/vendor/datatables/1.10.16/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <script src="{{ asset('admin_assets/vendor/datatables/1.10.16/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.flash.min.js') }}"></script>
    <script src="{{ asset('admin_assets/vendor/jszip/3.1.3/jszip.min.js') }}"></script>

    <script src="{{ asset('admin_assets/vendor/pdfmake/0.1.53/pdfmake.min.js') }}"></script>
    <script src="{{ asset('admin_assets/vendor/pdfmake/0.1.53/vfs_fonts.js') }}"></script>

    <script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('admin_assets/vendor/datatables/buttons/1.6.1/js/buttons.print.min.js') }}"></script>

    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $(document).on('change', '.status-switch', function() {
            var $this = $(this);
            var status = $this.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('admin.products.bonus_status') }}",
                type: "POST",
                data: {
                    id: $this.data('id'),
                    is_bonus: status
                },
                success: function() {
                    // if (status === 1) {
                    var opts = {
                        title: "Status Updated Successfully",
                        type: "success",
                        confirmButtonClass: "btn btn-confirm mt-2",
                        timer: 900
                    };
                    Swal.fire(opts);
                    // uncheck every other switch, including rows on other pages
                    // $(table.rows().nodes()).find('.status-switch').not($this).prop('checked',
                    //     false);
                    // }
                },
                error: function() {
                    $this.prop('checked', !status); // revert on failure
                    alert('Something went wrong, please try again.');
                }
            });
        });
        $(document).on('change', '.product-status-switch', function() {
            var $this = $(this);
            var status = $this.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('admin.products.status') }}",
                type: "POST",
                data: {
                    id: $this.data('id'),
                    status: status
                },
                success: function() {
                    Swal.fire({
                        title: "Status Updated Successfully",
                        type: "success",
                        confirmButtonClass: "btn btn-confirm mt-2",
                        timer: 900
                    });
                },
                error: function() {
                    $this.prop('checked', !status); // revert on failure
                    alert('Something went wrong, please try again.');
                }
            });
        });
        // $(document).ready(function () {

        //     $('#laravel_datatable').DataTable({
        //         processing: true,
        //         serverSide: true,
        //         pageLength: 0,
        //         lengthMenu: [10, 20, 50, 100, 200, 500],
        //         ajax: "{{ route('admin.products.list') }}",
        //         columns: [
        //             {data: 'rownum', name: 'rownum'},
        //             {data: 'companies.company_name', name: 'companies.company_name'},
        //             {data: 'product_code', name: 'product_code'},
        //             {data: 'product_name', name: 'product_name'},
        //             {data: 'packing', name: 'packing'},
        //             {data: 'enlist_code', name: 'enlist_code'},
        //             {data: 'unit_price', name: 'unit_price'},
        //             {data: 'retail_price', name: 'retail_price'},
        //             {data: 'gst', name: 'gst'},
        //             {data: 'gst_amt', name: 'gst_amt'},
        //             {data: 'img', name: 'img'},
        //             {data: 'action',name: 'action',orderable: false}
        //         ]
        //     });
        // });
        // The table loads straight away; the filter bar above sends its values with every request.
        $(document).ready(function() {
            submitForm();
        });

        function submitForm() {
            if ($.fn.DataTable.isDataTable('#laravel_datatable')) {
                $('#laravel_datatable').DataTable().ajax.reload();
                return;
            }

            $('#laravel_datatable').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 0,
                lengthMenu: [10, 20, 50, 100, 200, 500],
                ajax: {
                    url: "{{ route('admin.products.list') }}",
                    type: "POST",
                    data: {
                        "_token": "{{ csrf_token() }}",
                    },
                },
                columns: [{
                        data: 'rownum',
                        name: 'rownum'
                    },
                    {
                        data: 'companies.company_name',
                        name: 'companies.company_name'
                    },
                    {
                        data: 'company_group.company_name',
                        name: 'company_group.company_name'
                    },
                    {
                        data: 'product_code',
                        name: 'product_code'
                    },
                    {
                        data: 'product_name',
                        name: 'product_name'
                    },
                    {
                        data: 'max_qty',
                        name: 'max_qty'
                    },
                    {
                        data: 'packing',
                        name: 'packing'
                    },
                    {
                        data: 'enlist_code',
                        name: 'enlist_code'
                    },
                    {
                        data: 'unit_price',
                        name: 'unit_price'
                    },
                    {
                        data: 'retail_price',
                        name: 'retail_price'
                    },
                    {
                        data: 'gst',
                        name: 'gst'
                    },
                    {
                        data: 'gst_amt',
                        name: 'gst_amt'
                    },
                    {
                        data: 'bonus',
                        name: 'bonus',
                        orderable: false
                    },
                    {
                        data: 'status',
                        name: 'status',
                        orderable: false
                    },

                    {
                        data: 'action',
                        name: 'action',
                        orderable: false
                    }
                ]
            });
        }
    </script>
@endsection
