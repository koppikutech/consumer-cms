@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.modifier_groups.index') }}">Modifier Groups</a></li>
        <li><span href="javascript:void(0)">Edit Modifier Group</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.modifier_groups.update', $modifier_group->id) }}" id="edit-modifier_group" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Modifier Group "{{ $modifier_group->name }}"</strong></h2>
                    </div>

                    <!-- Menu Item -->
                    <div class="form-group{{ $errors->has('menu_item_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_item_id">Menu Item</label>
                        <div class="col-md-9">
                            <select id="menu_item_id" name="menu_item_id" class="form-control" required>
                                <option value="">Select Menu Item</option>
                                @foreach($menuItems as $menuItem)
                                    <option value="{{ $menuItem->id }}" {{ (old('menu_item_id') ?? $modifier_group->menu_item_id) == $menuItem->id ? 'selected' : '' }}>{{ $menuItem->productItem->name }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('menu_item_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('menu_item_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Name -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="modifier_group_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="modifier_group_name" name="name"
                                value="{{ old('name') ?? $modifier_group->name }}" placeholder="Enter Modifier Group name" maxlength="100">
                            @if ($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="status">Status</label>
                        <div class="col-md-9">
                            <select id="status" name="status" class="form-control" required>
                                <option value="A" {{ (old('status') ?? $modifier_group->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option value="U" {{ (old('status') ?? $modifier_group->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            @if ($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.modifier_groups.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
