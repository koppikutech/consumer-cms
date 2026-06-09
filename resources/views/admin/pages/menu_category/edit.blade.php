@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_categories.index') }}">Menu Categories</a></li>
        <li><span href="javascript:void(0)">Edit Menu Category</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.menu_categories.update', $menu_category->id) }}" id="edit-menu_category" class="form-horizontal" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Menu Category "{{ $menu_category->title }}"</strong></h2>
                    </div>

                    <!-- Menu Set -->
                    <div class="form-group{{ $errors->has('menu_set_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_id">Menu Set</label>
                        <div class="col-md-9">
                            <select id="menu_set_id" name="menu_set_id" class="form-control" required>
                                <option value="">Select Menu Set</option>
                                @foreach($menuSets as $menuSet)
                                    <option value="{{ $menuSet->id }}" {{ $menuSet->id == old('menu_set_id', $menu_category->menu_set_id) ? 'selected' : '' }}>{{ $menuSet->name }}</option>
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
                                value="{{ old('code', $menu_category->code) }}"
                                placeholder="Enter Code" maxlength="25">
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
                                value="{{ old('title', $menu_category->title) }}"
                                placeholder="Enter Title" maxlength="100">
                            @if ($errors->has('title'))
                                <span class="help-block animation-slideDown">{{ $errors->first('title') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Default Icon -->
                    <div class="form-group{{ $errors->has('default_icon') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="default_icon">Selected Icon</label>
                        <div class="col-md-9">
                            @if($menu_category->icon)
                                <div class="mb-2">
                                    <img src="{{ asset($menu_category->default_icon) }}" alt="Current Icon" style="max-width: 100px; margin-bottom: 10px;">
                                    <p>Current Icon</p>
                                </div>
                            @endif
                            <input type="file" id="default_icon" name="default_icon" accept="image/*">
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
                            @if($menu_category->icon)
                                <div class="mb-2">
                                    <img src="{{ asset($menu_category->icon) }}" alt="Current Icon" style="max-width: 100px; margin-bottom: 10px;">
                                    <p>Current Icon</p>
                                </div>
                            @endif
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
                                value="{{ old('sequence_number', $menu_category->sequence_number) }}"
                                placeholder="Enter Sequence Number">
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
                                <option disabled value="A" {{ old('status', $menu_category->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option disabled value="U" {{ old('status', $menu_category->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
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
