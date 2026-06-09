@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Read Voucher'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.zq_vouchers.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Create New</strong>
                            Discount Rules
                        </h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-primary animation-expandOpen">
                            <i class="fa fa-plus"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    @endif

    <div class="block full">
        <div class="block-title">
            <h2>
                <i class="fa fa-ticket sidebar-nav-icon"></i>
                <strong>Discounts</strong>
            </h2>
        </div>
        <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
        
            @include('vendor.pagination.pagination-header', ['route' => 'admin.zq_vouchers.index'])
            
            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                <tr role="row">
                    <th class="text-center">Code</th>
                    <th class="text-center">Description</th>
                    <th class="text-center">Discount Method</th>
                    <th class="text-center">Apply Method</th>
                    <th class="text-center">Rules</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($vouchers as $voucher)
                    <tr data-voucher-id="{{$voucher->id}}">
                        <td class="text-center"><strong>{{ $voucher->code }}</strong></td>
                        <td class="text-center">{{ $voucher->description }}</td>
                        <td class="text-center">
                            @php
                                $discMethodLabel = '';
                                switch($voucher->disc_method) {
                                    case 'P': $discMethodLabel = 'Percentage'; break;
                                    case 'V': $discMethodLabel = 'Value'; break;
                                    case 'N': $discMethodLabel = 'Net price per qty'; break;
                                    case 'Q': $discMethodLabel = 'Value per qty'; break;
                                    case 'F': $discMethodLabel = 'Free Item'; break;
                                    case 'U': $discMethodLabel = 'Free Upsize'; break;
                                    default: $discMethodLabel = 'N/A';
                                }
                            @endphp
                            {{ $discMethodLabel }}
                            @if($voucher->max_discount_amount > 0)
                                <br><small>(Max: RM {{ number_format($voucher->max_discount_amount, 2) }})</small>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $applyMethodLabel = '';
                                switch($voucher->apply_method) {
                                    case 'I': $applyMethodLabel = 'Item'; break;
                                    case 'T': $applyMethodLabel = 'Transaction'; break;
                                    default: $applyMethodLabel = 'N/A';
                                }
                            @endphp
                            {{ $applyMethodLabel }}
                        </td>
                        <td class="text-center">
                            @if($voucher->products->count() > 0 || $voucher->locations->count() > 0)
                                <small>
                                    @if($voucher->products->count() === 1 && $voucher->products->first()->product_id === null)
                                        <strong>Products:</strong> All Products<br>
                                    @elseif($voucher->products->count() > 0)
                                        <strong>Products:</strong> {{ $voucher->products->where('product_id', '!=', null)->count() }} selected<br>
                                    @endif
                                    @if($voucher->locations->count() === 1 && $voucher->locations->first()->location_type === 'all')
                                        <strong>Locations:</strong> All Locations<br>
                                    @elseif($voucher->locations->where('location_type', 'specific_state')->count() > 0)
                                        <strong>Locations:</strong> {{ $voucher->locations->where('location_type', 'specific_state')->count() }} state(s) selected<br>
                                    @elseif($voucher->locations->where('location_type', 'specific_outlet')->count() > 0)
                                        <strong>Locations:</strong> {{ $voucher->locations->where('location_type', 'specific_outlet')->count() }} outlet(s) selected<br>
                                    @endif
                                    <strong>Member:</strong> 
                                    @php
                                        $memberFlagLabel = '';
                                        switch($voucher->member_flag) {
                                            case 0: $memberFlagLabel = 'All'; break;
                                            case 1: $memberFlagLabel = 'Members only'; break;
                                            case 2: $memberFlagLabel = 'Non-members only'; break;
                                            default: $memberFlagLabel = 'All';
                                        }
                                    @endphp
                                    {{ $memberFlagLabel }}
                                </small>
                            @else
                                <span class="label label-info">No Rules Set</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="label label-{{ $voucher->status === 'active' ? 'success' : 'danger' }}">
                                {{ ucfirst($voucher->status) }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                <a href="javascript:void(0)"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default view-stats-btn"
                                   data-original-title="View Stats"
                                   data-voucher-id="{{ $voucher->id }}"
                                   data-stats-url="{{ route('admin.zq_vouchers.stats', $voucher->id) }}">
                                    <i class="fa fa-bar-chart"></i>
                                </a>
                                @if (auth()->user()->can('Read Voucher'))
                                    <a href="{{ route('admin.zq_vouchers.edit', $voucher->id) }}"
                                        data-toggle="tooltip"
                                        title=""
                                        class="btn btn-default"
                                        data-original-title="Edit Rules"><i class="fa fa-pencil"></i></a>
                                        
                                    <button class="btn btn-xs btn-danger" 
                                            onclick="deleteVoucher({{ $voucher->id }}, '{{ $voucher->code }}')"
                                            data-toggle="tooltip" 
                                            title="Delete Voucher">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if ($vouchers->count() == 0)
                    <tr>
                        <td colspan="8">No Discount Rules found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $vouchers, 'hasPage' => $perPage])
            
        </div>
        </div>
       
    </div>

    <!-- Stats Modal -->
    <div class="modal fade" id="statsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                    <h4 class="modal-title">Voucher Statistics</h4>
                </div>
                <div class="modal-body">
                    <!-- Stats content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/zq_vouchers.js') }}"></script>
    <script>
    function deleteVoucher(voucherId, voucherCode) {
        Swal.fire({
            title: 'Are you sure?',
            text: `Do you want to delete voucher "${voucherCode}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('admin/zq_vouchers') }}/${voucherId}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: 'Success!',
                                text: 'Voucher deleted successfully!',
                                icon: 'success',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000
                            }).then(function() {
                                // Reload the page or remove the row
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error!',
                                text: response.message,
                                icon: 'error',
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 3000
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Failed to delete voucher',
                            icon: 'error',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                });
            }
        });
    }
    </script>
@endpush 