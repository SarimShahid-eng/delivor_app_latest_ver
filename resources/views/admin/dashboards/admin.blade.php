@extends('layouts.admin')

@section('content')

@php
    $total = (int) $data['total_order'];
    $pct = fn ($n) => $total > 0 ? (int) round($n / $total * 100) : 0;
    $stats = [
        ['label' => 'Booked Requests', 'status' => 'booked', 'value' => $data['booked_order'], 'icon' => 'fe-shopping-cart', 'tone' => 'green'],
        ['label' => 'Processing Orders', 'status' => 'processed', 'value' => $data['processed_order'], 'icon' => 'fe-loader', 'tone' => 'amber'],
        ['label' => 'Cancelled Orders', 'status' => 'cancel', 'value' => $data['cancel_order'], 'icon' => 'fe-x-circle', 'tone' => 'red'],
        ['label' => 'Completed Orders', 'status' => 'completed', 'value' => $data['completed_order'], 'icon' => 'fe-check-circle', 'tone' => 'blue'],
    ];
@endphp

<x-page-header title="Welcome back, {{ auth()->user()->firstname }}" subtitle="Here is what is happening with your distribution today.">
    <x-slot:actions>
        <button type="button" class="btn btn-secondary" id="version">
            <i class="fe-smartphone mr-1"></i> App version {{ $data['version']->android_version ?? '—' }}
        </button>
        <a class="btn btn-primary" href="{{ route('admin.files') }}">
            <i class="fe-upload-cloud mr-1"></i> File Import / Export
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row">
    @foreach ($stats as $stat)
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :tone="$stat['tone']"
                         :href="route('admin.view_order', $stat['status'])"
                         :percent="$pct($stat['value'])" hint="of {{ number_format($total) }} orders" />
        </div>
    @endforeach
</div>

<div class="row">
    <div class="col-xl-7">
        <x-panel title="Order statistics" subtitle="Share of all orders by current status">
            <x-slot:actions>
                <span class="dv-chip"><i class="fe-shopping-bag"></i> {{ number_format($total) }} total</span>
            </x-slot:actions>

            <div class="dv-split">
                @foreach ($stats as $stat)
                    @php
                        $colors = ['green' => '#16a34a', 'amber' => '#f59e0b', 'red' => '#dc2626', 'blue' => '#2563eb'];
                    @endphp
                    <div class="dv-split__row">
                        <span>{{ $stat['label'] }}</span>
                        <div class="dv-split__track"><i style="width: {{ $pct($stat['value']) }}%; background: {{ $colors[$stat['tone']] }}"></i></div>
                        <span>{{ $pct($stat['value']) }}%</span>
                    </div>
                @endforeach
            </div>

            <hr class="my-4">

            <div class="row">
                <div class="col-md-6">
                    <div class="dv-kv"><span>Booked by customers (awaiting)</span><strong>{{ number_format(count($data['all_orders'])) }}</strong></div>
                    <div class="dv-kv"><span>Processing</span><strong>{{ number_format($data['processed_order']) }}</strong></div>
                </div>
                <div class="col-md-6">
                    <div class="dv-kv"><span>Completed</span><strong>{{ number_format($data['completed_order']) }}</strong></div>
                    <div class="dv-kv"><span>Mobile app version</span><strong>{{ $data['version']->android_version ?? 'Not set' }}</strong></div>
                </div>
            </div>
        </x-panel>
    </div>

    <div class="col-xl-5">
        <x-panel title="New customer orders" subtitle="Booked directly by customers from the app" :flush="true">
            <x-slot:actions>
                <a href="{{ route('admin.view_order', 'booked') }}" class="btn btn-sm btn-secondary">View all</a>
            </x-slot:actions>

            <div class="dv-scroll" style="max-height: 420px; overflow-y: auto;">
                @php $shown = 0; @endphp
                <ul class="dv-list">
                    @foreach ($data['all_orders'] as $all_orders)
                        @if (!empty($all_orders->order_detail[0]))
                            @php $shown++; $cust = $all_orders->customer; @endphp
                            <li>
                                <span class="dv-list__avatar">{{ mb_strtoupper(mb_substr($cust->customer_name ?? '?', 0, 2)) }}</span>
                                <div class="dv-list__body">
                                    <strong>{{ $cust->customer_name ?? '—' }}</strong>
                                    <small>
                                        {{ optional($cust->town)->town ?? '—' }}
                                        · {{ !empty($cust->ph_num) ? $cust->ph_num : '--' }}
                                        · {{ \CommonHelpers::date_time_full($all_orders->created_at) }}
                                    </small>
                                </div>
                                <button type="button" class="btn btn-sm btn-secondary model_btn" data-toggle="modal" data-target=".bs-example-modal-lg" data-id="{{ $all_orders->hashid }}">
                                    View
                                </button>
                            </li>
                        @endif
                    @endforeach
                </ul>
                @if ($shown === 0)
                    <x-empty-state title="No new orders" icon="fe-inbox">Customer orders booked from the app will appear here.</x-empty-state>
                @endif
            </div>
        </x-panel>
    </div>
</div>

<!-- Order details modal (filled by AJAX) -->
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

<!-- App version modal -->
<div class="modal fade" id="version_modal" tabindex="-1" role="dialog" aria-labelledby="versionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.android_version.update') }}" method="POST" class="ajaxForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="versionModalLabel">Mobile app version</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">Users on an older Android build are asked to update.</p>
                    <div class="form-group mb-0">
                        <label for="android_version">Android version</label>
                        <input type="number" class="form-control" id="android_version" name="android_version" step="any" value="{{ $data['version']->android_version ?? '' }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="version_id" value="{{ $data['version']->hashid ?? '' }}">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">{{ isset($data['version']->id) ? 'Update' : 'Add' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('page-scripts')
<script type="text/javascript">
    $(document).on('click', '.model_btn', function () {
        var id = $(this).data("id");
        $("#item_data").html('');
        $('#loader').show();
        $.ajax({
            url: "{{ route('admin.order.details') }}",
            method: 'post',
            data: { 'id': id, "_token": "{{ csrf_token() }}" },
            success: function (result) {
                var items = JSON.parse(result);
                var _html = '';
                $(items.items).each(function (index, item) {
                    var name = item.products ? item.products.product_name : '—';
                    _html += '<tr><td>' + $('<div>').text(name).html() + '</td><td>' + item.item_price + '</td><td>' + item.qty + '</td><td>' + item.subtotal + '</td><td>' + (item.batch_code || '—') + '</td><td>' + (item.expiry_date || '—') + '</td></tr>';
                });
                if (!_html) {
                    _html = '<tr><td colspan="6" class="text-center text-muted py-4">No items on this order.</td></tr>';
                }
                $('#loader').hide();
                $("#item_data").html(_html);
            },
            error: function () {
                $('#loader').hide();
                $("#item_data").html('<tr><td colspan="6" class="text-center text-danger py-4">Could not load the order details.</td></tr>');
            }
        });
    });

    $('#version').on('click', function () {
        $('#version_modal').modal('show');
    });
</script>
@endsection
