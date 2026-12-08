@extends('layouts.admin')
@section('content')

@php
    $columns = [
        ['label' => 'Booked Orders', 'count' => $booked_order, 'rows' => $booked_order_data, 'icon' => 'fe-shopping-cart', 'tone' => 'green', 'href' => route('admin.view_order', 'booked')],
        ['label' => 'Processing Orders', 'count' => $processed_order, 'rows' => $processed_order_data, 'icon' => 'fe-loader', 'tone' => 'blue', 'href' => route('admin.view_order', 'processed')],
        ['label' => 'Completed Orders', 'count' => $completed_order, 'rows' => $completed_order_data, 'icon' => 'fe-check-circle', 'tone' => 'amber', 'href' => route('admin.view_completed_order', 'completed')],
        ['label' => 'Cancelled Orders', 'count' => $cancel_order, 'rows' => $cancel_order_data, 'icon' => 'fe-x-circle', 'tone' => 'red', 'href' => route('admin.view_order', 'cancel')],
    ];
@endphp

<x-page-header title="All Orders" subtitle="Orders booked from the mobile app, grouped by status." :breadcrumbs="['Orders']">
    <x-slot:actions>
        <a class="btn btn-primary" href="{{ route('admin.files') }}"><i class="fe-upload-cloud mr-1"></i> File Import / Export</a>
    </x-slot:actions>
</x-page-header>

<div class="row">
    @foreach ($columns as $col)
        <div class="col-md-6 col-xl-3 mb-4">
            <div class="dv-panel h-100 d-flex flex-column mb-0 dv-tone-{{ $col['tone'] }}">
                <div class="dv-panel__head" style="align-items:flex-start">
                    <div>
                        <div class="dv-stat__label">{{ $col['label'] }}</div>
                        <div class="dv-stat__value mt-2">{{ number_format($col['count']) }}</div>
                    </div>
                    <span class="dv-stat__icon"><i class="{{ $col['icon'] }}"></i></span>
                </div>
                <div class="flex-grow-1">
                    <div class="px-3 pt-3 pb-1 text-muted" style="font-size:11.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase">Recent activity</div>
                    @if (count($col['rows']))
                        <ul class="dv-list">
                            @foreach ($col['rows'] as $row)
                                <li style="padding:10px 16px">
                                    <span class="dv-list__avatar" style="width:32px;height:32px;font-size:11px">#{{ $row->id }}</span>
                                    <div class="dv-list__body">
                                        <strong>Order #{{ $row->id }}</strong>
                                        <small>Booked by {{ $row->order_by }}</small>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-empty-state title="No orders" icon="fe-inbox" class="py-4" />
                    @endif
                </div>
                <div class="p-3 border-top">
                    <a href="{{ $col['href'] }}" class="btn btn-secondary btn-block">View all <i class="fe-arrow-right ml-1"></i></a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="modal fade bs-example-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myLargeModalLabel">Order details</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table dt_table w-100 nowrap">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Price</th>
                                <th>QTY</th>
                                <th>Subtotal</th>
                                <th>Batch Code</th>
                                <th>Expiry Date</th>
                            </tr>
                        </thead>
                        <tbody id="item_data"></tbody>
                    </table>
                </div>
                <div id="loader">
                    <div class="spinner">Loading...</div>
                </div>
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

</script>
<script type="text/javascript">
    $(document).on('click' , '.model_btn' , function(){
        id = $(this).data("id"); $("#item_data").html(''); $('#loader').show();
        $.ajax({
                url: "{{ route('admin.order.details') }}",
                method: 'post',
                data: {'id':id, "_token": "{{ csrf_token() }}",},
                success: function (result) {
                    var items = JSON.parse(result); 
                        let _html = '';
                        $(items.items).each(function(index, items){ 
                _html += `<tr><td> ${items.products.product_name} </td><td> ${items.item_price} </td><td> ${items.qty} </td><td> ${items.subtotal} </td><td> ${items.batch_code} </td><td> ${items.expiry_date } </td></tr>`;
                }); _html+='</tbody>';
                        $('#loader').hide();
                        $("#item_data").html(_html);
                },
                error: function (msg) {

                },
                
        }); 
    });
</script>
@endsection

