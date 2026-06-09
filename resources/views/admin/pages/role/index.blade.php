@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Role'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.roles.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light"><strong>Add New</strong> Role</h4>
            </div>
            <div class="widget-extra-full"><span class="h2 text-primary animation-expandOpen"><i
                        class="fa fa-plus"></i></span></div>
        </a>
    </div>
</div>
@endif
<div class="block full">
    <div class="block-title">
        <h2><i class="fa fa-users sidebar-nav-icon"></i>&nbsp;<strong>Roles</strong></h2>
    </div>
    <div class="alert alert-info alert-dismissable role-empty {{$roles->count() == 0 ? '' : 'johnCena' }}">
        <i class="fa fa-info-circle"></i> No roles found.
    </div>
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.roles.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-left clickable-sort {{ thSortClass('name') }}"
                            data-url="{{ thSortUrl('name') }}">Name</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                    @if ($role->name != 'Guest')
                    <tr data-role-template-id="{{$role->id}}">
                        <td class="text-center"><strong>{{ $role->id }}</strong></td>
                        <td class="text-left">{{ $role->name }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                @if (auth()->user()->can('Update Role'))
                                <a href="{{ route('admin.roles.edit', $role->id) }}" data-toggle="tooltip" title=""
                                    class="btn btn-default" data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Role'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-role-btn" data-original-title="Delete"
                                    data-role-id="{{ $role->id }}"
                                    data-role-route="{{ route('admin.roles.delete', $role->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                    @endforeach
                    @if ($roles->count() == 0)
                    <tr>
                        <td colspan="4">No roles found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $roles, 'hasPage' => '$perPage'])
        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/roles.js') }}"></script>
@endpush