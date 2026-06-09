@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Menu Set'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.menu_sets.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong>
                    Menu Set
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
            <strong>Menu Sets</strong>
        </h2>
    </div>
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.menu_sets.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('location') }}"
                            data-url="{{ thSortUrl('location') }}">Location</th>
                        <th class="text-left clickable-sort {{ thSortClass('name') }}"
                            data-url="{{ thSortUrl('name') }}">Name</th>
                        <th class="text-left clickable-sort {{ thSortClass('description') }}"
                            data-url="{{ thSortUrl('description') }}">Description</th>
                        <th class="text-left clickable-sort {{ thSortClass('status') }}"
                            data-url="{{ thSortUrl('status') }}">Status</th>
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menu_sets as $menu_set)
                    <tr data-menu_set-id="{{$menu_set->id}}">
                        <td class="text-center"><strong>{{ $menu_set->id }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_set->location->name }}</strong></td>
                        <td class="text-center"><strong>{{ $menu_set->name }}</strong></td>
                        <td class="text-left">{!! str_limit(strip_tags($menu_set->description), 50) !!}</td>
                        <td class="text-center">
                            <strong>{{ $menu_set->status == 'A' ? 'Available' : 'Unavailable' }}</strong></td>
                        <td class="text-center">{{ $menu_set->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Menu Set'))
                                    <a href="{{ route('admin.menu_sets.show', $menu_set->id) }}"
                                data-toggle="tooltip"
                                title=""
                                class="btn btn-default"
                                data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Menu Set'))
                                <a href="{{ route('admin.menu_sets.edit', $menu_set->id) }}" data-toggle="tooltip"
                                    title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Menu Set'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-menu_set-btn" data-original-title="Delete"
                                    data-menu_set-id="{{ $menu_set->id }}"
                                    data-menu_set-route="{{ route('admin.menu_sets.delete', $menu_set->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($menu_sets->count() == 0)
                    <tr>
                        <td colspan="7">No Menu Sets found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $menu_sets, 'hasPage' => '$perPage'])
        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/menu_sets.js') }}"></script>
@endpush