@extends('admin.layouts.base')

@section('content')
    <div class="block full">
        <div class="block-title">
            <h2>
                <i class="fa fa-shopping-cart sidebar-nav-icon"></i>
                <strong>Transactions</strong>
            </h2>
        </div>
        {{-- Date Range Filter Form --}}
        <form method="GET" action="{{ route('admin.transactions.index') }}" class="form-inline mb-3" style="margin-bottom: 20px;">
            <div class="form-group" style="margin-right: 10px;">
                <label for="start_date" style="margin-right: 5px;">From:</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>

            <div class="form-group" style="margin-right: 10px;">
                <label for="end_date" style="margin-right: 5px;">To:</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa fa-search"></i> Filter
            </button>

            <a href="{{ route('transactions.exportOld', request()->only('start_date', 'end_date')) }}"
               class="btn btn-success" style="margin-left: 10px;">
                <i class="fa fa-download"></i> Old Export CSV
            </a>

            <a href="{{ route('transactions.export', request()->only('start_date', 'end_date')) }}"
               class="btn btn-success" style="margin-left: 10px;">
                <i class="fa fa-download"></i> Export CSV
            </a>
        </form>
        
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.transactions.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                    <tr role="row">
                        <th class="text-left clickable-sort {{ thSortClass('zeoniq_ref_id') }}" data-url="{{ thSortUrl('zeoniq_ref_id') }}">Order Ref</th>
                        <th class="text-left clickable-sort {{ thSortClass('loc_code') }}" data-url="{{ thSortUrl('loc_code') }}">Location</th>
                        <th class="text-left clickable-sort {{ thSortClass('customer_name') }}" data-url="{{ thSortUrl('customer_name') }}">Customer</th>
                        <th class="text-left clickable-sort {{ thSortClass('order_type_code') }}" data-url="{{ thSortUrl('order_type_code') }}">Type</th>  
                        <th class="text-left clickable-sort {{ thSortClass('status_flag') }}" data-url="{{ thSortUrl('status_flag') }}">Status</th> 
                        <th class="text-left clickable-sort {{ thSortClass('total_amount') }}" data-url="{{ thSortUrl('total_amount') }}">Total Amount</th>
                        <th class="text-left clickable-sort {{ thSortClass('order_time') }}" data-url="{{ thSortUrl('order_time') }}">Order Time</th>
                        <th class="text-left">Action</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($orders as $order)
                    <tr data-order-id="{{ $order->id }}">
                        <td class="text-center"><strong>{{ $order->zeoniq_ref_id ?? 'N/A' }}</strong></td>
                        <td class="text-center">{{ $order->loc_code }}</td>
                        <td class="text-center">{{ $order->customer_name }}<br>{{ $order->customer_mobile }}</td>
                        <td class="text-center">{{ 
                            match($order->order_type_code) {
                                '0' => 'Takeaway',
                                '1' => 'Dine In',
                                'P' => 'Pickup',
                                'D' => 'Delivery',
                                default => $order->order_type_code
                            }
                        }}</td>
                        <td class="text-center">
                            <span class="label label-{{ 
                                match($order->status_flag) {
                                    'Open' => 'info',
                                    'Redeemed' => 'primary',
                                    'Preparing' => 'warning',
                                    'PendingPickup' => 'info',
                                    'OrderCancelled' => 'danger',
                                    'Closed' => 'success',
                                    'Allocated' => 'primary',
                                    'Pickup' => 'warning',
                                    'CustomerCancelled' => 'danger',
                                    default => 'default'
                                }
                            }}">
                                {{ $order->status_flag }}
                            </span>
                        </td>
                        <td class="text-center">{{ number_format($order->total_amount, 2) }}</td>
                        <td class="text-center">{{ $order->order_time->format('M d, Y - h:i A') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                @if (auth()->user()->can('Read Transaction'))
                                    <a href="{{ route('admin.transactions.show', $order->id) }}"
                                       data-toggle="tooltip"
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if ($orders->count() == 0)
                    <tr>
                        <td colspan="12">No Orders found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $orders, 'hasPage' => $perPage])
            
        </div>
        </div>

        {{-- <div class="text-center">
            {{ $orders->withQueryString()->links() }}
        </div> --}}
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/transactions.js') }}"></script>
@endpush
