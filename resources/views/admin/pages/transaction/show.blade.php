@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.transactions.index') }}">Transactions</a></li>
        <li><span href="javascript:void(0)">View Transaction</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>Order #{{ $order->zeoniq_ref_id ?? 'N/A' }}</h1>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="block block-alt-noborder">
                <div class="row">
                    <div class="col-md-6">
                        <h4>Customer Information</h4>
                        <table class="table table-bordered">
                            <tr>
                                <th>Name</th>
                                <td>{{ $order->customer_name }}</td>
                            </tr>
                            <tr>
                                <th>Mobile</th>
                                <td>{{ $order->customer_mobile }}</td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td>{{ $order->customer_email }}</td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td>
                                    {{ $order->customer_address1 }}<br>
                                    {{ $order->customer_address2 }}<br>
                                    {{ $order->customer_city }} {{ $order->customer_postal }}
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h4>Order Information</h4>
                        <table class="table table-bordered">
                            <tr>
                                <th>Location</th>
                                <td>{{ $order->loc_code }}</td>
                            </tr>
                            <tr>
                                <th>Koppiku Reference</th>
                                <td>{{ $order->order_ref_id ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Payment Reference</th>
                                <td>{{ $order->razorpay_ref_id ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Order Type</th>
                                <td>{{ $order->order_type_name }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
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
                            </tr>
                            <tr>
                                <th>Order Time</th>
                                <td>{{ $order->order_time->format('M d, Y - h:i A') }}</td>
                            </tr>
                            <tr>
                                <th>Request Time</th>
                                <td>{{ $order->req_time->format('M d, Y - h:i A') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <h4>Order Items</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-right">Unit Price</th>
                                <th class="text-right">Net Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->line_desc }}</strong>
                                        @if($item->modifiers)
                                            <br>
                                            @foreach($item->modifiers as $modifier)
                                                <small class="text-muted">+ {{ $modifier['modifier_title'] }} ({{ number_format($modifier['price'], 2) }})</small><br>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $item->quantity }}</td>
                                    <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-right">{{ number_format($item->net_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-right">Subtotal</th>
                                <td class="text-right">{{ number_format($order->subtotal, 2) }}</td>
                            </tr>
                            @if($order->delivery_amount > 0)
                                <tr>
                                    <th colspan="3" class="text-right">Delivery Fee</th>
                                    <td class="text-right">{{ number_format($order->delivery_amount, 2) }}</td>
                                </tr>
                            @endif
                            @if($order->adjustment_amount != 0)
                                <tr>
                                    <th colspan="3" class="text-right">Adjustments</th>
                                    <td class="text-right">{{ number_format($order->adjustment_amount, 2) }}</td>
                                </tr>
                            @endif
                            @if($order->tax_amount != 0)
                                <tr>
                                    <th colspan="3" class="text-right">Tax</th>
                                    <td class="text-right">{{ number_format($order->tax_amount, 2) }}</td>
                                </tr>
                            @endif
                            
                                        @php
                $voucherRedemptions = \App\Models\ZQVoucherRedemption::where('order_id', $order->id)
                    ->orderBy('id', 'asc')
                    ->get();
                    
                // Get cart records from affected_items cart_id
                $cartRecords = collect();
                foreach($voucherRedemptions as $redemption) {
                    $affectedItems = $redemption->affected_items ?? [];
                    if (is_string($affectedItems)) {
                        $decoded = json_decode($affectedItems, true);
                        $affectedItems = is_array($decoded) ? $decoded : [];
                    }
                    
                    // Extract cart_ids from affected items and fetch cart records
                    foreach($affectedItems as $item) {
                        if(isset($item['cart_id'])) {
                            $cart = \App\Models\Cart::withTrashed()->find($item['cart_id']);
                            if($cart) {
                                $cartRecords->put($item['cart_id'], $cart);
                            }
                        }
                    }
                }
            @endphp

                            @if($voucherRedemptions->isNotEmpty())
                                @php
                                    $totalDiscountsCents = $voucherRedemptions->sum('applied_discount');
                                    $derivedOriginalTotal = ($order->total_amount) + ($totalDiscountsCents / 100);
                                    
                                    // Collect all unique affected cart items from all voucher redemptions
                                    $allAffectedCartIds = collect();
                                    foreach($voucherRedemptions as $redemption) {
                                        $affectedItems = $redemption->affected_items ?? [];
                                        if (is_string($affectedItems)) {
                                            $decoded = json_decode($affectedItems, true);
                                            $affectedItems = is_array($decoded) ? $decoded : [];
                                        }
                                        foreach($affectedItems as $item) {
                                            if(isset($item['cart_id'])) {
                                                $allAffectedCartIds->push($item['cart_id']);
                                            }
                                        }
                                    }
                                    $allAffectedCartIds = $allAffectedCartIds->unique();
                                    
                                    // Normalizer: treat values >= 1000 as cents, otherwise RM
                                    $toRm = function ($val) {
                                        if ($val === null || $val === '') return 0;
                                        $n = is_numeric($val) ? (float)$val : 0;
                                        return ($n >= 1000) ? ($n / 100) : $n;
                                    };
                                @endphp
                                <tr>
                                    <th colspan="3" class="text-right">Original Total</th>
                                    <td class="text-right">{{ number_format($derivedOriginalTotal, 2) }}</td>
                                </tr>
                                
                                @if($allAffectedCartIds->isNotEmpty())
                                    <tr>
                                        <td colspan="4" class="p-0">
                                            <table class="table table-bordered" style="margin:0">
                                                <thead>
                                                    <tr>
                                                        <th style="width:40%">Cart Item</th>
                                                        <th class="text-center" style="width:10%">Qty</th>
                                                        <th class="text-right" style="width:15%">Item Discount</th>
                                                        <th class="text-right" style="width:15%">Trans. Discount</th>
                                                        <th class="text-right" style="width:20%">Final Price</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                @foreach($allAffectedCartIds as $cartId)
                                                    @php
                                                        $cart = $cartRecords->get($cartId);
                                                    @endphp
                                                    @if($cart)
                                                        <tr>
                                                            <td>
                                                                {{ $cart->item_title }}
                                                                <br>
                                                                <small class="text-muted">Cart ID: {{ $cart->id }}</small>
                                                                @if($cart->discount_code)
                                                                    <br><small class="text-info">Trans: {{ $cart->discount_code }}</small>
                                                                @endif
                                                                @if($cart->item_discount_code)
                                                                    <br><small class="text-warning">Item: {{ $cart->item_discount_code }}</small>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">{{ $cart->quantity }}</td>
                                                            <td class="text-right text-danger">
                                                                @if($cart->item_discount_amount > 0)
                                                                    - {{ number_format($cart->item_discount_amount, 2) }}
                                                                    @if($cart->item_discount_code)
                                                                        <br><small class="text-info">{{ $cart->item_discount_code }}</small>
                                                                        @if($cart->item_voucher)
                                                                            <br><small class="text-muted">
                                                                                @switch($cart->item_voucher->disc_method)
                                                                                    @case('P') Percentage ({{ $cart->item_voucher->discount_value ?? 0 }}%) @break
                                                                                    @case('V') Fixed Value (-{{ number_format($cart->item_voucher->discount_value ?? 0, 2) }} RM) @break
                                                                                    @case('N') Net Price ({{ number_format($cart->item_voucher->discount_value ?? 0, 2) }} RM) @break
                                                                                    @case('Q') Value per Qty (-{{ number_format($cart->item_voucher->discount_value ?? 0, 2) }} RM each) @break
                                                                                    @case('F') Free Item @break
                                                                                    @case('U') Free Upsize @break
                                                                                    @default {{ ucfirst($cart->item_voucher->discount_type ?? 'Discount') }}
                                                                                @endswitch
                                                                            </small>
                                                                        @endif
                                                                    @endif
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td class="text-right text-danger">
                                                                @if($cart->discount_amount > 0)
                                                                    - {{ number_format($cart->discount_amount, 2) }}
                                                                    @if($cart->discount_code)
                                                                        <br><small class="text-info">{{ $cart->discount_code }}</small>
                                                                        @if($cart->voucher)
                                                                            <br><small class="text-muted">
                                                                                @switch($cart->voucher->disc_method)
                                                                                    @case('P') Percentage ({{ $cart->voucher->discount_value ?? 0 }}%) @break
                                                                                    @case('V') Fixed Value (-{{ number_format($cart->voucher->discount_value ?? 0, 2) }} RM) @break
                                                                                    @case('N') Net Price ({{ number_format($cart->voucher->discount_value ?? 0, 2) }} RM) @break
                                                                                    @case('Q') Value per Qty (-{{ number_format($cart->voucher->discount_value ?? 0, 2) }} RM each) @break
                                                                                    @case('F') Free Item @break
                                                                                    @case('U') Free Upsize @break
                                                                                    @default {{ ucfirst($cart->voucher->discount_type ?? 'Discount') }}
                                                                                @endswitch
                                                                            </small>
                                                                        @endif
                                                                    @endif
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td class="text-right">
                                                                {{ number_format($cart->total_price, 2) }}
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <th colspan="4" class="text-right">
                                                            Total Discount
                                                        </th>
                                                        <td class="text-right text-danger">
                                                            - {{ number_format($totalDiscountsCents / 100, 2) }}
                                                        </td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </td>
                                    </tr>
                                @endif
                            @endif
                            
                            <tr>
                                <th colspan="3" class="text-right">Total Amount</th>
                                <td class="text-right"><strong>{{ number_format($order->total_amount, 2) }}</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($order->remarks)
                    <h4>Remarks</h4>
                    <p>{{ $order->remarks }}</p>
                @endif

                <h4>Activity Log</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Status Change</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($order->activityLogs()->orderBy('created_at', 'desc')->get() as $log)
                                <tr>
                                    <td>{{ $log->created_at->format('M d, Y - h:i A') }}</td>
                                    <td>
                                        <span class="label label-{{ 
                                            match($log->previous_status) {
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
                                            {{ $log->previous_status }}
                                        </span>
                                        <i class="fa fa-arrow-right mx-2"></i>
                                        <span class="label label-{{ 
                                            match($log->new_status) {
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
                                            {{ $log->new_status }}
                                        </span>
                                    </td>
                                    <td>{{ $log->remarks ?? 'No remarks' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">No activity logs found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection