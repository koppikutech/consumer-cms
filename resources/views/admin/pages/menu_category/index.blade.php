@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Menu Category'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.menu_categories.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong>
                    Menu Category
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
            <strong>Menu Categories</strong>
        </h2>
    </div>

    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.menu_categories.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('menu_set_location') }}"
                            data-url="{{ thSortUrl('menu_set_location') }}">Location</th>
                        <th class="text-center clickable-sort {{ thSortClass('menu_set_name') }}"
                            data-url="{{ thSortUrl('menu_set_name') }}">Set</th>
                        <th class="text-left clickable-sort {{ thSortClass('title') }}"
                            data-url="{{ thSortUrl('title') }}">Title</th>
                        <th class="text-left clickable-sort {{ thSortClass('status') }}"
                            data-url="{{ thSortUrl('status') }}">Status</th>
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menu_categories as $menu_category)
                    <tr data-menu_category-id="{{$menu_category->id}}">
                        <td class="text-center"><strong>{{ $menu_category->id }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_category->menuSet->location->name }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_category->menuSet->name }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_category->title }}</strong></td>
                        <td class="text-center">
                            <strong>{{ $menu_category->status == 'A' ? 'Available' : 'Unavailable' }}</strong>
                        </td>
                        <td class="text-center">{{ $menu_category->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Menu Category'))
                                    <a href="{{ route('admin.menu_categories.show', $menu_category->id) }}"
                                data-toggle="tooltip"
                                title=""
                                class="btn btn-default"
                                data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Menu Category'))
                                <a href="{{ route('admin.menu_categories.edit', $menu_category->id) }}"
                                    data-toggle="tooltip" title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Menu Category'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-menu_category-btn" data-original-title="Delete"
                                    data-menu_category-id="{{ $menu_category->id }}"
                                    data-menu_category-route="{{ route('admin.menu_categories.delete', $menu_category->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($menu_categories->count() == 0)
                    <tr>
                        <td colspan="7">No Menu Categories found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $menu_categories, 'hasPage' => $perPage])
            
        </div>


    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/menu_categories.js') }}"></script>
@endpush