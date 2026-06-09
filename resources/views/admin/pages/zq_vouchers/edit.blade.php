@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.zq_vouchers.index') }}">Discounts</a></li>
        <li><span href="javascript:void(0)">Edit Discount Rules</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.zq_vouchers.update', $voucher->id) }}" id="edit-voucher-form" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <!-- Hidden fields -->
            <input type="hidden" name="discount_type" value="{{ $voucher->discount_type }}">
            <input type="hidden" name="start_date" value="{{ $voucher->start_date }}">
            <input type="hidden" name="end_date" value="{{ $voucher->end_date }}">

            <!-- Debug info - can be removed later -->
            {{-- <div class="alert alert-info small">
                <p><strong>Debug Info:</strong></p>
                <ul>
                    <li>Discount Type: {{ $voucher->discount_type }}</li>
                    <li>Discount Value: {{ $voucher->discount_value }}</li>
                    <li>Start Date: {{ $voucher->start_date }}</li>
                    <li>End Date: {{ $voucher->end_date }}</li>
                    <li>Apply Method: {{ $voucher->apply_method }}</li>
                    <li>Disc Method: {{ $voucher->disc_method }}</li>
                </ul>
            </div> --}}

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Discount Rules "{{ $voucher->code }}"</strong></h2>
                    </div>

                    <!-- Description -->
                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="description">Description</label>
                        <div class="col-md-9">
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter Discount description">{{ $voucher->description }}</textarea>
                            @if($errors->has('description'))
                                <span class="help-block animation-slideDown">{{ $errors->first('description') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Discount Value -->
                    <div class="form-group{{ $errors->has('discount_value') ? ' has-error' : '' }} discount-value-field">
                        <label class="col-md-3 control-label" for="discount_value">Discount Value</label>
                        <div class="col-md-9">
                            <div class="input-group">
                                <input type="number" step="0.01" class="form-control" id="visible_discount_value" name="discount_value" placeholder="Enter discount value" value="{{ old('discount_value', $voucher->discount_value) }}">
                                <span class="input-group-addon" id="discount-type-indicator">
                                    @if($voucher->discount_type === 'percentage')
                                        <i class="fa fa-percent"></i>
                                    @else
                                        <i class="fa fa-money"></i>
                                    @endif
                                </span>
                            </div>
                            <span class="help-block discount-value-help">For percentage discounts, enter value between 0-100. For fixed amount discounts, enter the amount.</span>
                            @if($errors->has('discount_value'))
                                <span class="help-block animation-slideDown">{{ $errors->first('discount_value') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Apply Method -->
                    <div class="form-group{{ $errors->has('apply_method') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Apply Method</label>
                        <div class="col-md-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="apply_method" value="T" {{ $voucher->apply_method === 'T' ? 'checked' : '' }}>
                                    Transaction Level
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="apply_method" value="I" {{ $voucher->apply_method === 'I' ? 'checked' : '' }}>
                                    Item Level
                                </label>
                            </div>
                            @if($errors->has('apply_method'))
                                <span class="help-block animation-slideDown">{{ $errors->first('apply_method') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Discount Method -->
                    <div class="form-group{{ $errors->has('disc_method') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Discount Method</label>
                        <div class="col-md-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="P" {{ $voucher->disc_method === 'P' ? 'checked' : '' }}>
                                    Percentage
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="V" {{ $voucher->disc_method === 'V' ? 'checked' : '' }}>
                                    Fixed Value
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="N" {{ $voucher->disc_method === 'N' ? 'checked' : '' }} disabled>
                                    Net Price per Qty
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="Q" {{ $voucher->disc_method === 'Q' ? 'checked' : '' }} disabled>
                                    Value per Qty
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="F" {{ $voucher->disc_method === 'F' ? 'checked' : '' }} disabled>
                                    Free Item
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="U" {{ $voucher->disc_method === 'U' ? 'checked' : '' }}>
                                    Free Upsize
                                </label>
                            </div>
                            @if($errors->has('disc_method'))
                                <span class="help-block animation-slideDown">{{ $errors->first('disc_method') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Max Discount Amount -->
                    <div class="maximum-discount-amount {{ $voucher->apply_method === 'I' ? 'hidden' : '' }} form-group{{ $errors->has('max_discount_amount') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="max_discount_amount">Maximum Discount Amount</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="max_discount_amount" name="max_discount_amount" placeholder="Enter maximum discount amount" value="{{ $voucher->max_discount_amount }}">
                            @if($errors->has('max_discount_amount'))
                                <span class="help-block animation-slideDown">{{ $errors->first('max_discount_amount') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Min Discount Amount -->
                    <div class="minimum-discount-amount {{ $voucher->apply_method === 'T' ? 'hidden' : '' }} form-group{{ $errors->has('min_discount_amount') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="min_discount_amount">Minimum Discount Amount</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="min_discount_amount" name="min_discount_amount" placeholder="Enter minimum discount amount" value="{{ $voucher->min_discount_amount }}">
                            @if($errors->has('min_discount_amount'))
                                <span class="help-block animation-slideDown">{{ $errors->first('min_discount_amount') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="is-stackable {{ $voucher->apply_method === 'T' ? 'hidden' : '' }} form-group">
                        <label class="col-md-3 control-label">Is Stackable?</label>
                        <div class="col-md-9">
                            <input type="hidden" name="is_stackable" value="{{ $voucher->is_stackable }}">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="isStackable" name="is_stackable"
                                    value="{{ $voucher->is_stackable }}" {{ $voucher->is_stackable ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <!-- Product Rules -->
                    <div class="form-group{{ $errors->has('product_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Product Eligibility</label>
                        <div class="col-md-9">
                            @php
                                $isAllProducts = $voucher->products->count() === 1 && $voucher->products->first()->product_id === null;
                            @endphp
                            <div class="radio">
                                <label>
                                    <input type="radio" name="product_type" value="all" {{ $isAllProducts ? 'checked' : '' }}>
                                    All Products
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="product_type" value="specific" {{ !$isAllProducts ? 'checked' : '' }}>
                                    Specific Products
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Product Selection -->
                    <div class="form-group product-selection {{ $isAllProducts ? 'hidden' : '' }}{{ $errors->has('product_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="product_ids">Select Products</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="product_ids" name="product_ids[]" multiple>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" 
                                        {{ in_array($product->id, $voucher->products->where('product_id', '!=', null)->pluck('product_id')->toArray()) ? 'selected' : '' }}>
                                        {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('product_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('product_ids') }}</span>
                            @endif
                            <span class="help-block product-selection-help"></span>
                        </div>
                    </div>

                    <!-- Location Rules -->
                    <div class="form-group{{ $errors->has('location_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Location Eligibility</label>
                        <div class="col-md-9">
                            @php
                                $locationType = 'all';
                                if ($voucher->locations->where('location_type', 'specific_state')->count() > 0) {
                                    $locationType = 'states';
                                } elseif ($voucher->locations->where('location_type', 'specific_outlet')->count() > 0) {
                                    $locationType = 'outlets';
                                }
                            @endphp
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="all" {{ $locationType === 'all' ? 'checked' : '' }}>
                                    All Locations
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="states" {{ $locationType === 'states' ? 'checked' : '' }}>
                                    Specific States
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="outlets" {{ $locationType === 'outlets' ? 'checked' : '' }}>
                                    Specific Outlets
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- State Selection -->
                    <div class="form-group state-selection {{ $locationType !== 'states' ? 'hidden' : '' }}{{ $errors->has('state_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="state_ids">Select States</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="state_ids" name="state_ids[]" multiple>
                                @foreach($states as $state)
                                    <option value="{{ $state['id'] }}" 
                                        {{ in_array($state['id'], $voucher->locations->where('location_type', 'specific_state')->pluck('state_code')->toArray()) ? 'selected' : '' }}>
                                        {{ $state['name'] }} ({{ $state['id'] }})
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('state_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('state_ids') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Outlet Selection -->
                    <div class="form-group outlet-selection {{ $locationType !== 'outlets' ? 'hidden' : '' }}{{ $errors->has('outlet_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="outlet_ids">Select Outlets</label>
                        <div class="col-md-9">
                            @php
                                $selectedOutletIds = $voucher->locations()
                                    ->where('location_type', 'specific_outlet')
                                    ->pluck('location_id')
                                    ->toArray();
                            @endphp
                            <select class="form-control select2" id="outlet_ids" name="outlet_ids[]" multiple>
                                @foreach($locations as $outlet)
                                    <option value="{{ $outlet->id }}"
                                        {{ in_array($outlet->id, $selectedOutletIds) ? 'selected' : '' }}>
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('outlet_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('outlet_ids') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Usage Rules -->
                    <div class="form-group{{ $errors->has('usage_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Usage Rules</label>
                        <div class="col-md-9">
                            @php
                                $usageType = 'unlimited';
                                if ($voucher->usage_limit === 1) {
                                    $usageType = 'once';
                                } elseif ($voucher->usage_limit > 1) {
                                    $usageType = 'limited';
                                }
                            @endphp
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="unlimited" {{ $usageType === 'unlimited' ? 'checked' : '' }}>
                                    Unlimited Usage Per User
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="once" {{ $usageType === 'once' ? 'checked' : '' }}>
                                    One Time Per User
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="limited" {{ $usageType === 'limited' ? 'checked' : '' }}>
                                    Limited Usage Per User
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Usage Limit -->
                    <div class="form-group usage-limit {{ $usageType !== 'limited' ? 'hidden' : '' }}{{ $errors->has('per_user_limit') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="per_user_limit">Usage Limit Per User</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="per_user_limit" name="per_user_limit" min="1" value="{{ $voucher->usage_limit > 1 ? $voucher->usage_limit : '' }}">
                            @if($errors->has('per_user_limit'))
                                <span class="help-block animation-slideDown">{{ $errors->first('per_user_limit') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Application Rules -->
                    <div class="form-group{{ $errors->has('apply_order') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="apply_order">Discount Application Order</label>
                        <div class="col-md-9">
                            <select class="form-control" id="apply_order" name="apply_order">
                                <option value="highest_to_lowest" {{ $voucher->apply_order === 'highest_to_lowest' ? 'selected' : '' }}>Highest to Lowest Price</option>
                                <option value="lowest_to_highest" {{ $voucher->apply_order === 'lowest_to_highest' ? 'selected' : '' }}>Lowest to Highest Price</option>
                            </select>
                            @if($errors->has('apply_order'))
                                <span class="help-block animation-slideDown">{{ $errors->first('apply_order') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.zq_vouchers.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-check"></i> Update Rules</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        multiple: true,
        closeOnSelect: false, // Prevents the dropdown from closing after selection
        width: '100%'
    }).on('select2:selecting', function(e) {
        // Prevent scroll reset by stopping the native event temporarily
        var scrollTop = $('.select2-results__options').scrollTop();
        setTimeout(function() {
        $('.select2-results__options').scrollTop(scrollTop);
        }, 0);
    });

    // Make entire option row clickable for checkbox toggle
    $(document).on('click', '.select2-results__option', function(e) {
        // Only trigger if not clicked directly on checkbox
        if (!$(e.target).hasClass('select2-result-checkbox')) {
        var checkbox = $(this).find('.select2-result-checkbox');
        checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
        
        // Don't bubble the event - prevents double-toggling
        e.stopPropagation();
        e.preventDefault();
        }
    });

    // Show/hide selections based on radio buttons
    $('input[name="product_type"]').change(function() {
        $('.product-selection').toggleClass('hidden', $(this).val() === 'all');
    });

    $('input[name="location_type"]').change(function() {
        $('.state-selection').toggleClass('hidden', $(this).val() !== 'states');
        $('.outlet-selection').toggleClass('hidden', $(this).val() !== 'outlets');
    });

    $('input[name="usage_type"]').change(function() {
        $('.usage-limit').toggleClass('hidden', $(this).val() !== 'limited');
    });

    $('#isStackable').on('change', function () {
        if ($(this).is(':checked')) {
            console.log('sample');
            $('input[name="is_stackable"]').val('1');
        } else {
            console.log('sample2');
            $('input[name="is_stackable"]').val('0');
        }
    });

    // Handle Item Level apply method
    $('input[name="apply_method"]').change(function() {
        var applyMethod = $(this).val();
        var isInitialLoad = !$(this).data('initialized');

         // Hide the "Maximum Discount Amount" and Show Minimum Discount Amount
            $('.maximum-discount-amount').toggleClass('hidden', applyMethod === 'I');
            $('.minimum-discount-amount').toggleClass('hidden', applyMethod !== 'I');
            $('.is-stackable').toggleClass('hidden', applyMethod !== 'I');
        
        if (applyMethod === 'I') {
            // For Item Level, automatically select "Specific Products" and allow multiple products
            $('input[name="product_type"][value="specific"]').prop('checked', true).trigger('change');
            
            // Hide the "All Products" radio button for Item Level
            $('input[name="product_type"][value="all"]').closest('.radio').hide();
            
            // Show product selection and keep it multiple select
            $('.product-selection').removeClass('hidden');
            $('#product_ids').prop('multiple', true);
            
            // Re-initialize select2 with multiple selection enabled
            $('#product_ids').select2('destroy');
            $('#product_ids').select2({
                multiple: true,
                closeOnSelect: false,
                width: '100%'
            });
            
            // Update the help text
            $('.product-selection-help').text('For Item Level discounts, select one or more products.');
            
            // Disable discount methods that don't work well with Item Level
            // $('input[name="disc_method"][value="F"]').prop('disabled', true);
            // $('input[name="disc_method"][value="N"]').prop('disabled', true);
            // $('input[name="disc_method"][value="Q"]').prop('disabled', true);
            
            // If Free Item, Net Price, or Value per Qty is currently selected, switch to Percentage
            // if ($('input[name="disc_method"]:checked').val() === 'F' || 
            //     $('input[name="disc_method"][value="N"]') {
            //     $('input[name="disc_method"][value="P"]').prop('checked', true).trigger('change');
            // }
        } else {
            // For Transaction Level, restore normal functionality
            $('input[name="product_type"][value="all"]').closest('.radio').show();
            $('#product_ids').prop('multiple', true);
            $('.product-selection-help').text('Select products that are eligible for this discount.');
            
            // Re-enable all discount methods
            // $('input[name="disc_method"]').prop('disabled', false);
        }
        
        // Mark as initialized after first run
        $(this).data('initialized', true);
    });
    
    // Item Level product selection - multiple products allowed
    $('#product_ids').on('change', function() {
        var applyMethod = $('input[name="apply_method"]:checked').val();
        if (applyMethod === 'I') {
            // Multiple products are now allowed for Item Level discounts
            var selectedProducts = $(this).val();
            if (selectedProducts && selectedProducts.length > 0) {
                // Multiple products selection is valid
            }
        }
    });
    
    // Toggle discount value visibility based on discount method
    $('input[name="disc_method"]').change(function() {
        var method = $(this).val();
        var isValueRequired = !(method === 'F'); // Hide for Free Item
        $('.discount-value-field').toggleClass('hidden', !isValueRequired);
        
        // Update the helper text based on the selected method
        if (method === 'U') {
            $('.discount-value-help').text('Enter the price difference between regular and upsized item.');
        } else if (method === 'P') {
            $('.discount-value-help').text('For percentage discounts, enter value between 0-100.');
        } else if (method === 'V' || method === 'N' || method === 'Q') {
            $('.discount-value-help').text('Enter the discount amount in Ringgit Malaysia (RM).');
        }
    });
    
    // Trigger change on page load to set initial state
    $('input[name="disc_method"]:checked').trigger('change');
    
    // Initialize apply method state on page load (without clearing selections)
    var initialApplyMethod = $('input[name="apply_method"]:checked').val();
    if (initialApplyMethod === 'I') {
        // For Item Level, automatically select "Specific Products" and allow multiple products
        $('input[name="product_type"][value="specific"]').prop('checked', true).trigger('change');
        
        // Hide the "All Products" radio button for Item Level
        $('input[name="product_type"][value="all"]').closest('.radio').hide();
        
        // Show product selection and keep it multiple select
        $('.product-selection').removeClass('hidden');
        $('#product_ids').prop('multiple', true);
        
        // Re-initialize select2 with multiple selection enabled
        $('#product_ids').select2('destroy');
        $('#product_ids').select2({
            multiple: true,
            closeOnSelect: false,
            width: '100%'
        });
        
        // Update the help text
        $('.product-selection-help').text('For Item Level discounts, select one or more products.');
        
    }
    
    // Mark as initialized (don't trigger change event to avoid clearing selections)
    $('input[name="apply_method"]:checked').data('initialized', true);

    // Form submission handling
    $('#edit-voucher-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        // Debug - log form data before submit
        console.log('Form data before submit:', {
            'discount_type': formData.get('discount_type'),
            'discount_value': formData.get('discount_value'),
            'apply_method': formData.get('apply_method'),
            'disc_method': formData.get('disc_method'),
            'start_date': formData.get('start_date'),
            'end_date': formData.get('end_date')
        });
        
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Discount rules updated successfully!',
                        icon: 'success',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    }).then(function() {
                        window.location.href = response.redirect || '{{ route("admin.zq_vouchers.index") }}';
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: response.message || 'An error occurred while updating the voucher.',
                        icon: 'error',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            },
            error: function(xhr) {
                var errors = xhr.responseJSON.errors;
                var errorMessage = '';
                
                if (errors) {
                    Object.keys(errors).forEach(function(key) {
                        errorMessage += errors[key][0] + '\n';
                    });
                } else {
                    errorMessage = 'An error occurred while updating the voucher.';
                }
                
                Swal.fire({
                    title: 'Error!',
                    text: errorMessage,
                    icon: 'error',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            }
        });
    });
});
</script>
@endpush

@push('extrastyles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
@endpush 