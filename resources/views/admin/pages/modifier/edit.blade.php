@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.modifiers.index') }}">Modifiers</a></li>
        <li><span href="javascript:void(0)">Edit Modifier</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.modifiers.update', $modifier->id) }}" id="edit-modifier" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Modifier "{{ $modifier->name }}"</strong></h2>
                    </div>

                    <!-- Name -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="modifier_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="modifier_name" name="name"
                                   value="{{ old('name', $modifier->name) }}"
                                   placeholder="Enter Modifier name.." maxlength="100">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Price Adjustment -->
                    <div class="form-group{{ $errors->has('price_adjustment') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="price_adjustment">Price Adjustment</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="price_adjustment" name="price_adjustment"
                                   placeholder="Enter price adjustment" value="{{ old('price_adjustment', $modifier->price_adjustment) }}">
                            @if($errors->has('price_adjustment'))
                                <span class="help-block animation-slideDown">{{ $errors->first('price_adjustment') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="status">Status</label>
                        <div class="col-md-9">
                            <select id="status" name="status" class="form-control" required>
                                <option value="A" {{ old('status', $modifier->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option value="U" {{ old('status', $modifier->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            @if($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Min Selection -->
                    <div class="form-group{{ $errors->has('min_selection') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="min_selection">Min Selection</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="min_selection" name="min_selection"
                                value="{{ old('min_selection') ?? $modifier->min_selection }}" min="0">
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
                                value="{{ old('max_selection') ?? $modifier->max_selection }}" min="0">
                            @if ($errors->has('max_selection'))
                                <span class="help-block animation-slideDown">{{ $errors->first('max_selection') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Thumbnail -->
                    <div class="form-group{{ $errors->has('thumbnail') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="thumbnail">Thumbnail</label>
                        <div class="col-md-9">
                            @if ($modifier->thumbnail)
                                <img src="{{ Storage::url($modifier->thumbnail) }}" alt="Thumbnail" class="img-thumbnail" style="max-width: 200px; margin-bottom: 10px;">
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
                                value="{{ old('sequence_number', $modifier->sequence_number) }}"
                                placeholder="Enter Sequence Number">
                            @if ($errors->has('sequence_number'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_number') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.modifiers.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
