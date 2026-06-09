@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.sub_modifiers.index') }}">Sub Modifiers</a></li>
        <li><span href="javascript:void(0)">Edit Sub Modifier</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.sub_modifiers.update', $sub_modifier->id) }}" id="edit-sub_modifier" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Sub Modifier "{{ $sub_modifier->name }}"</strong></h2>
                    </div>

                    <!-- Name Field -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sub_modifier_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="sub_modifier_name" name="name"
                                   value="{{ old('name', $sub_modifier->name) }}" placeholder="Enter Sub Modifier name..">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Price Adjustment Field -->
                    <div class="form-group{{ $errors->has('price_adjustment') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sub_modifier_price_adjustment">Price Adjustment</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="sub_modifier_price_adjustment" name="price_adjustment"
                                   value="{{ old('price_adjustment', $sub_modifier->price_adjustment) }}" step="0.01" placeholder="Enter Price Adjustment">
                            @if($errors->has('price_adjustment'))
                                <span class="help-block animation-slideDown">{{ $errors->first('price_adjustment') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status Field -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sub_modifier_status">Status</label>
                        <div class="col-md-9">
                            <select class="form-control" id="sub_modifier_status" name="status">
                                <option value="A" {{ old('status', $sub_modifier->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option value="U" {{ old('status', $sub_modifier->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            @if($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Sub Modifier Group Field -->
                    <div class="form-group{{ $errors->has('submodifier_group_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="submodifier_group_id">Sub Modifier Group</label>
                        <div class="col-md-9">
                            <select name="submodifier_group_id" id="submodifier_group_id" class="form-control">
                                <option value="">Select Group</option>
                                @foreach($submodifierGroups as $group)
                                    <option value="{{ $group->id }}" {{ old('submodifier_group_id', $sub_modifier->submodifier_group_id) == $group->id ? 'selected' : '' }}>
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('submodifier_group_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('submodifier_group_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Min Selection -->
                    <div class="form-group{{ $errors->has('min_selection') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="min_selection">Min Selection</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="min_selection" name="min_selection"
                                value="{{ old('min_selection') ?? $sub_modifier->min_selection }}" min="0">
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
                                value="{{ old('max_selection') ?? $sub_modifier->max_selection }}" min="0">
                            @if ($errors->has('max_selection'))
                                <span class="help-block animation-slideDown">{{ $errors->first('max_selection') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Thumbnail -->
                    <div class="form-group{{ $errors->has('thumbnail') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="thumbnail">Thumbnail</label>
                        <div class="col-md-9">
                            @if ($sub_modifier->thumbnail)
                                <img src="{{ Storage::url($sub_modifier->thumbnail) }}" alt="Thumbnail" class="img-thumbnail" style="max-width: 200px; margin-bottom: 10px;">
                            @endif
                            <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/*">
                            @if ($errors->has('thumbnail'))
                                <span class="help-block animation-slideDown">{{ $errors->first('thumbnail') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Sequence Number -->
                    <div class="form-group{{ $errors->has('sequence_number') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="sequence_number">Sequence Number</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="sequence_number" name="sequence_number"
                                value="{{ old('sequence_number', $sub_modifier->sequence_number) }}"
                                placeholder="Enter Sequence Number">
                            @if ($errors->has('sequence_number'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_number') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.sub_modifiers.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
