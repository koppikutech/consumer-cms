@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Read Discount'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.z_discounts.sync') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Sync</strong>
                            Discounts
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
                <i class="fa fa-percent sidebar-nav-icon"></i>
                <strong>Discounts</strong>
            </h2>
        </div>
        @if(session('success'))
            <div class="alert alert-success alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ session('error') }}</p>
            </div>
        @endif
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.z_discounts.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                <tr role="row">
                <th class="text-center clickable-sort {{ thSortClass('disc_code') }}" data-url="{{ thSortUrl('disc_code') }}">
                    Code</th>
                    <th class="text-left clickable-sort {{ thSortClass('disc_desc') }}"
                        data-url="{{ thSortUrl('disc_desc') }}">Description</th>
                    <th class="text-left clickable-sort {{ thSortClass('disc_short_desc') }}"
                        data-url="{{ thSortUrl('disc_short_desc') }}">Short Description</th>
                    <th class="text-left clickable-sort {{ thSortClass('source_flag') }}"
                        data-url="{{ thSortUrl('source_flag') }}">Source Flag</th>
                    <th class="text-left clickable-sort {{ thSortClass('apply_method') }}"
                        data-url="{{ thSortUrl('apply_method') }}">Apply Method</th>  
                    <th class="text-left clickable-sort {{ thSortClass('disc_method') }}"
                        data-url="{{ thSortUrl('disc_method') }}">Disc Method</th> 
                    <th class="text-left clickable-sort {{ thSortClass('base_flag') }}"
                        data-url="{{ thSortUrl('base_flag') }}">Base Flag</th>
                    <th class="text-left clickable-sort {{ thSortClass('open_flag') }}"
                        data-url="{{ thSortUrl('open_flag') }}">Open Flag</th>
                    <th class="text-left clickable-sort {{ thSortClass('member_flag') }}"
                        data-url="{{ thSortUrl('member_flag') }}">Member Flag</th>
                    <th class="text-left clickable-sort {{ thSortClass('inactive_flag') }}"
                        data-url="{{ thSortUrl('inactive_flag') }}">Inactive Flag</th>
                    <th class="text-left clickable-sort {{ thSortClass('created_date') }}"
                        data-url="{{ thSortUrl('created_date') }}">Created Date</th>
                    <th class="text-left clickable-sort {{ thSortClass('last_rev_date') }}"
                        data-url="{{ thSortUrl('last_rev_date') }}">Last Rev Date</th>
                </tr>
                </thead>
                <tbody>
                @foreach($discounts as $discount)
                    <tr data-discount-code="{{$discount->disc_code}}">
                        <td class="text-center"><strong>{{ $discount->disc_code }}</strong></td>
                        <td class="text-left">{{ $discount->disc_desc }}</td>
                        <td class="text-left">{{ $discount->disc_short_desc }}</td>
                        <td class="text-center">
                            @if($discount->source_flag == 0)
                                Discount
                            @elseif($discount->source_flag == 1)
                                Promotion
                            @else
                                {{ $discount->source_flag }}
                            @endif
                        </td>
                        <td class="text-center">
                            @if($discount->apply_method == 'I')
                                Item
                            @elseif($discount->apply_method == 'T')
                                Transaction
                            @else
                                {{ $discount->apply_method }}
                            @endif
                        </td>
                        <td class="text-center">
                            @if($discount->disc_method == 'P')
                                Percentage
                            @elseif($discount->disc_method == 'V')
                                Value
                            @elseif($discount->disc_method == 'N')
                                Net price per qty
                            @elseif($discount->disc_method == 'Q')
                                Value per qty
                            @else
                                {{ $discount->disc_method }}
                            @endif
                        </td>
                        <td class="text-center">
                            @if($discount->base_flag == 'N')
                                Net
                            @elseif($discount->base_flag == 'G')
                                Gross
                            @else
                                {{ $discount->base_flag }}
                            @endif
                        </td>
                        <td class="text-center">{{ $discount->open_flag ? 'Yes' : 'No' }}</td>
                        <td class="text-center">
                            @if($discount->member_flag == 0)
                                All
                            @elseif($discount->member_flag == 1)
                                Members only
                            @elseif($discount->member_flag == 2)
                                Non-members only
                            @else
                                {{ $discount->member_flag }}
                            @endif
                        </td>
                        <td class="text-center">{{ $discount->inactive_flag ? 'Yes' : 'No' }}</td>
                        <td class="text-center">{{ $discount->created_date ? \Carbon\Carbon::parse($discount->created_date)->format('Y-m-d H:i:s') : '' }}</td>
                        <td class="text-center">{{ $discount->last_rev_date ? \Carbon\Carbon::parse($discount->last_rev_date)->format('Y-m-d H:i:s') : '' }}</td>
                    </tr>
                @endforeach
                @if ($discounts->count() == 0)
                    <tr>
                        <td colspan="12">No Discounts found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $discounts, 'hasPage' => $perPage])
            
        </div>
        </div>
    </div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/z_discounts.js') }}"></script>
@endpush