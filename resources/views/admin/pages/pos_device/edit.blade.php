@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.pos_devices.index') }}">POS Devices</a></li>
        <li><span href="javascript:void(0)">Edit POS Device</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.pos_devices.update', $pos_device->id) }}" id="edit-pos_device" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit POS Device "{{ $pos_device->device_code }}"</strong></h2>
                    </div>

                    <div class="form-group{{ $errors->has('device_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="device_code">Device Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="device_code" name="device_code"
                                value="{{ old('device_code', $pos_device->device_code) }}"
                                placeholder="Enter POS Device code...">
                            @if($errors->has('device_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('device_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="description">Description</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="description" name="description"
                                value="{{ old('description', $pos_device->description) }}"
                                placeholder="Enter POS Device description...">
                            @if($errors->has('description'))
                                <span class="help-block animation-slideDown">{{ $errors->first('description') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('location_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="location_id">Location</label>
                        <div class="col-md-9">
                            <select id="location_id" name="location_id" class="form-control">
                                <option value="">Select Location</option>
                                @foreach($locations ?? [] as $location)
                                    <option value="{{ $location->id }}" {{ old('location_id', $pos_device->location_id) == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('location_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('location_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>
                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active"
                                    value="1" {{ old('is_active', $pos_device->is_active) ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.pos_devices.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>

        </form>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pos_devices.js') }}"></script>
@endpush
