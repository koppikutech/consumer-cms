@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_categories.index') }}">Menu Categories</a></li>
        <li><span href="javascript:void(0)">Add New Menu Category</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.menu_categories.store') }}" id="create-menu_category" class="form-horizontal" method="POST">
            @csrf

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Add New Menu Category</strong></h2>
                    </div>

                    <!-- Menu Set -->
                    <div class="form-group{{ $errors->has('menu_set_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_id">Menu Set</label>
                        <div class="col-md-9">
                            <select id="menu_set_id" name="menu_set_id" class="form-control" required>
                                <option value="">Select Menu Set</option>
                                @foreach($menuSets as $menuSet)
                                    <option value="{{ $menuSet->id }}" {{ old('menu_set_id') == $menuSet->id ? 'selected' : '' }}>{{ $menuSet->name }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('menu_set_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('menu_set_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Code -->
                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="code" name="code"
                                placeholder="Enter Code" value="{{ old('code') }}" maxlength="25">
                            @if ($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Title -->
                    <div class="form-group{{ $errors->has('title') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="title">Title</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="title" name="title"
                                placeholder="Enter Title" value="{{ old('title') }}" maxlength="100">
                            @if ($errors->has('title'))
                                <span class="help-block animation-slideDown">{{ $errors->first('title') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Default Icon -->
                    <div class="form-group{{ $errors->has('default_icon') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="default_icon">Selected Icon</label>
                        <div class="col-md-9">
                            <input type="file" id="icon" name="icon" accept="image/*">
                            @if ($errors->has('default_icon'))
                                <span class="help-block animation-slideDown">{{ $errors->first('default_icon') }}</span>
                            @endif
                            <p class="help-block">Allowed types: jpeg, png, jpg. Max size: 2MB</p>
                        </div>
                    </div>

                    <!-- Icon -->
                    <div class="form-group{{ $errors->has('icon') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="icon">Unselected Icon</label>
                        <div class="col-md-9">
                            <input type="file" id="icon" name="icon" accept="image/*">
                            @if ($errors->has('icon'))
                                <span class="help-block animation-slideDown">{{ $errors->first('icon') }}</span>
                            @endif
                            <p class="help-block">Allowed types: jpeg, png, jpg. Max size: 2MB</p>
                        </div>
                    </div>

                    <!-- Sequence Number -->
                    <div class="form-group{{ $errors->has('sequence_number') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sequence_number">Sequence Number</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="sequence_number" name="sequence_number"
                                placeholder="Enter Sequence Number" value="{{ old('sequence_number') }}">
                            @if ($errors->has('sequence_number'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_number') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="status">Status</label>
                        <div class="col-md-9">
                            <select disabled id="status"
                             {{-- name="status" --}}
                              class="form-control" required>
                                <option disabled value="A" {{ old('status') == 'A' ? 'selected' : '' }}>Available</option>
                                <option disabled value="U" {{ old('status') == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            <small><em>Availability only reflects the settings in Zeoniq</em></small>
                            @if ($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.menu_categories.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
