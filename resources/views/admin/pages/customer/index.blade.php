@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Customer'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <a href="{{ route('admin.customers.create') }}" class="widget widget-hover-effect2">
            <div class="widget-extra themed-background">
                <h4 class="widget-content-light">
                    <strong>Add New</strong> Customer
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
            <i class="fa fa-newspaper-o sidebar-nav-icon"></i>
            <strong>Customers</strong>
        </h2>
    </div>

    <form class="form-inline mb-3">
        <label for="date_of_birth">Select Birth Month:</label>
        <select class="form-control" id="date_of_birth" required>
            <option value="All">All</option>
            @foreach(range(1, 12) as $month)
            <option value="{{ $month }}">{{ date('F', mktime(0, 0, 0, $month, 1)) }}</option>
            @endforeach
        </select>

        <a href="#" id="export-btn" class="btn btn-success" style="margin-left: 10px;">
            <i class="fa fa-download"></i> Export CSV
        </a>
    </form>

    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">
            @include('vendor.pagination.pagination-header', ['route' => 'admin.customers.index'])

            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                    <tr role="row">
                        <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('crm_id') }}"
                            data-url="{{ thSortUrl('crm_id') }}">CRM ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('first_name') }}"
                            data-url="{{ thSortUrl('first_name') }}">First Name</th>
                        <th class="text-left clickable-sort {{ thSortClass('last_name') }}"
                            data-url="{{ thSortUrl('last_name') }}">Last Name</th>
                        <th class="text-left clickable-sort {{ thSortClass('email') }}"
                            data-url="{{ thSortUrl('email') }}">Email</th>
                        <th class="text-left clickable-sort {{ thSortClass('mobile_no') }}"
                            data-url="{{ thSortUrl('mobile_no') }}">Mobile No</th>
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $customer)
                    <tr data-customer-id="{{ $customer->id }}">
                        <td class="text-center"><strong>{{ $customer->id }}</strong></td>
                        <td class="text-center">{{ $customer->crm_id }}</td>
                        <td class="text-center">{{ $customer->first_name }}</td>
                        <td class="text-center">{{ $customer->last_name }}</td>
                        <td class="text-center">{{ $customer->email }}</td>
                        <td class="text-center">{{ $customer->mobile_no }}</td>
                        <td class="text-center">{{ $customer->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Customer'))
                                        <a href="{{ route('admin.customers.show', $customer->id) }}" class="btn
                                btn-default" data-toggle="tooltip" title="View">
                                <i class="fa fa-eye"></i>
                                </a>
                                @endif --}}
                                @if (auth()->user()->can('Update Customer'))
                                <a href="{{ route('admin.customers.edit', $customer->id) }}" class="btn btn-default"
                                    data-toggle="tooltip" title="Edit">
                                    <i class="fa fa-pencil"></i>
                                </a>
                                @endif
                                @if (auth()->user()->can('Delete Customer'))
                                <a href="javascript:void(0)" class="btn btn-xs btn-danger delete-customer-btn"
                                    data-customer-id="{{ $customer->id }}"
                                    data-customer-route="{{ route('admin.customers.delete', $customer->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($customers->count() == 0)
                    <tr>
                        <td colspan="8">No Customers found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $customers, 'hasPage' => $perPage])

        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/customers.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const monthSelect = document.getElementById('date_of_birth');
        const exportBtn = document.getElementById('export-btn');
        exportBtn.href = "customer-dob-export/All";
        function updateExportUrl() {
            const selectedMonth = monthSelect.value;
            if (selectedMonth) {
                // Use full URL to avoid route() error
                exportBtn.href = "customer-dob-export/" + selectedMonth;
            } else {
                exportBtn.href = "customer-dob-export/All";
            }
        }

        // Watch for dropdown change
        monthSelect.addEventListener('change', updateExportUrl);
    });
</script>
@endpush