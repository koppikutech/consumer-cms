@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_sets.index') }}">Menu Sets</a></li>
        <li><span href="javascript:void(0)">Edit Menu Set</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.menu_sets.update', $menu_set->id) }}" id="edit-menu_set" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Menu Set "{{ $menu_set->name }}"</strong></h2>
                    </div>

                    <!-- Location -->
                    <div class="form-group{{ $errors->has('location_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_location_id">Location</label>
                        <div class="col-md-9">
                            <select id="menu_set_location_id" name="location_id" class="form-control">
                                <option value="">Select Location</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" {{ old('location_id', $menu_set->location_id) == $location->id ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('location_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('location_id') }}</span>
                            @endif
                        </div>
                    </div>


                    <!-- Name -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="menu_set_name" name="name"
                                   value="{{ old('name', $menu_set->name) }}"
                                   placeholder="Enter Menu Set name">
                            @if ($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_description">Description</label>
                        <div class="col-md-9">
                            <textarea id="menu_set_description" name="description" rows="5"
                                      class="form-control" placeholder="Enter Menu Set description">{{ old('description', $menu_set->description) }}</textarea>
                            @if ($errors->has('description'))
                                <span class="help-block animation-slideDown">{{ $errors->first('description') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_status">Status</label>
                        <div class="col-md-9">
                            <select id="menu_set_status" name="status" class="form-control">
                                <option value="A" {{ old('status', $menu_set->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option value="U" {{ old('status', $menu_set->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            @if ($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Type -->
                    <div class="form-group{{ $errors->has('menu_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_menu_type">Type</label>
                        <div class="col-md-9">
                            <select id="menu_set_menu_type" name="menu_type" class="form-control">
                                <option value="D" {{ old('menu_type', $menu_set->menu_type) == 'D' ? 'selected' : '' }}>Delivery</option>
                                <option value="P" {{ old('menu_type', $menu_set->menu_type) == 'P' ? 'selected' : '' }}>Pick-up</option>
                                <option value="I" {{ old('menu_type', $menu_set->menu_type) == 'I' ? 'selected' : '' }}>Dine-in</option>
                            </select>
                            @if ($errors->has('menu_type'))
                                <span class="help-block animation-slideDown">{{ $errors->first('menu_type') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Sequence No -->
                    <div class="form-group{{ $errors->has('sequence_no') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_sequence_no">Sequence No</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="menu_set_sequence_no" name="sequence_no"
                                placeholder="Enter Sequence Number" value="{{ old('sequence_no', $menu_set->sequence_no) }}">
                            @if ($errors->has('sequence_no'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_no') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Service Hours -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Service Hours</label>
                        <div class="col-md-9">
                            @php
                                $servHours = old('serv_hours', json_decode($menu_set->serv_hours, true));
                            @endphp
                            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                                <div class="form-group">
                                    <label>{{ $day }}</label>

                                    <!-- Period Type (Open 24 hours, Closed, Specific Periods) -->
                                    <select name="serv_hours[{{ $day }}][PeriodType]" class="form-control">
                                        <option value="O" {{ (isset($servHours[$day]['PeriodType']) && $servHours[$day]['PeriodType'] == 'O') ? 'selected' : '' }}>Open 24 hours</option>
                                        <option value="C" {{ (isset($servHours[$day]['PeriodType']) && $servHours[$day]['PeriodType'] == 'C') ? 'selected' : '' }}>Closed</option>
                                        <option value="P" {{ (isset($servHours[$day]['PeriodType']) && $servHours[$day]['PeriodType'] == 'P') ? 'selected' : '' }}>Specific Periods</option>
                                    </select>

                                    <!-- Periods (Start Time and End Time) -->
                                    <div class="periods">
                                        <label>Periods:</label>
                                        <input type="text" name="serv_hours[{{ $day }}][Periods][0][StartTime]" class="form-control"
                                            placeholder="Start Time (e.g., 09:00)" value="{{ $servHours[$day]['Periods'][0]['StartTime'] ?? '' }}">
                                        <input type="text" name="serv_hours[{{ $day }}][Periods][0][EndTime]" class="form-control"
                                            placeholder="End Time (e.g., 18:00)" value="{{ $servHours[$day]['Periods'][0]['EndTime'] ?? '' }}">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.menu_sets.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
