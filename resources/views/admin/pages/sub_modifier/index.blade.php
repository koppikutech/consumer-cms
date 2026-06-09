@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Sub Modifier'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.sub_modifiers.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong>
                    Sub Modifier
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
            <strong>Sub Modifiers</strong>
        </h2>
    </div>
    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.sub_modifiers.index'])
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer ">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('subModifier') }}"
                            data-url="{{ thSortUrl('subModifier') }}">Sub Modifier Group</th>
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
                    @foreach($sub_modifiers as $sub_modifier)
                    <tr data-sub_modifier-id="{{$sub_modifier->id}}">
                        <td class="text-center"><strong>{{ $sub_modifier->id }}</strong></td>
                        <td class="text-center">
                            <strong>{{ getSubModifierGroup($sub_modifier->submodifier_group_id)->name }}</strong></td>
                        <td class="text-center"><strong>{{ $sub_modifier->name }}</strong></td>
                        <td class="text-center">
                            <strong>{{ $sub_modifier->status == 'A' ? 'Available' : 'Unavailable' }}</strong></td>
                        <td class="text-center">{{ $sub_modifier->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Sub Modifier'))
                                    <a href="{{ route('admin.sub_modifiers.show', $sub_modifier->id) }}"
                                data-toggle="tooltip"
                                title=""
                                class="btn btn-default"
                                data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Sub Modifier'))
                                <a href="{{ route('admin.sub_modifiers.edit', $sub_modifier->id) }}"
                                    data-toggle="tooltip" title="" class="btn btn-default" data-original-title="Edit"><i
                                        class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Sub Modifier'))
                                <a href="javascript:void(0)" data-toggle="tooltip" title=""
                                    class="btn btn-xs btn-danger delete-sub_modifier-btn" data-original-title="Delete"
                                    data-sub_modifier-id="{{ $sub_modifier->id }}"
                                    data-sub_modifier-route="{{ route('admin.sub_modifiers.delete', $sub_modifier->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($sub_modifiers->count() == 0)
                    <tr>
                        <td colspan="6">No Sub Modifiers found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $sub_modifiers, 'hasPage' => '$perPage'])
        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/sub_modifiers.js') }}"></script>
@endpush