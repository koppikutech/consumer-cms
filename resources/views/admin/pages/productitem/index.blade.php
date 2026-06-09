@extends('admin.layouts.base')

@section('content')
    {{-- @if (auth()->user()->can('Create ProductItem'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.productitems.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            ProductItem
                        </h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-primary animation-expandOpen">
                            <i class="fa fa-plus"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    @endif --}}
    <div class="block full">
        <div class="block-title">
            <h2>
                <i class="fa fa-newspaper-o sidebar-nav-icon"></i>
                <strong>ProductItems</strong>
            </h2>
        </div>
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.productitems.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                <tr role="row">
                    <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                        ID</th>
                    <th class="text-left clickable-sort {{ thSortClass('name') }}"
                        data-url="{{ thSortUrl('name') }}">Name</th>
                    <th class="text-left clickable-sort {{ thSortClass('code') }}"
                        data-url="{{ thSortUrl('code') }}">Code</th>
                    <th class="text-left clickable-sort {{ thSortClass('description') }}"
                        data-url="{{ thSortUrl('description') }}">Description</th>
                    <th class="text-left clickable-sort {{ thSortClass('created_at') }}"
                        data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($productitems as $productitem)
                    <tr data-productitem-id="{{$productitem->id}}">
                        <td class="text-center"><strong>{{ $productitem->id }}</strong></td>
                        <td class="text-center"><strong>{{ $productitem->name }}</strong></td>
                        <td class="text-center"><strong>{{ $productitem->code }}</strong></td>
                        <td class="text-left">{!! str_limit(strip_tags($productitem->description), 50) !!}</td>
                        <td class="text-center">{{ $productitem->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read ProductItem'))
                                    <a href="{{ route('admin.productitems.show', $productitem->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update ProductItem'))
                                    <a href="{{ route('admin.productitems.edit', $productitem->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete ProductItem'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       title=""
                                       class="btn btn-xs btn-danger delete-productitem-btn"
                                       data-original-title="Delete"
                                       data-productitem-id="{{ $productitem->id }}"
                                       data-productitem-route="{{ route('admin.productitems.delete', $productitem->id) }}">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if ($productitems->count() == 0)
                    <tr>
                        <td colspan="6">No Product items found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $productitems, 'hasPage' => '$perPage'])
        </div>
    </div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/productitems.js') }}"></script>
@endpush