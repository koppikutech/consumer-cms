@extends('admin.layouts.base')


@section('content')

    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.locations.index') }}">Locations</a></li>
        <li><span href="javascript:void(0)">Edit Service Hours</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.locations.updateservicehrs', $location->id) }}" id="edit-location" class="form-horizontal" method="POST">
            @csrf
            {{-- @method('PUT') --}}

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Service Hours "{{ $location->name }}"</strong></h2>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->has('error'))
                        <div class="alert alert-danger">
                            {{ $errors->first('error') }}
                        </div>
                    @endif
                    <div class="form-group{{ $errors->has('loc_code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Service Hours:</label>
                        
                        <div class="col-md-9">
                        {{-- Monday --}}
                            <label class="control-label">Mon</label>

                            <select id="mon_operatinghrs" name="mon_operatinghrs" class="form-control" onchange="selector('mon_operatinghrs')">
                                <option value="close" {{ old('mon_operatinghrs', optional($location_service_hours)->mon_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('mon_operatinghrs', optional($location_service_hours)->mon_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                <option value="custom" {{ old('mon_operatinghrs', optional($location_service_hours)->mon_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @if ($errors->has('mon_operatinghrs'))
                                <span class="help-block animation-slideDown">{{ $errors->first('mon_operatinghrs')}}</span>
                            @endif

                            <label class="control-label">Periods:</label>
                            <input type="time" class="form-control" id="mon_starttime" name="mon_starttime" maxlength="25"
                                value="{{ old('mon_starttime', optional($location_service_hours)->mon_starttime) }}" placeholder="Start Time eg:00:00">
                            @if($errors->has('mon_starttime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('mon_starttime') }}</span>
                            @endif

                            <input type="time" class="form-control" id="mon_endtime" name="mon_endtime" maxlength="25"
                                value="{{ old('mon_endtime', optional($location_service_hours)->mon_endtime) }}" placeholder="End Time eg:00:00">
                            @if($errors->has('mon_endtime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('mon_endtime') }}</span>
                            @endif
                            <BR>
                       
                        {{-- Tuesday --}}
                            <label class="control-label">Tue</label>

                            <select id="tue_operatinghrs" name="tue_operatinghrs" class="form-control">
                                <option value="close" {{ old('tue_operatinghrs', optional($location_service_hours)->tue_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('tue_operatinghrs', optional($location_service_hours)->tue_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                <option value="custom" {{ old('tue_operatinghrs', optional($location_service_hours)->tue_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @if ($errors->has('mon_operatinghrs'))
                                <span class="help-block animation-slideDown">{{ $errors->first('tue_operatinghrs')}}</span>
                            @endif

                            <label class="control-label">Periods:</label>
                            <input type="time" class="form-control" id="tue_starttime" name="tue_starttime" maxlength="25"
                                value="{{ old('tue_starttime', optional($location_service_hours)->tue_starttime) }}" placeholder="Start Time eg:00:00">
                            @if($errors->has('tue_starttime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('tue_starttime') }}</span>
                            @endif

                            <input type="time" class="form-control" id="tue_endtime" name="tue_endtime" maxlength="25"
                                value="{{ old('tue_endtime', optional($location_service_hours)->tue_endtime) }}" placeholder="End Time eg:00:00">
                            @if($errors->has('tue_endtime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('tue_endtime') }}</span>
                            @endif
                            <br>

                        {{-- Wednesday --}}
                             <label class="control-label">Wed</label>

                             <select id="wed_operatinghrs" name="wed_operatinghrs" class="form-control">
                                <option value="close" {{ old('wed_operatinghrs', optional($location_service_hours)->wed_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('wed_operatinghrs', optional($location_service_hours)->wed_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                 <option value="custom" {{ old('wed_operatinghrs', optional($location_service_hours)->wed_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                             @if ($errors->has('wed_operatinghrs'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('wed_operatinghrs')}}</span>
                             @endif
 
                             <label class="control-label">Periods:</label>
                             <input type="time" class="form-control" id="wed_starttime" name="wed_starttime" maxlength="25"
                                 value="{{ old('wed_starttime', optional($location_service_hours)->wed_starttime) }}" placeholder="Start Time eg:00:00">
                             @if($errors->has('wed_starttime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('wed_starttime') }}</span>
                             @endif
 
                             <input type="time" class="form-control" id="wed_endtime" name="wed_endtime" maxlength="25"
                                 value="{{ old('wed_endtime', optional($location_service_hours)->wed_endtime) }}" placeholder="End Time eg:00:00">
                             @if($errors->has('wed_endtime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('wed_endtime') }}</span>
                             @endif
                             <br>
                        {{-- Thursday --}}
                             <label class="control-label">Thurs</label>

                             <select id="thurs_operatinghrs" name="thurs_operatinghrs" class="form-control">
                                <option value="close" {{ old('thurs_operatinghrs', optional($location_service_hours)->thurs_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('thurs_operatinghrs', optional($location_service_hours)->thurs_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                 <option value="custom" {{ old('thurs_operatinghrs', optional($location_service_hours)->thurs_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                             @if ($errors->has('thurs_operatinghrs'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('thurs_operatinghrs')}}</span>
                             @endif
 
                             <label class="control-label">Periods:</label>
                             <input type="time" class="form-control" id="thurs_starttime" name="thurs_starttime" maxlength="25"
                                 value="{{ old('thurs_starttime', optional($location_service_hours)->thurs_starttime) }}" placeholder="Start Time eg:00:00">
                             @if($errors->has('thurs_starttime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('thurs_starttime') }}</span>
                             @endif
 
                             <input type="time" class="form-control" id="thurs_endtime" name="thurs_endtime" maxlength="25"
                                 value="{{ old('thurs_endtime', optional($location_service_hours)->thurs_endtime) }}" placeholder="End Time eg:00:00">
                             @if($errors->has('thurs_endtime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('thurs_endtime') }}</span>
                             @endif
                             <br>
                        {{-- Friday --}}
                             <label class="control-label">Fri</label>

                             <select id="fri_operatinghrs" name="fri_operatinghrs" class="form-control">
                                <option value="close" {{ old('fri_operatinghrs', optional($location_service_hours)->fri_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('fri_operatinghrs', optional($location_service_hours)->fri_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                 <option value="custom" {{ old('fri_operatinghrs', optional($location_service_hours)->fri_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                             @if ($errors->has('fri_operatinghrs'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('fri_operatinghrs')}}</span>
                             @endif
 
                             <label class="control-label">Periods:</label>
                             <input type="time" class="form-control" id="fri_starttime" name="fri_starttime" maxlength="25"
                                 value="{{ old('fri_starttime', optional($location_service_hours)->fri_starttime) }}" placeholder="Start Time eg:00:00">
                             @if($errors->has('fri_starttime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('fri_starttime') }}</span>
                             @endif
 
                             <input type="time" class="form-control" id="fri_endtime" name="fri_endtime" maxlength="25"
                                 value="{{ old('fri_endtime', optional($location_service_hours)->fri_endtime) }}" placeholder="End Time eg:00:00">
                             @if($errors->has('fri_endtime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('fri_endtime') }}</span>
                             @endif
                             <br>
                        {{-- Saturday --}}
                             <label class="control-label">Sat</label>

                             <select id="sat_operatinghrs" name="sat_operatinghrs" class="form-control">
                                <option value="close" {{ old('sat_operatinghrs', optional($location_service_hours)->sat_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('sat_operatinghrs', optional($location_service_hours)->sat_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                 <option value="custom" {{ old('sat_operatinghrs', optional($location_service_hours)->sat_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                             @if ($errors->has('sat_operatinghrs'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sat_operatinghrs')}}</span>
                             @endif
 
                             <label class="control-label">Periods:</label>
                             <input type="time" class="form-control" id="sat_starttime" name="sat_starttime" maxlength="25"
                                 value="{{ old('sat_starttime', optional($location_service_hours)->sat_starttime) }}" placeholder="Start Time eg:00:00">
                             @if($errors->has('sat_starttime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sat_starttime') }}</span>
                             @endif
 
                             <input type="time" class="form-control" id="sat_endtime" name="sat_endtime" maxlength="25"
                                 value="{{ old('sat_endtime', optional($location_service_hours)->sat_endtime) }}" placeholder="End Time eg:00:00">
                             @if($errors->has('sat_endtime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sat_endtime') }}</span>
                             @endif
                             <br>
                        {{-- Sunday --}}
                             <label class="control-label">Sun</label>

                             <select id="sun_operatinghrs" name="sun_operatinghrs" class="form-control">
                                <option value="close" {{ old('sun_operatinghrs', optional($location_service_hours)->sun_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('sun_operatinghrs', optional($location_service_hours)->sun_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                 <option value="custom" {{ old('sun_operatinghrs', optional($location_service_hours)->sun_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                             @if ($errors->has('sun_operatinghrs'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sun_operatinghrs')}}</span>
                             @endif
 
                             <label class="control-label">Periods:</label>
                             <input type="time" class="form-control" id="sun_starttime" name="sun_starttime" maxlength="25"
                                 value="{{ old('sun_starttime', optional($location_service_hours)->sun_starttime) }}" placeholder="Start Time eg:00:00">
                             @if($errors->has('sun_starttime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sun_starttime') }}</span>
                             @endif
 
                             <input type="time" class="form-control" id="sun_endtime" name="sun_endtime" maxlength="25"
                                 value="{{ old('sun_endtime', optional($location_service_hours)->sun_endtime) }}" placeholder="End Time eg:00:00">
                             @if($errors->has('sun_endtime'))
                                 <span class="help-block animation-slideDown">{{ $errors->first('sun_endtime') }}</span>
                             @endif
                             <br>
                        {{-- Holliday --}}
                            <label class="control-label">Hollidays</label>

                            <select id="hol_operatinghrs" name="hol_operatinghrs" class="form-control">
                                <option value="close" {{ old('hol_operatinghrs', optional($location_service_hours)->hol_operatinghrs) == 'close' ? 'selected' : '' }}>Close</option>
                                <option value="24hrs" {{ old('hol_operatinghrs', optional($location_service_hours)->hol_operatinghrs) == '24hrs' ? 'selected' : '' }}>Open 24 Hours</option>
                                <option value="custom" {{ old('hol_operatinghrs', optional($location_service_hours)->hol_operatinghrs) == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @if ($errors->has('hol_operatinghrs'))
                                <span class="help-block animation-slideDown">{{ $errors->first('hol_operatinghrs')}}</span>
                            @endif

                            <label class="control-label">Periods:</label>
                            <input type="time" class="form-control" id="hol_starttime" name="hol_starttime" maxlength="25"
                                value="{{ old('hol_starttime', optional($location_service_hours)->hol_starttime) }}" placeholder="Start Time eg:00:00">
                            @if($errors->has('hol_starttime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('hol_starttime') }}</span>
                            @endif

                            <input type="time" class="form-control" id="hol_endtime" name="hol_endtime" maxlength="25"
                                value="{{ old('hol_endtime', optional($location_service_hours)->hol_endtime) }}" placeholder="End Time eg:00:00">
                            @if($errors->has('hol_endtime'))
                                <span class="help-block animation-slideDown">{{ $errors->first('tue_endtime') }}</span>
                            @endif
                            <br>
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
        <script>
            function selector(day) {
                let selectElement = document.getElementById(day);
                let baseId = day.replace("_operatinghrs", ""); // Extracts the day prefix
                let starttime = document.getElementById(baseId + "_starttime");
                let endtime = document.getElementById(baseId + "_endtime");

                if (selectElement.value === "24hrs" || selectElement.value === "close") {
                    starttime.value = null; 
                    starttime.disabled = true; 
                    endtime.value = null; 
                    endtime.disabled = true; 
                } else {
                    starttime.disabled = false; 
                    endtime.disabled = false; 
                }
            }

            function initializeSelectors() {
                // List of all the days including holiday
                const days = ["mon", "tue", "wed", "thurs", "fri", "sat", "sun", "hol"];

                // Loop through each day and apply the selector function
                days.forEach(day => {
                    let selectElement = document.getElementById(day + "_operatinghrs");
                    if (selectElement) { // Check if the element exists to avoid errors
                        selector(day + "_operatinghrs"); // Initialize on page load
                        selectElement.addEventListener("change", () => selector(day + "_operatinghrs")); // Add event listener
                    }
                });
            }
        // Run the function once the DOM is fully loaded
        document.addEventListener("DOMContentLoaded", initializeSelectors);
        </script>
    </div>
@endsection
