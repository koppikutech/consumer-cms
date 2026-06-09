@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create Currency'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.currencies.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            Currency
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
                <i class="fa fa-money sidebar-nav-icon"></i>
                <strong>Currencies</strong>
            </h2>
        </div>

        <div class="alert alert-info alert-dismissable currency-empty {{ $currencies->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No Currencies found.
        </div>

        <div class="table-responsive {{ $currencies->count() == 0 ? 'johnCena' : '' }}">
            <table id="currencies-table" class="table table-bordered table-striped table-vcenter">
                <thead>
                <tr role="row">
                    <th class="text-center">ID</th>
                    <th class="text-center">Code</th>
                    <th class="text-center">Name</th>
                    <th class="text-center">Exchange Rate</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Date Created</th>
                    <th class="text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                @foreach($currencies as $currency)
                    <tr data-currency-id="{{ $currency->id }}">
                        <td class="text-center"><strong>{{ $currency->id }}</strong></td>
                        <td class="text-center">{{ $currency->code }}</td>
                        <td class="text-center">{{ $currency->name }}</td>
                        <td class="text-center">{{ number_format($currency->exchange_rate, 6) }}</td>
                        <td class="text-center">{{ $currency->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="text-center">{{ $currency->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read Currency'))
                                    <a href="{{ route('admin.currencies.show', $currency->id) }}"
                                       data-toggle="tooltip"
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update Currency'))
                                    <a href="{{ route('admin.currencies.edit', $currency->id) }}"
                                       data-toggle="tooltip"
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete Currency'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       class="btn btn-xs btn-danger delete-currency-btn"
                                       data-original-title="Delete"
                                       data-currency-id="{{ $currency->id }}"
                                       data-currency-route="{{ route('admin.currencies.delete', $currency->id) }}">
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
    <script type="text/javascript" src="{{ asset('public/js/libraries/currencies.js') }}"></script>
@endpush
