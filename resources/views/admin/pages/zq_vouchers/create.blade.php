@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.zq_vouchers.index') }}">Discounts</a></li>
        <li><span href="javascript:void(0)">Create Discount Rules</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.zq_vouchers.store') }}" id="create-voucher-rules" class="form-horizontal" method="POST">
            @csrf

            <!-- Voucher Selection -->
            <input type="hidden" name="voucher_code" id="voucher_code">
            
            <!-- These values will be set via JavaScript when voucher is selected -->
            <input type="hidden" name="discount_type" id="discount_type">
            <input type="hidden" name="discount_value" id="discount_value">
            <input type="hidden" name="start_date" id="start_date">
            <input type="hidden" name="end_date" id="end_date">

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Create New Discount Rules</strong></h2>
                    </div>

                    <!-- Voucher Selection -->
                    <div class="form-group{{ $errors->has('voucher_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="voucher_id">Select Discount</label>
                        <div class="col-md-9">
                            <select class="form-control" id="voucher_id" name="voucher_id">
                                <option disabled selected value="">Select a voucher...</option>
                                @foreach($vouchers as $voucher)
                                    <option value="{{ $voucher->disc_code }}">
                                        {{ $voucher->disc_code }} - {{ $voucher->disc_desc }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('voucher_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('voucher_id') }}</span>
                            @endif
                            
                            <!-- Add this div for voucher details -->
                            <div id="voucher-details" class="help-block animation-fadeIn" style="display: none; margin-top: 10px;">
                                <div class="alert alert-info">
                                    <h4 class="alert-heading"><i class="fa fa-info-circle"></i> Discount Details</h4>
                                    <div id="voucher-details-content"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- After voucher selection and before product rules -->
                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="description">Description</label>
                        <div class="col-md-9">
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter Discount description"></textarea>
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
                                <input type="number" step="0.01" class="form-control" id="visible_discount_value" name="discount_value" placeholder="Enter discount value" value="{{ old('discount_value', 0) }}">
                                <span class="input-group-addon" id="discount-type-indicator">
                                    <i class="fa fa-percent"></i>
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
                                    <input type="radio" name="apply_method" value="T" checked>
                                    Transaction Level
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="apply_method" value="I">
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
                                    <input type="radio" name="disc_method" value="P" checked>
                                    Percentage
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="V">
                                    Fixed Value
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="N" disabled>
                                    Net Price per Qty
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="Q" disabled>
                                    Value per Qty
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="F" disabled>
                                    Free Item
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disc_method" value="U">
                                    Free Upsize
                                </label>
                            </div>
                            @if($errors->has('disc_method'))
                                <span class="help-block animation-slideDown">{{ $errors->first('disc_method') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="maximum-discount-amount form-group{{ $errors->has('max_discount_amount') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="max_discount_amount">Maximum Discount Amount</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="max_discount_amount" name="max_discount_amount" placeholder="Enter maximum discount amount" value="0">
                            @if($errors->has('max_discount_amount'))
                                <span class="help-block animation-slideDown">{{ $errors->first('max_discount_amount') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="minimum-discount-amount hidden form-group{{ $errors->has('min_discount_amount') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="min_discount_amount">Minimum Discount Amount</label>
                        <div class="col-md-9">
                            <input type="number" step="0.01" class="form-control" id="min_discount_amount" name="min_discount_amount" placeholder="Enter minimum discount amount" value="0">
                            @if($errors->has('min_discount_amount'))
                                <span class="help-block animation-slideDown">{{ $errors->first('min_discount_amount') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="is-stackable hidden form-group">
                        <label class="col-md-3 control-label">Is Stackable?</label>
                        <div class="col-md-9">
                            <input type="hidden" name="is_stackable">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="isStackable" name="is_stackable"
                                    value="1" checked>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <!-- Product Rules -->
                    <div class="form-group{{ $errors->has('product_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Product Eligibility</label>
                        <div class="col-md-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="product_type" value="all" checked>
                                    All Products
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="product_type" value="specific">
                                    Specific Products
                                </label>
                            </div>
                            {{-- <div class="radio">
                                <label>
                                    <input type="radio" name="product_type" value="category">
                                    Product Categories
                                </label>
                            </div> --}}
                        </div>
                    </div>

                    <!-- Product Selection (Hidden by default) -->
                    <div class="form-group product-selection hidden{{ $errors->has('product_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="product_ids">Select Products</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="product_ids" name="product_ids[]" multiple>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('product_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('product_ids') }}</span>
                            @endif
                            <span class="help-block product-selection-help"></span>
                        </div>
                    </div>

                    <!-- Category Selection (Hidden by default) -->
                    <div class="form-group category-selection hidden{{ $errors->has('category_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="category_ids">Select Categories</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="category_ids" name="category_ids[]" multiple>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('category_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('category_ids') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Location Rules -->
                    <div class="form-group{{ $errors->has('location_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label">Location Eligibility</label>
                        <div class="col-md-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="all" checked>
                                    All Locations
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="states">
                                    Specific States
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="location_type" value="outlets">
                                    Specific Outlets
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- State Selection (Hidden by default) -->
                    <div class="form-group state-selection hidden{{ $errors->has('state_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="state_ids">Select States</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="state_ids" name="state_ids[]" multiple>
                                @foreach($states as $state)
                                    <option value="{{ $state['id'] }}">{{ $state['name'] }} ({{ $state['id'] }})</option>
                                @endforeach
                            </select>
                            @if($errors->has('state_ids'))
                                <span class="help-block animation-slideDown">{{ $errors->first('state_ids') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Outlet Selection (Hidden by default) -->
                    <div class="form-group outlet-selection hidden{{ $errors->has('outlet_ids') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="outlet_ids">Select Outlets</label>
                        <div class="col-md-9">
                            <select class="form-control select2" id="outlet_ids" name="outlet_ids[]" multiple>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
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
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="unlimited" checked>
                                    Unlimited Usage Per User
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="once">
                                    One Time Per User
                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="usage_type" value="limited">
                                    Limited Usage Per User
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Usage Limit (Hidden by default) -->
                    <div class="form-group usage-limit hidden{{ $errors->has('per_user_limit') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="per_user_limit">Usage Limit Per User</label>
                        <div class="col-md-9">
                            <input type="number" class="form-control" id="per_user_limit" name="per_user_limit" min="1">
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
                                <option value="highest_to_lowest">Highest to Lowest Price</option>
                                <option value="lowest_to_highest">Lowest to Highest Price</option>
                            </select>
                            @if($errors->has('apply_order'))
                                <span class="help-block animation-slideDown">{{ $errors->first('apply_order') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.zq_vouchers.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-check"></i> Create Rules</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/zq_vouchers.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
    $(document).ready(function() {
        // Initialize select2 for all elements with the select2 class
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

        $('#isStackable').on('change', function () {
            if ($(this).is(':checked')) {
                $('input[name="is_stackable"]').val('1');
            } else {
                $('input[name="is_stackable"]').val('0');
            }
        });
        
        // Special handling for voucher selection - only allow single selection
        $('#voucher_id').select2({
            multiple: false,
            closeOnSelect: true,
            width: '100%'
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
        
        // Toggle product selection based on product type
        $('input[name="product_type"]').change(function() {
            $('.product-selection').toggleClass('hidden', $(this).val() === 'all');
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
                $('#is_stackable').prop("checked", true);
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
                
                // Disable other discount methods that don't work well with Item Level
                // $('input[name="disc_method"][value="F"]').prop('disabled', true);
                // $('input[name="disc_method"][value="U"]').prop('disabled', true);
                // $('input[name="disc_method"][value="N"]').prop('disabled', true);
                // $('input[name="disc_method"][value="Q"]').prop('disabled', true);
                
                // If Free Item, Free Upsize, Net Price, or Value per Qty is currently selected, switch to Percentage
                // if ($('input[name="disc_method"]:checked').val() === 'F' || $('input[name="disc_method"]:checked').val() === 'U' || 
                //     $('input[name="disc_method"]:checked').val() === 'N' || $('input[name="disc_method"]:checked').val() === 'Q') {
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
        
        // Toggle location fields based on location type
        $('input[name="location_type"]').change(function() {
            var locationType = $(this).val();
            $('.state-selection').toggleClass('hidden', locationType !== 'states');
            $('.outlet-selection').toggleClass('hidden', locationType !== 'outlets');
        });
        
        // Toggle usage limit field based on usage type
        $('input[name="usage_type"]').change(function() {
            $('.usage-limit').toggleClass('hidden', $(this).val() !== 'limited');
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
    });
    </script>
@endpush

@push('extrastyles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
@endpush 