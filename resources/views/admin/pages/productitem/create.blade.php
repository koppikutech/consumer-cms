@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.productitems.index') }}">Product Items</a></li>
        <li><span href="javascript:void(0)">Add New Product Item</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.productitems.store') }}" id="create-productitem" class="form-horizontal" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Add new ProductItem</strong></h2>
                    </div>
                    
                    <!-- Zeoniq Item ID -->
                    <div class="form-group{{ $errors->has('zeoniq_item_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_zeoniq_item_id">Zeoniq Item ID</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_zeoniq_item_id" name="zeoniq_item_id"
                                placeholder="Enter Zeoniq Item ID" value="{{ old('zeoniq_item_id') }}">
                            @if($errors->has('zeoniq_item_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('zeoniq_item_id') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Code -->
                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_code" name="code"
                                placeholder="Enter ProductItem code" value="{{ old('code') }}">
                            @if($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Name -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_name" name="name"
                                placeholder="Enter ProductItem name" value="{{ old('name') }}">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_description">Description</label>
                        <div class="col-md-9">
                            <textarea id="productitem_description" name="description" rows="5"
                                class="form-control" placeholder="Enter ProductItem description">{{ old('description') }}</textarea>
                            @if($errors->has('description'))
                                <span class="help-block animation-slideDown">{{ $errors->first('description') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="form-group{{ $errors->has('status') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_status">Status</label>
                        <div class="col-md-9">
                            <select disabled id="productitem_status"
                             {{-- name="status" --}}
                              class="form-control">
                                <option disabled value="A" {{ old('status') == 'A' ? 'selected' : '' }}>Available</option>
                                <option disabled value="U" {{ old('status') == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            <small><em>Availability only reflects the settings in Zeoniq</em></small>
                            @if($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Product Item Prices -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Prices</label>
                        <div class="col-md-9">
                            <div id="prices-container">
                                <div class="price-group row" style="margin-bottom: 10px;">
                                    <div class="col-sm-5">
                                        <select name="prices[0][uom_id]" class="form-control" required>
                                            <option value="">Select UOM</option>
                                            @foreach($uoms as $uom)
                                                <option value="{{ $uom->id }}">{{ $uom->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-5">
                                        <input type="number" step="0.01" name="prices[0][price]" class="form-control" placeholder="Price" required>
                                    </div>
                                    <div class="col-sm-2">
                                        <button type="button" class="btn btn-danger btn-remove-price"><i class="fa fa-times"></i></button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-success btn-add-price"><i class="fa fa-plus"></i> Add Price</button>
                        </div>
                    </div>
                    
                    <!-- Product Item Images -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Product Images</label>
                        <div class="col-md-9">
                            <input type="file" name="images[]" class="form-control" multiple>
                            <small class="text-muted">You can upload multiple images. Accepted formats: jpg, jpeg, png.</small>
                            @if ($errors->has('images'))
                                <span class="help-block animation-slideDown">{{ $errors->first('images') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.productitems.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let priceIndex = 1;
            
            // Add new price row
            document.querySelector('.btn-add-price').addEventListener('click', function () {
                const container = document.getElementById('prices-container');
                const newPriceGroup = document.createElement('div');
                newPriceGroup.classList.add('price-group', 'row');
                newPriceGroup.style.marginBottom = '10px';
                
                newPriceGroup.innerHTML = `
                    <div class="col-sm-5">
                        <select name="prices[${priceIndex}][uom_id]" class="form-control" required>
                            <option value="">Select UOM</option>
                            @foreach($uoms as $uom)
                                <option value="{{ $uom->id }}">{{ $uom->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <input type="number" step="0.01" name="prices[${priceIndex}][price]" class="form-control" placeholder="Price" required>
                    </div>
                    <div class="col-sm-2">
                        <button type="button" class="btn btn-danger btn-remove-price"><i class="fa fa-times"></i></button>
                    </div>
                `;
                
                container.appendChild(newPriceGroup);
                priceIndex++;
            });
            
            // Remove price row
            document.getElementById('prices-container').addEventListener('click', function (event) {
                if (event.target.classList.contains('btn-remove-price')) {
                    event.target.closest('.price-group').remove();
                }
            });
        });
    </script>
@endpush
