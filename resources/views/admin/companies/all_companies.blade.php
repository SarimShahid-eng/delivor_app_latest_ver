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
                        <li class="breadcrumb-item active">Companies</li>
                    </ol>
                </div>
                <h4 class="page-title">All Companies</h4>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- <div class="col-lg-12">
            <div class="card-box">
                <h4 class="header-title m-t-0">Filter Companies</h4>
                <p class="text-muted font-14 m-b-20">Select a company to filter the list below.</p>

                <form id="filter_search">
                    @php
                        $hashId = request()->get('hashedId');
                    @endphp
                    @csrf
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group mb-3">
                                <label for="company_id">Company Name</label>
                                <select class="form-control" id="company_id" name="company_id">
                                    <option value="">All Companies</option>
                                    @foreach ($company as $company)
                                        <option @if ($hashId == $company->hashid) selected @endif value="{{ $company->hashid }}">
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3 text-right">
                        <button class="btn btn-primary waves-effect waves-light" type="submit">
                            Submit
                        </button>
                    </div>
                </form>
            </div>
        </div> --}}
    </div>

    <x-filter-bar table="#laravel_datatable" mode="server">
        <x-filter.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" all="Any status" />
        <x-filter.select name="divisions" label="Divisions" :options="['yes' => 'Has divisions', 'no' => 'No divisions']" all="Any" />
        <x-filter.select name="sales" label="Sales" :options="['yes' => 'With sales', 'no' => 'No sales yet']" all="Any" />
    </x-filter-bar>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-box">
                <div class="d-flex align-items-center justify-content-between">
                    <h4 class="header-title">Companies</h4>
                    @if (CommonHelpers::rights('company_add'))
                        <a class="d-inline-block btn btn-primary waves-effect waves-light"
                            href="{{ route('admin.company.add') }}">Add New Company</a>
                    @endif
                </div>
                <p class="sub-header">Following is the list of all the Companies.</p>
                <div class="table-responsive">
                    <table class="table dt_table table-bordered w-100 nowrap" id="laravel_datatable">
                        <thead>
                            <tr>
                                <th width="20">S.No</th>
                                <th>Company Name</th>
                                <th>Company Number</th>
                                <th>Division</th>
                                <th>Company Sale</th>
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

        $(document).ready(function() {
            @if (@$hashId)
                $('#company_id').val('{{ $hashId }}');
            @endif
            initCompanyTable();
        });

        $('#filter_search').on('submit', function(e) {
            e.preventDefault();
            initCompanyTable();
        });
        $(document).on('change', '.status-switch', function() {
            var $this = $(this);
            var status = $this.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('admin.company.status') }}",
                type: "POST",
                data: {
                    id: $this.data('id'),
                    status: status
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

        function initCompanyTable() {
            var company_id = $('#company_id').val();

            if ($.fn.DataTable.isDataTable('#laravel_datatable')) {
                $('#laravel_datatable').DataTable().destroy();
            }

            $('#laravel_datatable').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                lengthMenu: [10, 20, 50, 100, 200, 500],
                ajax: {
                    url: "{{ route('admin.company.list') }}",
                    type: "POST",
                    data: {
                        company_id: company_id,
                        _token: "{{ csrf_token() }}"
                    }
                },
                columns: [{
                        data: 'rownum',
                        name: 'rownum',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'company_name',
                        name: 'company_name'
                    },
                    {
                        data: 'ph_num',
                        name: 'ph_num'
                    },
                    {
                        data: 'division',
                        name: 'division'
                    },

                    {
                        data: 'company_sale',
                        name: 'company_sale',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });
        }
    </script>
@endsection
