@extends('admin.layouts.base')

@push('extrastylesheet')
<style>
    .remove-overlay {
        position: absolute;
        top: 8px;
        right: 8px;
        background: rgba(0, 0, 0, 0.6);
        color: white;
        padding: 5px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        display: flex;
        align-items: center;
    }

    .remove-overlay .overlay-text {
        display: flex;
        align-items: center;
    }

    .remove-overlay .overlay-text i {
        margin-right: 4px;
    }

    .remove-overlay input[type="checkbox"]:checked + .overlay-text {
        color: #f00;
    }
</style>
@endpush

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.productitems.index') }}">Product Items</a></li>
        <li><span href="javascript:void(0)">Edit Product Item</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.productitems.update', $productitem->id) }}" id="edit-productitem" class="form-horizontal" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit ProductItem "{{ $productitem->name }}"</strong></h2>
                    </div>
                    
                    <!-- Zeoniq Item ID -->
                    <div class="form-group{{ $errors->has('zeoniq_item_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_zeoniq_item_id">Zeoniq Item ID</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_zeoniq_item_id" name="zeoniq_item_id"
                                   value="{{ old('zeoniq_item_id', $productitem->zeoniq_item_id) }}"
                                   placeholder="Enter Zeoniq Item ID">
                            @if ($errors->has('zeoniq_item_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('zeoniq_item_id') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Code -->
                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_code" name="code"
                                   value="{{ old('code', $productitem->code) }}"
                                   placeholder="Enter ProductItem code">
                            @if ($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Name -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="productitem_name" name="name"
                                   value="{{ old('name', $productitem->name) }}"
                                   placeholder="Enter ProductItem name">
                            @if ($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="productitem_description">Description</label>
                        <div class="col-md-9">
                            <textarea id="productitem_description" name="description" rows="5"
                                      class="form-control" placeholder="Enter ProductItem description">{{ old('description', $productitem->description) }}</textarea>
                            @if ($errors->has('description'))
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
                                <option disabled value="A" {{ old('status', $productitem->status) == 'A' ? 'selected' : '' }}>Available</option>
                                <option disabled value="U" {{ old('status', $productitem->status) == 'U' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            <small><em>Availability only reflects the settings in Zeoniq</em></small>
                            @if ($errors->has('status'))
                                <span class="help-block animation-slideDown">{{ $errors->first('status') }}</span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Product Item Prices -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Prices</label>
                        <div class="col-md-9">
                            <div id="prices-container">
                                @foreach($productitem->prices as $index => $price)
                                    <div class="price-group row" style="margin-bottom: 10px;">
                                        <div class="col-sm-5">
                                            <select name="prices[{{ $index }}][uom_id]" class="form-control" required>
                                                <option value="">Select UOM</option>
                                                @foreach($uoms as $uom)
                                                    <option value="{{ $uom->id }}" {{ $price->uom_id == $uom->id ? 'selected' : '' }}>{{ $uom->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-5">
                                            <input type="number" step="0.01" name="prices[{{ $index }}][price]" class="form-control" value="{{ $price->price }}" placeholder="Price" required>
                                        </div>
                                        <div class="col-sm-2">
                                            <button type="button" class="btn btn-danger btn-remove-price"><i class="fa fa-times"></i></button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-success btn-add-price"><i class="fa fa-plus"></i> Add Price</button>
                        </div>
                    </div>

                    <!-- Product Item Images -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Current Images</label>
                        <div class="col-md-9">
                            <div class="row">
                                @foreach ($productitem->images as $image)
                                    <div class="col-xs-4 col-md-3 position-relative" style="margin-bottom: 20px;">
                                        <div style="position: relative;">
                                            <img src="{{ asset($image->image_url) }}" alt="Product Image" class="img-thumbnail preview-image" style="max-width: 100%; display: block; cursor: pointer;" data-full="{{ asset($image->image_url) }}">
                                            <label class="remove-overlay">
                                                <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" class="remove-checkbox" style="display: none;">
                                                <span class="overlay-text"><i class="fa fa-trash"></i> Remove</span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Add New Images -->
                    <div class="form-group">
                        <label class="col-md-3 control-label">Add New Images</label>
                        <div class="col-md-9">
                            <input type="file" name="images[]" class="form-control" multiple>
                            <small class="text-muted">You can upload multiple images. Accepted formats: jpg, jpeg, png.</small>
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

    <div id="imagePreviewModal" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body text-center">
                    <img id="previewImage" src="" alt="Preview" style="width: 100%; max-width: 500px; height: auto;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let priceIndex = {{ $productitem->prices->count() }};
            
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

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.preview-image').forEach(function (image) {
                image.addEventListener('click', function () {
                    const fullImageUrl = image.getAttribute('data-full');
                    document.getElementById('previewImage').src = fullImageUrl;
                    $('#imagePreviewModal').modal('show');
                });
            });

            document.querySelectorAll('.remove-overlay').forEach(function (overlay) {
                overlay.addEventListener('click', function (event) {
                    event.preventDefault();
                    let checkbox = overlay.querySelector('input[type="checkbox"]');
                    checkbox.checked = !checkbox.checked;

                    overlay.querySelector('.overlay-text').style.color = checkbox.checked ? '#f00' : '#000';
                });
            });
        });
    </script>
@endpush
