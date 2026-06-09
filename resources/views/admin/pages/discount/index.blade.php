@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create Discount'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.discounts.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            Discount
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
                <strong>Discounts</strong>
            </h2>
        </div>
        <div class="alert alert-info alert-dismissable discount-empty {{$discounts->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No Discounts found.
        </div>
        <div class="table-responsive {{$discounts->count() == 0 ? 'johnCena' : '' }}">
            <table id="discounts-table" class="table table-bordered table-striped table-vcenter">
                <thead>
                <tr role="row">
                    <th class="text-center">ID</th>
                    <th class="text-center">Code</th>
                    <th class="text-left">Description</th>
                    <th class="text-left">Discount Type</th>
                    <th class="text-left">Amount</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Date Created</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($discounts as $discount)
                    <tr data-discount-id="{{$discount->id}}">
                        <td class="text-center"><strong>{{ $discount->id }}</strong></td>
                        <td class="text-center"><strong>{{ $discount->code }}</strong></td>
                        <td class="text-left">{{ str_limit(strip_tags($discount->description), 50) }}</td>
                        <td class="text-left">{{ $discount->discount_type }}</td>
                        <td class="text-left">{{ $discount->amount }}</td>
                        <td class="text-center">{{ $discount->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="text-center">{{ $discount->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Discount'))
                                    <a href="{{ route('admin.discounts.show', $discount->id) }}"
                                       data-toggle="tooltip"
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Discount'))
                                    <a href="{{ route('admin.discounts.edit', $discount->id) }}"
                                       data-toggle="tooltip"
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Discount'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       class="btn btn-xs btn-danger delete-discount-btn"
                                       data-original-title="Delete"
                                       data-discount-id="{{ $discount->id }}"
                                       data-discount-route="{{ route('admin.discounts.delete', $discount->id) }}">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/discounts.js') }}"></script>
@endpush
