$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        width: '100%',
        placeholder: 'Select items...'
    });

    // Product Type Selection Handler
    $('input[name="product_type"]').on('change', function() {
        $('.product-selection, .category-selection').addClass('hidden');
        
        if ($(this).val() === 'specific') {
            $('.product-selection').removeClass('hidden');
        } else if ($(this).val() === 'category') {
            $('.category-selection').removeClass('hidden');
        }
    });

    // Location Type Selection Handler
    $('input[name="location_type"]').on('change', function() {
        $('.state-selection, .outlet-selection').addClass('hidden');
        
        if ($(this).val() === 'states') {
            $('.state-selection').removeClass('hidden');
        } else if ($(this).val() === 'outlets') {
            $('.outlet-selection').removeClass('hidden');
        }
    });

    // Usage Type Selection Handler
    $('input[name="usage_type"]').on('change', function() {
        $('.usage-limit').addClass('hidden');
        
        if ($(this).val() === 'limited') {
            $('.usage-limit').removeClass('hidden');
        }
    });

    // Form Validation
    $('#create-voucher-rules, #edit-voucher-rules').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var isValid = true;

        // Reset previous errors
        $('.has-error').removeClass('has-error');
        $('.help-block').remove();

        // Validate voucher selection
        if (!$('#voucher_id').val()) {
            showError($('#voucher_id'), 'Please select a voucher');
            isValid = false;
        }

        // Validate product selection
        if ($('input[name="product_type"]:checked').val() === 'specific' && !$('#product_ids').val()) {
            showError($('#product_ids'), 'Please select at least one product');
            isValid = false;
        }

        // Validate category selection
        if ($('input[name="product_type"]:checked').val() === 'category' && !$('#category_ids').val()) {
            showError($('#category_ids'), 'Please select at least one category');
            isValid = false;
        }

        // Validate location selection
        if ($('input[name="location_type"]:checked').val() === 'states' && !$('#state_ids').val()) {
            showError($('#state_ids'), 'Please select at least one state');
            isValid = false;
        }

        if ($('input[name="location_type"]:checked').val() === 'outlets' && !$('#outlet_ids').val()) {
            showError($('#outlet_ids'), 'Please select at least one outlet');
            isValid = false;
        }

        // Validate usage limit
        if ($('input[name="usage_type"]:checked').val() === 'limited') {
            var limit = $('#per_user_limit').val();
            if (!limit || parseInt(limit) < 1) {
                showError($('#per_user_limit'), 'Please enter a valid usage limit');
                isValid = false;
            }
        }

        if (isValid) {
            var submitBtn = form.find('button[type="submit"]');
            var originalText = submitBtn.html();
            submitBtn.html('<i class="fa fa-spinner fa-spin"></i> Processing...').prop('disabled', true);

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        $.bootstrapGrowl(response.message, {
                            type: 'success',
                            delay: 2500,
                            allow_dismiss: true
                        });

                        // Redirect after a short delay
                        setTimeout(function() {
                            window.location.href = response.redirect;
                        }, 1500);
                    } else {
                        // Show error message
                        $.bootstrapGrowl(response.message, {
                            type: 'danger',
                            delay: 2500,
                            allow_dismiss: true
                        });
                    }
                },
                error: function(xhr) {
                    submitBtn.html(originalText).prop('disabled', false);

                    let message = 'An error occurred while saving the voucher rules.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    
                    $.bootstrapGrowl(message, {
                        type: 'danger',
                        delay: 2500,
                        allow_dismiss: true
                    });
                }
            });
        }
    });

    // Helper function to show validation errors
    function showError(element, message) {
        element.closest('.form-group').addClass('has-error')
            .append('<span class="help-block animation-slideDown">' + message + '</span>');
    }

    // Initialize DataTable for voucher list if present
    if ($('#vouchers-table').length) {
        $('#vouchers-table').dataTable({
            columnDefs: [{ orderable: false, targets: [-1] }],
            pageLength: 20,
            lengthMenu: [[5, 10, 20, 50, -1], [5, 10, 20, 50, 'All']]
        });
    }

    // Stats Modal Handler
    $('.view-stats-btn').on('click', function(e) {
        e.preventDefault();
        var statsUrl = $(this).data('stats-url');
        var modal = $('#statsModal');
        
        // Show loading state
        modal.find('.modal-body').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-3x"></i></div>');
        modal.modal('show');

        // Fetch stats data
        $.ajax({
            url: statsUrl,
            method: 'GET',
            success: function(response) {
                var html = `
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="block">
                                <div class="block-title"><h4>Total Redemptions</h4></div>
                                <h3 class="text-center">${response.total_redemptions}</h3>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="block">
                                <div class="block-title"><h4>Total Discount Amount</h4></div>
                                <h3 class="text-center">RM ${parseFloat(response.total_discount_amount).toFixed(2)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="block">
                        <div class="block-title"><h4>Recent Redemptions</h4></div>
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>`;

                response.recent_redemptions.forEach(function(redemption) {
                    // Construct full name from available parts
                    let customerName = redemption.customer.first_name;
                    if (redemption.customer.middle_name) {
                        customerName += ' ' + redemption.customer.middle_name;
                    }
                    if (redemption.customer.last_name) {
                        customerName += ' ' + redemption.customer.last_name;
                    }
                    
                    html += `
                        <tr>
                            <td>${customerName}</td>
                            <td>${moment(redemption.created_at).format('YYYY-MM-DD HH:mm')}</td>
                            <td>RM ${parseFloat(redemption.applied_discount).toFixed(2)}</td>
                        </tr>`;
                });

                html += `
                            </tbody>
                        </table>
                    </div>`;

                modal.find('.modal-body').html(html);
            },
            error: function() {
                modal.find('.modal-body').html('<div class="alert alert-danger">Failed to load statistics</div>');
            }
        });
    });

    // Add this to your document ready function
    $('#voucher_id').on('change', function() {
        const voucherNo = $(this).val();
        const detailsDiv = $('#voucher-details');
        const detailsContent = $('#voucher-details-content');

        if (!voucherNo) {
            detailsDiv.hide();
            // Clear hidden fields when no voucher selected
            $('#voucher_code, #discount_type, #discount_value, #start_date, #end_date').val('');
            return;
        }

        detailsDiv.show();
        detailsContent.html('<i class="fa fa-spinner fa-spin"></i> Loading voucher details...');

        $.ajax({
            url: sAdminBaseURI + `/zq_vouchers/details/${voucherNo}`,
            method: 'GET',
            success: function(response) {
                console.log('Response:', response); // Debug response

                // Set form hidden fields
                $('#voucher_code').val(response.disc_code);
                
                // Map disc_method to discount_type
                let discountType;
                switch(response.disc_method) {
                    case 'P': discountType = 'percentage'; break;
                    case 'V': discountType = 'fixed'; break;
                    case 'Q': discountType = 'value_per_qty'; break;
                    case 'N': discountType = 'net_per_qty'; break;
                    default: discountType = 'fixed';
                }
                $('#discount_type').val(discountType);
                
                // Set discount value (even if it doesn't exist in response)
                // Default to 0 as a fallback
                $('#discount_value').val(response.disc_value || '0');
                
                // Set dates with proper defaults
                const today = moment().format('YYYY-MM-DD');
                const nextYear = moment().add(1, 'year').format('YYYY-MM-DD');
                
                $('#start_date').val(response.created_at ? moment(response.created_at).format('YYYY-MM-DD') : today);
                $('#end_date').val(response.expiry_date || nextYear);

                // Display voucher details
                let html = `
                    <dl class="dl-horizontal">
                        <dt>Voucher Code:</dt>
                        <dd>${response.disc_code}</dd>
                        
                        <dt>Description:</dt>
                        <dd>${response.disc_desc || '-'}</dd>
                        
                        <dt>Short Description:</dt>
                        <dd>${response.disc_short_desc || '-'}</dd>
                        
                        <dt>Source Flag:</dt>
                        <dd>${getSourceFlagText(response.source_flag)}</dd>
                        
                        <dt>Apply Method:</dt>
                        <dd>${getApplyMethodText(response.apply_method)}</dd>
                        
                        <dt>Discount Method:</dt>
                        <dd>${getDiscMethodText(response.disc_method)}</dd>
                        
                        <dt>Base Flag:</dt>
                        <dd>${getBaseFlagText(response.base_flag)}</dd>
                        
                        <dt>Status:</dt>
                        <dd>${response.inactive_flag ? 'Inactive' : 'Active'}</dd>
                        
                        <dt>Member Flag:</dt>
                        <dd>${getMemberFlagText(response.member_flag)}</dd>
                        
                        <dt>Open Flag:</dt>
                        <dd>${response.open_flag ? 'Yes' : 'No'}</dd>
                        
                        <dt>Customer Credit Flag:</dt>
                        <dd>${response.cust_credit_flag ? 'Yes' : 'No'}</dd>
                        
                        <dt>Created Date:</dt>
                        <dd>${moment(response.created_date).format('DD MMM YYYY')}</dd>
                        
                        <dt>Last Revised:</dt>
                        <dd>${moment(response.last_rev_date).format('DD MMM YYYY')}</dd>
                    </dl>
                `;
                detailsContent.html(html);
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error); // Debug error
                detailsContent.html('<div class="text-danger"><i class="fa fa-warning"></i> Failed to load voucher details</div>');
                // Clear hidden fields on error
                $('#voucher_code, #discount_type, #discount_value, #start_date, #end_date').val('');
            }
        });
    });

    // Helper functions
    function getApplyMethodText(method) {
        switch(method.toString()) {
            case 'I': return 'Item';
            case 'T': return 'Transaction';
            default: return 'N/A';
        }
    }

    function getValueTypeText(type) {
        switch(type.toString()) {
            case '0': return 'Fixed Value (RM)';
            case '1': return 'Percentage (%)';
            case '2': return 'Net Price per Quantity';
            case '3': return 'Value per Quantity';
            default: return 'N/A';
        }
    }

    function getSourceFlagText(flag) {
        switch(flag.toString()) {
            case '0': return 'Discount';
            case '1': return 'Promotion';
            default: return 'N/A';
        }
    }

    function getDiscMethodText(method) {
        switch(method.toString()) {
            case 'P': return 'Percentage';
            case 'V': return 'Value';
            case 'N': return 'Net price per qty (unit price after discount)';
            case 'Q': return 'Value per qty (unit discount value)';
            default: return 'N/A';
        }
    }

    function getBaseFlagText(flag) {
        switch(flag.toString()) {
            case 'N': return 'Net';
            case 'G': return 'Gross';
            default: return 'N/A';
        }
    }

    function getMemberFlagText(flag) {
        switch(flag.toString()) {
            case '0': return 'All';
            case '1': return 'Members only';
            case '2': return 'Non-members only';
            default: return 'N/A';
        }
    }

    // Add form submission debugging
    $('form').on('submit', function(e) {
        // Log form data before submission
        console.log('Form Data:', {
            voucher_code: $('#voucher_code').val(),
            discount_type: $('#discount_type').val(),
            discount_value: $('#discount_value').val(),
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val()
        });
    });
});