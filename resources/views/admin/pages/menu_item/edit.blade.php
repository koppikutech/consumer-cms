@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_items.index') }}">Menu Items</a></li>
        <li><span href="javascript:void(0)">Edit Menu Item</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.menu_items.update', $menu_item->id) }}" id="edit-menu_item" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Menu Item</strong></h2>
                    </div>

                    <!-- Menu Set -->
                    <div class="form-group{{ $errors->has('menu_set_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="menu_set_id">Menu Set</label>
                        <div class="col-md-9">
                            <select id="menu_set_id" name="menu_set_id" class="form-control" required>
                                <option value="">Select Menu Set</option>
                                @foreach($menuSets as $menuSet)
                                    <option value="{{ $menuSet->id }}" {{ old('menu_set_id', $menu_item->menu_set_id) == $menuSet->id ? 'selected' : '' }}>
                                        {{ $menuSet->name }} - {{ $menuSet->location->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($errors->has('menu_set_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('menu_set_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Product Item -->
                    <div class="form-group{{ $errors->has('product_item_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="product_item_id">Product Item</label>
                        <div class="col-md-9">
                            <select id="product_item_id" name="product_item_id" class="form-control" required>
                                <option value="">Select Product Item</option>
                                @foreach($productItems as $productItem)
                                    <option value="{{ $productItem->id }}" {{ old('product_item_id', $menu_item->product_item_id) == $productItem->id ? 'selected' : '' }}>{{ $productItem->name }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('product_item_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('product_item_id') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Status -->
                    <div  class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="status">Status</label>
                        <div class="col-md-9">
                            <select disabled id="status"
                             {{-- name="status" --}}
                              class="form-control" required>
                                <option disabled value="A" {{ old('status', $menu_item->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option disabled value="U" {{ old('status', $menu_item->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            <small><em>Availability only reflects the settings in Zeoniq</em></small>
                            @if ($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Base Price -->
                    <div class="form-group{{ $errors->has('base_price') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="base_price">Base Price</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="base_price" name="base_price" placeholder="Enter Base Price" value="{{ old('base_price', $menu_item->base_price) }}" required>
                            @if ($errors->has('base_price'))
                                <span class="help-block animation-slideDown">{{ $errors->first('base_price') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Thumbnail -->
                    <div class="form-group{{ $errors->has('thumbnail') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="thumbnail">Thumbnail</label>
                        <div class="col-md-9">
                            @if ($menu_item->thumbnail)
                                <img src="{{ Storage::url($menu_item->thumbnail) }}" alt="Thumbnail" class="img-thumbnail" style="max-width: 200px; margin-bottom: 10px;">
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
                                value="{{ old('sequence_number', $menu_item->sequence_number) }}"
                                placeholder="Enter Sequence Number">
                            @if ($errors->has('sequence_number'))
                                <span class="help-block animation-slideDown">{{ $errors->first('sequence_number') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.menu_items.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
