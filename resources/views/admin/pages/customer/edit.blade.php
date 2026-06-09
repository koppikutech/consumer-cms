@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.customers.index') }}">Customers</a></li>
        <li><span href="javascript:void(0)">Edit Customer</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.customers.update', $customer->id) }}" id="edit-customer" class="form-horizontal" method="POST">
        @csrf
        @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Customer "{{ $customer->first_name }} {{ $customer->last_name }}"</strong></h2>
                    </div>

                    <div class="form-group{{ $errors->has('crm_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="crm_id">CRM ID</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="crm_id" name="crm_id"
                                value="{{ old('crm_id', $customer->crm_id) }}">
                            @if($errors->has('crm_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('crm_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('first_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="first_name">First Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="first_name" name="first_name"
                                value="{{ old('first_name', $customer->first_name) }}">
                            @if($errors->has('first_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('first_name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('middle_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="middle_name">Middle Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="middle_name" name="middle_name"
                                value="{{ old('middle_name', $customer->middle_name) }}">
                            @if($errors->has('middle_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('middle_name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('last_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="last_name">Last Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="last_name" name="last_name"
                                value="{{ old('last_name', $customer->last_name) }}">
                            @if($errors->has('last_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('last_name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('address1') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="address1">Address 1</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="address1" name="address1"
                                value="{{ old('address1', $customer->address1) }}">
                            @if($errors->has('address1'))
                                <span class="help-block animation-slideDown">{{ $errors->first('address1') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('address2') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="address2">Address 2</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="address2" name="address2"
                                value="{{ old('address2', $customer->address2) }}">
                            @if($errors->has('address2'))
                                <span class="help-block animation-slideDown">{{ $errors->first('address2') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('address3') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="address3">Address 3</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="address3" name="address3"
                                value="{{ old('address3', $customer->address3) }}">
                            @if($errors->has('address3'))
                                <span class="help-block animation-slideDown">{{ $errors->first('address3') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('city') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="city">City</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="city" name="city"
                                value="{{ old('city', $customer->city) }}">
                            @if($errors->has('city'))
                                <span class="help-block animation-slideDown">{{ $errors->first('city') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('postal_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="postal_code">Postal Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="postal_code" name="postal_code"
                                value="{{ old('postal_code', $customer->postal_code) }}">
                            @if($errors->has('postal_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('postal_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('country_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="country_code">Country Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="country_code" name="country_code"
                                value="{{ old('country_code', $customer->country_code) }}">
                            @if($errors->has('country_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('country_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('state_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="state_code">State Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="state_code" name="state_code"
                                value="{{ old('state_code', $customer->state_code) }}">
                            @if($errors->has('state_code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('state_code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="email">Email</label>
                        <div class="col-md-9">
                            <input type="email" class="form-control" id="email" name="email"
                                value="{{ old('email', $customer->email) }}">
                            @if($errors->has('email'))
                                <span class="help-block animation-slideDown">{{ $errors->first('email') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('date_of_birth') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="date_of_birth">Date of Birth</label>
                        <div class="col-md-9">
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth"
                                value="{{ old('date_of_birth', $customer->date_of_birth) }}">
                            @if($errors->has('date_of_birth'))
                                <span class="help-block animation-slideDown">{{ $errors->first('date_of_birth') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('mobile_no') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="mobile_no">Mobile No</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="mobile_no" name="mobile_no"
                                value="{{ old('mobile_no', $customer->mobile_no) }}">
                            @if($errors->has('mobile_no'))
                                <span class="help-block animation-slideDown">{{ $errors->first('mobile_no') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('ref_no') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="ref_no">Reference No</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="ref_no" name="ref_no"
                                value="{{ old('ref_no', $customer->ref_no) }}">
                            @if($errors->has('ref_no'))
                                <span class="help-block animation-slideDown">{{ $errors->first('ref_no') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('latitude') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="latitude">Latitude</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="latitude" name="latitude"
                                value="{{ old('latitude', $customer->latitude) }}">
                            @if($errors->has('latitude'))
                                <span class="help-block animation-slideDown">{{ $errors->first('latitude') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('longitude') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="longitude">Longitude</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="longitude" name="longitude"
                                value="{{ old('longitude', $customer->longitude) }}">
                            @if($errors->has('longitude'))
                                <span class="help-block animation-slideDown">{{ $errors->first('longitude') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('distance_km') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="distance_km">Distance (KM)</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="distance_km" name="distance_km"
                                value="{{ old('distance_km', $customer->distance_km) }}">
                            @if($errors->has('distance_km'))
                                <span class="help-block animation-slideDown">{{ $errors->first('distance_km') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('remarks') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="remarks">Remarks</label>
                        <div class="col-md-9">
                            <textarea id="remarks" name="remarks" rows="5" class="form-control">{{ old('remarks', $customer->remarks) }}</textarea>
                            @if($errors->has('remarks'))
                                <span class="help-block animation-slideDown">{{ $errors->first('remarks') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?<br><small>Deactivate customer if not active</small></label>
                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active"
                                    value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/ckeditor/ckeditor.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/customers.js') }}"></script>
@endpush
