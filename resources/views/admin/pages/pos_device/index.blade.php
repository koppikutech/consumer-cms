@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create POS Device'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.pos_devices.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            POS Device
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
                <strong>POS Devices</strong>
            </h2>
        </div>
        <div class="alert alert-info alert-dismissable pos_device-empty {{$pos_devices->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No POS Devices found.
        </div>
        <div class="table-responsive {{$pos_devices->count() == 0 ? 'johnCena' : '' }}">
            <table id="pos_devices-table" class="table table-bordered table-striped table-vcenter">
                <thead>
                <tr role="row">
                    <th class="text-center">
                        ID
                    </th>
                    <th class="text-center">
                        Device Code
                    </th>
                    <th class="text-left">
                        Description
                    </th>
                    <th class="text-left">
                        Location
                    </th>
                    <th class="text-center">
                        Date Created
                    </th>
                    <th class="text-center">
                        Action
                    </th>
                </tr>
                </thead>
                <tbody>
                @foreach($pos_devices as $pos_device)
                    <tr data-pos_device-id="{{$pos_device->id}}">
                        <td class="text-center"><strong>{{ $pos_device->id }}</strong></td>
                        <td class="text-center"><strong>{{ $pos_device->device_code }}</strong></td>
                        <td class="text-center"><strong>{{ $pos_device->description }}</strong></td>
                        <td class="text-center"><strong>{{ $pos_device->location->name }}</strong></td>
                        <td class="text-center">{{ $pos_device->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read POS Device'))
                                    <a href="{{ route('admin.pos_devices.show', $pos_device->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update POS Device'))
                                    <a href="{{ route('admin.pos_devices.edit', $pos_device->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete POS Device'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       title=""
                                       class="btn btn-xs btn-danger delete-pos_device-btn"
                                       data-original-title="Delete"
                                       data-pos_device-id="{{ $pos_device->id }}"
                                       data-pos_device-route="{{ route('admin.pos_devices.delete', $pos_device->id) }}">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pos_devices.js') }}"></script>
@endpush