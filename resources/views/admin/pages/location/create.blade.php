@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.locations.index') }}">Locations</a></li>
        <li><span href="javascript:void(0)">Add New Location</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.locations.store') }}" id="create-location" class="form-horizontal" method="POST">
            @csrf
            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Add New Location</strong></h2>
                    </div>

                    <div class="form-group{{ $errors->has('loc_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="location_code">Location Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="location_code" name="loc_code" maxlength="25"
                                placeholder="Enter Location Code" value="{{ old('loc_code') }}">
                            @if($errors->has('loc_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('loc_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="location_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="location_name" name="name" maxlength="100"
                                placeholder="Enter Location Name" value="{{ old('name') }}">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('address') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="address">Address</label>
                        <div class="col-md-9">
                            <textarea id="address" name="address" rows="4" class="form-control"
                                placeholder="Enter Address">{{ old('address') }}</textarea>
                            @if($errors->has('address'))
                                <span class="help-block animation-slideDown">{{ $errors->first('address') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('city') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="city">City</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="city" name="city" maxlength="50"
                                placeholder="Enter City" value="{{ old('city') }}">
                            @if($errors->has('city'))
                                <span class="help-block animation-slideDown">{{ $errors->first('city') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('postal_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="postal_code">Postal Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="postal_code" name="postal_code" maxlength="10"
                                placeholder="Enter Postal Code" value="{{ old('postal_code') }}">
                            @if($errors->has('postal_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('postal_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('country_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="country_code">Country Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="country_code" name="country_code" maxlength="3"
                                placeholder="Enter Country Code" value="{{ old('country_code') }}">
                            @if($errors->has('country_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('country_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('state_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="state_code">State Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="state_code" name="state_code" maxlength="10"
                                placeholder="Enter State Code (optional)" value="{{ old('state_code') }}">
                            @if($errors->has('state_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('state_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('latitude') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="latitude">Latitude</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="latitude" name="latitude"
                                placeholder="Enter Latitude" value="{{ old('latitude') }}">
                            @if($errors->has('latitude'))
                                <span class="help-block animation-slideDown">{{ $errors->first('latitude') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('longitude') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="longitude">Longitude</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="longitude" name="longitude"
                                placeholder="Enter Longitude" value="{{ old('longitude') }}">
                            @if($errors->has('longitude'))
                                <span class="help-block animation-slideDown">{{ $errors->first('longitude') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>
                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.locations.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
