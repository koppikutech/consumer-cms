@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Read Voucher Type'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.z_voucher_types.sync') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Sync</strong>
                            Voucher Types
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
                <strong>Voucher Types</strong>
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
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.z_voucher_types.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                <tr role="row">
                    <th class="text-center clickable-sort {{ thSortClass('VchTypCode') }}" data-url="{{ thSortUrl('VchTypCode') }}">
                    Code</th>
                    <th class="text-left clickable-sort {{ thSortClass('VchTypDesc') }}"
                        data-url="{{ thSortUrl('VchTypDesc') }}">Description</th>
                    <th class="text-left clickable-sort {{ thSortClass('ApplyMethod') }}"
                        data-url="{{ thSortUrl('ApplyMethod') }}">Apply Method</th>
                    <th class="text-left clickable-sort {{ thSortClass('ValueType') }}"
                        data-url="{{ thSortUrl('ValueType') }}">Value Type</th>
                    <th class="text-left clickable-sort {{ thSortClass('DefVchValue') }}"
                        data-url="{{ thSortUrl('DefVchValue') }}">Default Value</th>  
                    <th class="text-left clickable-sort {{ thSortClass('CreatedDate') }}"
                        data-url="{{ thSortUrl('CreatedDate') }}">Created Date</th>    
                    <th class="text-left clickable-sort {{ thSortClass('LastRevDate') }}"
                        data-url="{{ thSortUrl('LastRevDate') }}">Last Rev Date</th>   
                </tr>
                </thead>
                <tbody>
                @foreach($voucherTypes as $type)
                    <tr data-voucher-type-code="{{$type->VchTypCode}}">
                        <td class="text-center"><strong>{{ $type->VchTypCode }}</strong></td>
                        <td class="text-left">{{ $type->VchTypDesc }}</td>
                        <td class="text-center">{{ $type->ApplyMethod }}</td>
                        <td class="text-center">{{ $type->ValueType }}</td>
                        <td class="text-center">{{ $type->DefVchValue }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($type->CreatedDate)->format('Y-m-d H:i:s') }}</td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($type->LastRevDate)->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @endforeach
                @if ($voucherTypes->count() == 0)
                    <tr>
                        <td colspan="7">No Vocuher Types found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $voucherTypes, 'hasPage' => $perPage])
            
        </div>

        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/voucher_types.js') }}"></script>
@endpush 