@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Read Voucher'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.z_vouchers.sync') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Sync</strong>
                            Vouchers
                        </h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-primary animation-expandOpen">
                            <i class="fa fa-refresh"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    @endif
    <div class="block full">
        <div class="block-title">
            <h2>
                <i class="fa fa-ticket sidebar-nav-icon"></i>
                <strong>Vouchers</strong>
            </h2>
        </div>
        @if(Session::has('success'))
            <div class="alert alert-success alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ Session::get('success') }}</p>
            </div>
        @endif
        @if(Session::has('error'))
            <div class="alert alert-danger alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ Session::get('error') }}</p>
            </div>
        @endif
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.z_vouchers.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                <tr role="row">
                    <th class="text-center clickable-sort {{ thSortClass('VoucherNo') }}" data-url="{{ thSortUrl('VoucherNo') }}">
                    Voucher No</th>
                    <th class="text-left clickable-sort {{ thSortClass('VchTypCode') }}"
                        data-url="{{ thSortUrl('VchTypCode') }}">Type</th>
                    <th class="text-left clickable-sort {{ thSortClass('EffectiveDate') }}"
                        data-url="{{ thSortUrl('EffectiveDate') }}">Effective Date</th>
                    <th class="text-left clickable-sort {{ thSortClass('ExpiryDate') }}"
                        data-url="{{ thSortUrl('ExpiryDate') }}">Expiry Date</th>
                    <th class="text-left clickable-sort {{ thSortClass('VchValue') }}"
                        data-url="{{ thSortUrl('VchValue') }}">Value</th>  
                    <th class="text-left clickable-sort {{ thSortClass('StatusFlag') }}"
                        data-url="{{ thSortUrl('StatusFlag') }}">Status</th>    
                    <th class="text-left clickable-sort {{ thSortClass('CreatedDate') }}"
                        data-url="{{ thSortUrl('CreatedDate') }}">Created Date</th>   
                    <th class="text-left clickable-sort {{ thSortClass('LastRevDate') }}"
                        data-url="{{ thSortUrl('LastRevDate') }}">Last Rev Date</th> 
                </tr>
                </thead>
                <tbody>
                @foreach($vouchers as $voucher)
                    <tr data-voucher-no="{{$voucher->VoucherNo}}">
                        <td class="text-center"><strong>{{ $voucher->VoucherNo }}</strong></td>
                        <td class="text-center">{{ $voucher->VchTypCode }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($voucher->EffectiveDate)->format('Y-m-d') }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($voucher->ExpiryDate)->format('Y-m-d') }}</td>
                        <td class="text-center">{{ $voucher->VchValue }}</td>
                        <td class="text-center">{{ $voucher->StatusFlag }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($voucher->CreatedDate)->format('Y-m-d H:i:s') }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($voucher->LastRevDate)->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @endforeach
                @if ($vouchers->count() == 0)
                    <tr>
                        <td colspan="8">No Vouchers found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $vouchers, 'hasPage' => $perPage])
            
        </div>
        </div>
    </div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/vouchers.js') }}"></script>
@endpush 