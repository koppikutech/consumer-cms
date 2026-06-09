@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Modifier Group'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.modifier_groups.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong>
                    Modifier Group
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
            <strong>Modifier Groups</strong>
        </h2>
    </div>
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.modifier_groups.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('product') }}"
                            data-url="{{ thSortUrl('product') }}">Product</th>
                        <th class="text-left clickable-sort {{ thSortClass('name') }}"
                            data-url="{{ thSortUrl('name') }}">Name</th>
                        <th class="text-left clickable-sort {{ thSortClass('status') }}"
                            data-url="{{ thSortUrl('status') }}">Status</th>
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modifier_groups as $modifier_group)
                    <tr data-modifier_group-id="{{$modifier_group->id}}">
                        <td class="text-center"><strong>{{ $modifier_group->id }}</strong></td>
                        <td class="text-center"><strong>{{ $modifier_group->menuItem->productItem->name }}</strong></td>
                        <td class="text-center"><strong>{{ $modifier_group->name }}</strong></td>
                        <td class="text-center">
                            <strong>{{ $modifier_group->status == 'A' ? 'Available' : 'Unavailable' }}</strong></td>
                        <td class="text-center">{{ $modifier_group->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Modifier Group'))
                                    <a href="{{ route('admin.modifier_groups.show', $modifier_group->id) }}"
                                data-toggle="tooltip"
                                title=""
                                class="btn btn-default"
                                data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Modifier Group'))
                                <a href="{{ route('admin.modifier_groups.edit', $modifier_group->id) }}"
                                    data-toggle="tooltip" title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Modifier Group'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-modifier_group-btn" data-original-title="Delete"
                                    data-modifier_group-id="{{ $modifier_group->id }}"
                                    data-modifier_group-route="{{ route('admin.modifier_groups.delete', $modifier_group->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($modifier_groups->count() == 0)
                    <tr>
                        <td colspan="7">No Modifier Groups found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $modifier_groups, 'hasPage' => '$perPage'])
        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/modifier_groups.js') }}"></script>
@endpush