@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.sub_modifier_groups.index') }}">Sub Modifier Groups</a></li>
        <li><span href="javascript:void(0)">Edit Sub Modifier Group</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.sub_modifier_groups.update', $sub_modifier_group->id) }}" id="edit-sub_modifier_group" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Sub Modifier Group "{{ $sub_modifier_group->name }}"</strong></h2>
                    </div>
                    
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sub_modifier_group_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="sub_modifier_group_name" name="name"
                                value="{{ old('name', $sub_modifier_group->name) }}" placeholder="Enter Sub Modifier Group name..">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sub_modifier_group_status">Status</label>
                        <div class="col-md-9">
                            <select class="form-control" id="sub_modifier_group_status" name="status">
                                <option value="A" {{ old('status', $sub_modifier_group->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option value="U" {{ old('status', $sub_modifier_group->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            @if($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('modifier_group_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="modifier_group_id">Modifier Group</label>
                        <div class="col-md-9">
                            <select class="form-control" id="modifier_group_id" name="modifier_group_id">
                                @foreach($modifierGroups as $group)
                                    <option value="{{ $group->id }}" {{ old('modifier_group_id', $sub_modifier_group->modifier_group_id) == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('modifier_group_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('modifier_group_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Min Selection -->
                    <div class="form-group{{ $errors->has('min_selection') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="min_selection">Min Selection</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="min_selection" name="min_selection"
                                value="{{ old('min_selection') ?? $sub_modifier_group->min_selection }}" min="0">
                            @if ($errors->has('min_selection'))
                                <span class="help-block animation-slideDown">{{ $errors->first('min_selection') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Max Selection -->
                    <div class="form-group{{ $errors->has('max_selection') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="max_selection">Max Selection</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="max_selection" name="max_selection"
                                value="{{ old('max_selection') ?? $sub_modifier_group->max_selection }}" min="0">
                            @if ($errors->has('max_selection'))
                                <span class="help-block animation-slideDown">{{ $errors->first('max_selection') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Sequence Number -->
                    <div class="form-group{{ $errors->has('sequence_number') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sequence_number">Sequence Number</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="sequence_number" name="sequence_number"
                                value="{{ old('sequence_number', $sub_modifier_group->sequence_number) }}"
                                placeholder="Enter Sequence Number">
                            @if ($errors->has('sequence_number'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_number') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.sub_modifier_groups.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
