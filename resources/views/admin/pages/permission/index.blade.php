@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Permission'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.permissions.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light"><strong>Add New</strong> Permission</h4>
            </div>
            <div class="widget-extra-full"><span class="h2 text-primary animation-expandOpen"><i
                        class="fa fa-plus"></i></span></div>
        </a>
    </div>
</div>
@endif
<div class="block full">
    <div class="block-title">
        <h2><i class="fa fa-users sidebar-nav-icon"></i>&nbsp;<strong>Permissions</strong></h2>
    </div>
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.permissions.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-left clickable-sort {{ thSortClass('permissionGroup') }}"
                            data-url="{{ thSortUrl('permissionGroup') }}">Permission Group</th>
                        <th class="text-left clickable-sort {{ thSortClass('name') }}"
                            data-url="{{ thSortUrl('name') }}">Name</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permissions as $permission)
                    <tr data-permission-template-id="{{$permission->id}}">
                        <td class="text-center"><strong>{{ $permission->id }}</strong></td>
                        <td class="text-left">{{ $permission->permissionGroup->name }}</td>
                        <td class="text-left">{{ $permission->name }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                @if (auth()->user()->can('Update Permission'))
                                <a href="{{ route('admin.permissions.edit', $permission->id) }}" data-toggle="tooltip"
                                    title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Permission'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-permission-btn" data-original-title="Delete"
                                    data-permission-id="{{ $permission->id }}"
                                    data-permission-route="{{ route('admin.permissions.delete', $permission->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($permissions->count() == 0)
                    <tr>
                        <td colspan="4">No permissions found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $permissions, 'hasPage' => '$perPage'])
        </div>
    </div>
    @endsection

    @push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <!-- <script type="text/javascript" src="{{ asset('public/js/libraries/permissions.js') }}"></script> -->
    @endpush