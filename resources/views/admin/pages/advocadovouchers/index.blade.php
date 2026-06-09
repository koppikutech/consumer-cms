@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Read AdvocadoVouchers'))
    <div class="row text-center">
        <div class="col-sm-12 col-lg-12">
            <a href="{{ route('admin.advocadovouchers.sync') }}" class="widget widget-hover-effect2">
                <div class="widget-extra themed-background">
                    <h4 class="widget-content-light">
                        <strong>Sync</strong>
                        Advocado Vouchers
                    </h4>
                </div>
                <div class="widget-extra-full">
                    <span class="h2 text-primary animation-expandOpen">
                        <i class="fa fa-refresh"></i>
                    </span>
                </div>
            </a>
        </div>
    </div>
    @endif
    <div class="block full">
        <div class="block-title">
            <h2>
                <i class="fa fa-newspaper-o sidebar-nav-icon"></i>
                <strong>AdvocadoVouchers</strong>
            </h2>
        </div>
        @if(session('success'))
            <div class="alert alert-success alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissable">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <p>{{ session('error') }}</p>
            </div>
        @endif
        <div class="table-responsive ">
        <div class="dataTables_wrapper form-inline no-footer">
        
        @include('vendor.pagination.pagination-header', ['route' => 'admin.advocadovouchers.index'])
        
        <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                <tr role="row">
                    <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                        ID</th>
                    <th class="text-center clickable-sort {{ thSortClass('zDiscount') }}"
                        data-url="{{ thSortUrl('zDiscount') }}">Zeoniq Discount</th>
                    <th class="text-center clickable-sort {{ thSortClass('campaign_id') }}"
                        data-url="{{ thSortUrl('campaign_id') }}">Campaign ID</th>
                    <th class="text-center clickable-sort {{ thSortClass('is_welcome_voucher') }}"
                        data-url="{{ thSortUrl('is_welcome_voucher') }}">is Welcome Voucher</th>
                    <th class="text-left clickable-sort {{ thSortClass('item_name') }}"
                        data-url="{{ thSortUrl('item_name') }}">Item Name</th>
                    <th class="text-left clickable-sort {{ thSortClass('description') }}"
                        data-url="{{ thSortUrl('description') }}">Description</th>
                    <th class="text-left clickable-sort {{ thSortClass('name') }}"
                        data-url="{{ thSortUrl('name') }}">Advocado Voucher Name</th>
                    <th class="text-left clickable-sort {{ thSortClass('start_date') }}"
                        data-url="{{ thSortUrl('start_date') }}">Start Date</th>
                    <th class="text-left clickable-sort {{ thSortClass('end_date') }}"
                        data-url="{{ thSortUrl('end_date') }}">End Date</th>
                    <th class="text-left clickable-sort {{ thSortClass('days_to_expire') }}"
                        data-url="{{ thSortUrl('days_to_expire') }}">Days to Expire</th>  
                    <th class="text-left clickable-sort {{ thSortClass('currency') }}"
                        data-url="{{ thSortUrl('currency') }}">Currency</th>  
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($advocadovouchers as $advocadovoucher)
                    <tr data-advocadovouchers-id="{{$advocadovoucher->id}}">
                        <td class="text-center"><strong>{{ $advocadovoucher->id }}</strong></td>
                        <td class="text-center">
                            @if($advocadovoucher->zdiscount_id && $advocadovoucher->zdiscount)
                                <strong>{{ $advocadovoucher->zdiscount->disc_code }} - {{ $advocadovoucher->zdiscount->disc_desc }}</strong>
                            @else
                                <strong class="text-muted">Not mapped</strong>
                            @endif
                        </td>
                        <td class="text-center"><strong>{{ $advocadovoucher->campaign_id }}</strong></td>
                        {{-- if is_welcome_voucher is 1, then show "Yes", else show "No" --}}   
                        <td class="text-center"><strong>{{ $advocadovoucher->is_welcome_voucher == 1 ? 'Yes'.' (Q: '.$advocadovoucher->quantity.')' : 'No'.' (Q: '.$advocadovoucher->quantity.')' }}</strong></td>
                        <td class="text-left"><strong>{{$advocadovoucher->item_name}}</strong></td>
                        <td class="text-left"><strong>{!! str_limit(strip_tags($advocadovoucher->description), 200) !!}</strong></td>
                        <td class="text-left"><strong>{{$advocadovoucher->name}}</strong></td>
                        <td class="text-center">{{ $advocadovoucher->start_date->format('F d, Y') }}</td>
                        <td class="text-center">{{ $advocadovoucher->end_date ?? "" }}</td>
                        <td class="text-center">{{ $advocadovoucher->days_to_expire }}</td>
                        <td class="text-center">{{ $advocadovoucher->currency }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                @if (auth()->user()->can('Read advocadovoucher'))
                                    <a href="{{ route('admin.advocadovouchers.show', $advocadovoucher->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif
                                @if (auth()->user()->can('Read Voucher'))
                                    <button type="button"
                                       class="btn btn-default map-zdiscount-btn"
                                       data-advocadovoucher-id="{{ $advocadovoucher->id }}"
                                       data-original-title="Map Zeoniq Discount"><i class="fa fa-map"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if ($advocadovouchers->count() == 0)
                    <tr>
                        <td colspan="11">No AdvocadoVouchers found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $advocadovouchers, 'hasPage' => $perPage])
        </div>
        </div>
    </div>

    <!-- Map ZDiscount Modal -->
    <div class="modal fade" id="mapZDiscountModal" tabindex="-1" role="dialog" aria-labelledby="mapZDiscountModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="mapZDiscountModalLabel">Map Zeoniq Discount</h4>
                </div>
                <div class="modal-body">
                    <form id="mapZDiscountForm">
                        <input type="hidden" id="advocadoVoucherId" name="advocadoVoucherId">
                        <div class="form-group">
                            <label for="zdiscount_id">Select Zeoniq Discount</label>
                            <select class="form-control select2" id="zdiscount_id" name="zdiscount_id" style="width: 100%;">
                                <option value="">Select a discount</option>
                            </select>
                        </div>
             
                        {{-- create radio button to toggle is_welcome_voucher --}}
                        <div class="form-group">
                            <label for="is_welcome_voucher">Is Welcome Voucher</label>
                            <div class="radio">
                                <label><input type="radio" name="is_welcome_voucher" value="1"> Yes</label>
                                <label><input type="radio" name="is_welcome_voucher" value="0"> No</label>
                            </div>
                        </div>
                        <div class="form-group" id="quantityGroup" style="display: block; !important">
                            <label for="quantity">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-warning" id="resetDiscountMapping">Reset Discount Mapping</button>
                    <button type="button" class="btn btn-primary" id="saveZDiscountMapping">Save mapping</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    @parent
    <script>
        // Global function to open the modal
        function openMapModal(advocadoVoucherId) {
            console.log('Opening modal for ID:', advocadoVoucherId);
            
            // Make sure advocadoVoucherId is a valid value before setting it
            if (!advocadoVoucherId) {
                console.error('Invalid voucher ID');
                alert('Error: Invalid voucher ID');
                return;
            }
            
            // Set the value in the hidden input
            document.getElementById('advocadoVoucherId').value = advocadoVoucherId;
            console.log('Set voucher ID in hidden field:', document.getElementById('advocadoVoucherId').value);
            
            // Open the modal
            $('#mapZDiscountModal').modal('show');
        }

        $(document).ready(function() {
            console.log('Document ready - initializing map ZDiscount functionality');
            
            // Log the number of map buttons found
            console.log('Map buttons found:', $('.map-zdiscount-btn').length);
            
            // Open modal when clicking map button (alternative method)
            $(document).on('click', '.map-zdiscount-btn', function() {
                var advocadoVoucherId = $(this).data('advocadovoucher-id') || $(this).attr('data-advocadovoucher-id');
                console.log('Button clicked, ID from data attribute:', advocadoVoucherId);
                
                if (!advocadoVoucherId) {
                    // Try to get it from the onclick attribute
                    var onclickAttr = $(this).attr('onclick');
                    if (onclickAttr) {
                        var match = onclickAttr.match(/openMapModal\((\d+)\)/);
                        if (match && match[1]) {
                            advocadoVoucherId = match[1];
                            console.log('ID extracted from onclick:', advocadoVoucherId);
                        }
                    }
                }
                
                openMapModal(advocadoVoucherId);
            });

            // Add event listener for welcome voucher radio buttons
            // $(document).on('change', 'input[name="is_welcome_voucher"]', function() {
            //     var isWelcomeVoucher = $(this).val() === '1';
            //     $('#quantityGroup').toggle(isWelcomeVoucher);
                
            //     // Reset quantity to 1 if hiding the field
            //     if (!isWelcomeVoucher) {
            //         $('#quantity').val(1);
            //     }
            // });

            // Initialize select2 when the modal is opened
            $('#mapZDiscountModal').on('shown.bs.modal', function() {
                console.log('Modal opened, initializing select2');
                
                // Destroy if already initialized to prevent duplicates
                if ($('#zdiscount_id').hasClass("select2-hidden-accessible")) {
                    $('#zdiscount_id').select2('destroy');
                }
                
                // Initialize select2 with dropdown parent specified
                $('#zdiscount_id').select2({
                    placeholder: 'Search for a discount',
                    allowClear: true,
                    dropdownParent: $('#mapZDiscountModal'), // Important fix for modals
                    ajax: {
                        url: '{{ route('admin.zdiscounts.search') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term,
                                advocadoVoucherId: $('#advocadoVoucherId').val(),
                                page: params.page
                            };
                        },
                        processResults: function(data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.items,
                                pagination: {
                                    more: (params.page * 30) < data.total_count
                                }
                            };
                        },
                        cache: true
                    },
                    escapeMarkup: function(markup) {
                        return markup;
                    },
                    minimumInputLength: 1,
                    templateResult: formatDiscount,
                    templateSelection: formatDiscountSelection
                });

                // Clear any existing selection first
                $('#zdiscount_id').val(null).trigger('change');

                // Get the current row's data
                var currentRow = $('tr[data-advocadovouchers-id="' + $('#advocadoVoucherId').val() + '"]');
                var currentDiscountCode = currentRow.find('td:eq(1) strong').text().split(' - ')[0];
                
                // Set the is_welcome_voucher radio button based on the current row
                var isWelcomeVoucher = currentRow.find('td:eq(3) strong').text().trim().startsWith('Yes') ? '1' : '0';
                $('input[name="is_welcome_voucher"][value="' + isWelcomeVoucher + '"]').prop('checked', true);
                
                // Show/hide quantity field based on welcome voucher selection
                $('#quantityGroup').toggle(isWelcomeVoucher === '1');

                // Set quantity value if it exists in the current row
                var quantityText = currentRow.find('td:eq(3) strong').text();
                if (quantityText.includes('Q:')) {
                    var quantity = quantityText.match(/Q:\s*(\d+)/)[1];
                    $('#quantity').val(quantity);
                } else {
                    $('#quantity').val(1); // Reset to default if no quantity found
                }
                
                // Only set default if there's an existing valid discount code
                if (currentDiscountCode && currentDiscountCode !== 'Not mapped') {
                    $.ajax({
                        url: '{{ route('admin.zdiscounts.search') }}',
                        dataType: 'json',
                        data: {
                            q: currentDiscountCode,
                            advocadoVoucherId: $('#advocadoVoucherId').val()
                        },
                        success: function(data) {
                            if (data.items && data.items.length > 0) {
                                var defaultOption = data.items[0];
                                var option = new Option(defaultOption.disc_code + ' - ' + defaultOption.disc_desc, defaultOption.id, true, true);
                                $('#zdiscount_id').append(option).trigger('change');
                            }
                        }
                    });
                }
                
                // Focus the select2 input after initialization
                setTimeout(function() {
                    $('.select2-search__field').focus();
                    $('#quantityGroup').toggle(true);

                }, 100);
            });

            function formatDiscount(discount) {
                if (discount.loading) return discount.text;
                var markup = "<div class='select2-result-discount clearfix'>" +
                    "<div class='select2-result-discount__title'>" + discount.disc_code + " - " + discount.disc_desc + "</div>";
                if (discount.disc_short_desc) {
                    markup += "<div class='select2-result-discount__description'>" + discount.disc_short_desc + "</div>";
                }
                markup += "</div>";
                return markup;
            }

            function formatDiscountSelection(discount) {
                return discount.disc_code ? discount.disc_code + " - " + discount.disc_desc : discount.text;
            }

            $('#resetDiscountMapping').on('click', function() {
                var advocadoVoucherId = $('#advocadoVoucherId').val();

                if (!advocadoVoucherId) {
                    alert('Error: Voucher ID is missing.');
                    return;
                }

                $.ajax({
                    url: '{{ route('admin.advocadovouchers.map-zdiscount') }}',
                    type: 'POST',
                    data: {
                        advocadoVoucherId: advocadoVoucherId,
                        zdiscountId: null,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        console.log('Server response:', response);
                        
                        if (response.success) {
                            $('#mapZDiscountModal').modal('hide');
                            
                            // Create and display success message
                            var successAlert = $('<div class="alert alert-success alert-dismissable">' +
                                '<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>' +
                                '<i class="fa fa-check-circle"></i> ' + response.message +
                                '</div>');
                            
                            // Add the alert at the top of the block
                            $('.block-title').after(successAlert);
                            
                            // Scroll to the top to show the message
                            $('html, body').animate({ scrollTop: 0 }, 'slow');
                            
                            // Reload after a short delay to show the message
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        } else {
                            alert(response.message || 'An error occurred while saving the mapping');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', {
                            status: status,
                            error: error,
                            response: xhr.responseText
                        });
                        
                        var errorMessage = 'An error occurred while saving the mapping';
                        
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response && response.message) {
                                errorMessage = response.message;
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                        }
                        
                        alert(errorMessage);
                    }
                });
            });

            // Handle save mapping button click // include saving of is_welcome_voucher
            $('#saveZDiscountMapping').on('click', function() {
                var advocadoVoucherId = $('#advocadoVoucherId').val();
                var zdiscountId = $('#zdiscount_id').val();
                var isWelcomeVoucher = $('input[name="is_welcome_voucher"]:checked').val();
                var quantity = $('#quantity').val();
     
                console.log('Sending mapping request with:', {
                    advocadoVoucherId: advocadoVoucherId,
                    zdiscountId: zdiscountId,
                    isWelcomeVoucher: isWelcomeVoucher,
                    quantity: quantity
                });

                if (!advocadoVoucherId) {
                    alert('Error: Voucher ID is missing.');
                    return;
                }

                if (!zdiscountId) {
                    alert('Please select a Zeoniq Discount');
                    return;
                }

                if (!quantity || quantity < 1) {
                    alert('Please enter a valid quantity (minimum 1)');
                    return;
                }

                $.ajax({
                    url: '{{ route('admin.advocadovouchers.map-zdiscount') }}',
                    type: 'POST',
                    data: {
                        advocadoVoucherId: advocadoVoucherId,
                        zdiscountId: zdiscountId,
                        isWelcomeVoucher: isWelcomeVoucher,
                        quantity: quantity,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        console.log('Server response:', response);
                        
                        if (response.success) {
                            $('#mapZDiscountModal').modal('hide');
                            
                            // Create and display success message
                            var successAlert = $('<div class="alert alert-success alert-dismissable">' +
                                '<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>' +
                                '<i class="fa fa-check-circle"></i> ' + response.message +
                                '</div>');
                            
                            // Add the alert at the top of the block
                            $('.block-title').after(successAlert);
                            
                            // Scroll to the top to show the message
                            $('html, body').animate({ scrollTop: 0 }, 'slow');
                            
                            // Reload after a short delay to show the message
                            setTimeout(function() {
                                location.reload();
                            }, 2000);
                        } else {
                            alert(response.message || 'An error occurred while saving the mapping');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', {
                            status: status,
                            error: error,
                            response: xhr.responseText
                        });
                        
                        var errorMessage = 'An error occurred while saving the mapping';
                        
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response && response.message) {
                                errorMessage = response.message;
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                        }
                        
                        alert(errorMessage);
                    }
                });
            });

            // Clear select2 when modal is closed
            $('#mapZDiscountModal').on('hidden.bs.modal', function() {
                // Destroy select2 when modal is closed to clean up
                if ($('#zdiscount_id').hasClass("select2-hidden-accessible")) {
                    $('#zdiscount_id').select2('destroy');
                }
            });
        });

    </script>
@endpush

@push('extrastyles')
<style>
    /* Fix z-index issues with select2 in modals */
    .select2-container {
        z-index: 100000;
    }
    
    /* Ensure select2 dropdown doesn't get cut off */
    .select2-dropdown {
        z-index: 100001;
    }
    
    /* Make sure the select2 input is visible and clickable */
    .select2-search__field {
        width: 100% !important;
    }
</style>
@endpush