@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create Sub Modifier Group'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.sub_modifier_groups.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            Sub Modifier Group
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
                <strong>Sub Modifier Groups</strong>
            </h2>
        </div>
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.sub_modifier_groups.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                <tr role="row">
                    <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                        ID</th>
                    <th class="text-left clickable-sort {{ thSortClass('name') }}"
                        data-url="{{ thSortUrl('name') }}">Name</th>
                    <th class="text-left clickable-sort {{ thSortClass('status') }}"
                        data-url="{{ thSortUrl('status') }}">Status</th>
                    <th class="text-center clickable-sort {{ thSortClass('modifierGroup') }}"
                        data-url="{{ thSortUrl('modifierGroup') }}">Modifier Group</th>
                    <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                        data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($sub_modifier_groups as $sub_modifier_group)
                    <tr data-sub_modifier_group-id="{{$sub_modifier_group->id}}">
                        <td class="text-center"><strong>{{ $sub_modifier_group->id }}</strong></td>
                        <td class="text-center"><strong>{{ $sub_modifier_group->name }}</strong></td>
                        <td class="text-center"><strong>{{ $sub_modifier_group->status == 'A' ? 'Available' : 'Unavailable' }}</strong></td>
                        <td class="text-center"><strong>{{ $sub_modifier_group->modifierGroup->name }}</strong></td>
                        <td class="text-center">{{ $sub_modifier_group->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Sub Modifier Group'))
                                    <a href="{{ route('admin.sub_modifier_groups.show', $sub_modifier_group->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Sub Modifier Group'))
                                    <a href="{{ route('admin.sub_modifier_groups.edit', $sub_modifier_group->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Sub Modifier Group'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       title=""
                                       class="btn btn-xs btn-danger delete-sub_modifier_group-btn"
                                       data-original-title="Delete"
                                       data-sub_modifier_group-id="{{ $sub_modifier_group->id }}"
                                       data-sub_modifier_group-route="{{ route('admin.sub_modifier_groups.delete', $sub_modifier_group->id) }}">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if ($sub_modifier_groups->count() == 0)
                    <tr>
                        <td colspan="6">No Sub Modifier Groups found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $sub_modifier_groups, 'hasPage' => '$perPage'])
        </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/sub_modifier_groups.js') }}"></script>
@endpush