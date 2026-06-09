@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Menu Item'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.menu_items.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong>
                    Menu Item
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
@endif
<div class="block full">
    <div class="block-title">
        <h2>
            <i class="fa fa-newspaper-o sidebar-nav-icon"></i>
            <strong>Menu Items</strong>
        </h2>
    </div>
    <!-- <div class="alert alert-info alert-dismissable menu_item-empty {{$menu_items->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No Menu Items found.
        </div> -->
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.menu_items.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('menu_set_name') }}"
                            data-url="{{ thSortUrl('menu_set_name') }}">Menu Set</th>
                        <th class="text-left clickable-sort {{ thSortClass('product_name') }}"
                            data-url="{{ thSortUrl('product_name') }}">Product</th>
                        <th class="text-left clickable-sort {{ thSortClass('status') }}"
                            data-url="{{ thSortUrl('status') }}">Status</th>
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menu_items as $menu_item)
                    <tr data-menu_item-id="{{$menu_item->id}}">
                        <td class="text-center"><strong>{{ $menu_item->id }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_item->menuSet->name }} -
                                {{ $menu_item->menuSet->location->name }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_item->productItem->name }}</strong></td>
                        <td class="text-center">
                            <strong>{{ $menu_item->status == 'A' ? 'Available' : 'Unavailable' }}</strong></td>
                        <td class="text-center">{{ $menu_item->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Menu Item'))
                                    <a href="{{ route('admin.menu_items.show', $menu_item->id) }}"
                                data-toggle="tooltip"
                                title=""
                                class="btn btn-default"
                                data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Menu Item'))
                                <a href="{{ route('admin.menu_items.edit', $menu_item->id) }}" data-toggle="tooltip"
                                    title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Menu Item'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-menu_item-btn" data-original-title="Delete"
                                    data-menu_item-id="{{ $menu_item->id }}"
                                    data-menu_item-route="{{ route('admin.menu_items.delete', $menu_item->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($menu_items->count() == 0)
                    <tr>
                        <td colspan="6">No Menu Items found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $menu_items, 'hasPage' => '$perPage'])
        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/menu_items.js') }}"></script>
@endpush