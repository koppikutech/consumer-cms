@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.customers.index') }}">Customers</a></li>
        <li><span href="javascript:void(0)">View Customer</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $customer->name }}</h1>
            <h5>{{ $customer->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $customer->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Customer'))
                                <a href="{{ route('admin.customers.edit', $customer->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete Customer'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-customer-btn"
                                   data-original-title="Delete"
                                   data-customer-id="{{ $customer->id }}"
                                   data-customer-route="{{ route('admin.customers.delete', $customer->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($customer->banner_image) }}" alt="{{ $customer->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $customer->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/customers.js') }}"></script>
@endpush