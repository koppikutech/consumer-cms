@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.advocadovouchers.index') }}">AdvocadoVouchers</a></li>
        <li><span href="javascript:void(0)">View AdvocadoVouchers</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $advocadovouchers->name }}</h1>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong>Campaign ID: {{ $advocadovouchers->campaign_id }} </strong>
                    </h3>
                </article>
                {{-- list all the datas here --}}
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Campaign ID</td>
                                <td>{{ $advocadovouchers->campaign_id }}</td>
                            </tr>
                            <tr>
                                <td>Item Name</td>
                                <td>{{ $advocadovouchers->item_name }}</td>
                            </tr>
                            <tr>
                                <td>Item Price</td>
                                <td>{{ $advocadovouchers->item_price ? number_format($advocadovouchers->item_price, 2) : '-' }}</td>
                            </tr>
                            <tr>
                                <td>Voucher Type</td>
                                <td>{{ $advocadovouchers->voucher_type }}</td>
                            </tr>
                            <tr>
                                <td>Voucher Value</td>
                                <td>{{ $advocadovouchers->voucher_value ? number_format($advocadovouchers->voucher_value, 2) : '-' }}</td>
                            </tr>
                            <tr>
                                <td>Type</td>
                                <td>{{ $advocadovouchers->type }}</td>
                            </tr>
                            <tr>
                                <td>Name</td>
                                <td>{{ $advocadovouchers->name }}</td>
                            </tr>
                            <tr>
                                <td>Description</td>
                                <td>{{ $advocadovouchers->description }}</td>
                            </tr>
                            <tr>
                                <td>Start Date</td>
                                <td>{{ $advocadovouchers->start_date ? $advocadovouchers->start_date->format('Y-m-d H:i:s') : '-' }}</td>
                            </tr>
                            <tr>
                                <td>End Date</td>
                                <td>{{ $advocadovouchers->end_date ? $advocadovouchers->end_date->format('Y-m-d H:i:s') : '-' }}</td>
                            </tr>
                            <tr>
                                <td>Days to Expire</td>
                                <td>{{ $advocadovouchers->days_to_expire ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Expiry Date</td>
                                <td>{{ $advocadovouchers->expiry_date ? $advocadovouchers->expiry_date->format('Y-m-d H:i:s') : '-' }}</td>
                            </tr>
                            <tr>
                                <td>Currency</td>
                                <td>{{ strtoupper($advocadovouchers->currency ?? '-') }}</td>
                            </tr>
                            <tr>
                                <td>Authentication</td>
                                <td>{{ $advocadovouchers->authentication }}</td>
                            </tr>
                            <tr>
                                <td>User Claim Limit</td>
                                <td>{{ $advocadovouchers->user_claim_limit ?? 'Unlimited' }}</td>
                            </tr>
                            <tr>
                                <td>Category</td>
                                <td>{{ $advocadovouchers->category }}</td>
                            </tr>
                            <tr>
                                <td>Enabled Outlets</td>
                                <td>
                                    @if($advocadovouchers->enabled_outlets)
                                        <ul class="list-unstyled">
                                            @foreach($advocadovouchers->enabled_outlets as $outlet)
                                                <li><h5><strong>{{ $outlet['outletName'] }}</strong> <small>({{ $outlet['outletId'] }})</small></h5></li>
                                            @endforeach
                                        </ul>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Top Up</td>
                                <td>
                                    @if($advocadovouchers->top_up)
                                        <ul class="list-unstyled">
                                            @foreach($advocadovouchers->top_up as $topUp)
                                                <li>ID: {{ $topUp['id'] }}<br>Price: {{ $topUp['price'] }}<br>Earned Vouchers: {{ $topUp['earnedVoucher'] }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>SKU Mapping</td>
                                <td>
                                    @if($advocadovouchers->ext_sku_mapping)
                                        <ul class="list-unstyled">
                                            <li>
                                            @foreach($advocadovouchers->ext_sku_mapping as $sku)
                                                {{ $sku['itemSku'] }}@unless($loop->last), @endunless
                                            @endforeach
                                            </li>
                                        </ul>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Product Category</td>
                                <td>
                                    @if($advocadovouchers->ext_product_category)
                                        Level: {{ $advocadovouchers->ext_product_category['level'] ?: '-' }}<br>
                                        Category: {{ $advocadovouchers->ext_product_category['category'] ?: '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Created At</td>
                                <td>{{ $advocadovouchers->created_at->format('Y-m-d H:i:s') }}</td>
                            </tr>
                            <tr>
                                <td>Updated At</td>
                                <td>{{ $advocadovouchers->updated_at->format('Y-m-d H:i:s') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/advocadovouchers.js') }}"></script>
@endpush