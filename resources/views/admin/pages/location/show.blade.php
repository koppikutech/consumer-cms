@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.locations.index') }}">Locations</a></li>
        <li><span href="javascript:void(0)">View Location</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $location->name }}</h1>
            <h5>{{ $location->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $location->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Location'))
                                <a href="{{ route('admin.locations.edit', $location->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Update Location'))
                                <a href="{{ route('admin.locations.room-service.show', $location->id) }}"
                                   class="btn btn-default">
                                    <i class="fa fa-bell"></i> Room Service
                                </a>
                            @endif
                            @if (auth()->user()->can('Delete Location'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-location-btn"
                                   data-original-title="Delete"
                                   data-location-id="{{ $location->id }}"
                                   data-location-route="{{ route('admin.locations.delete', $location->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($location->banner_image) }}" alt="{{ $location->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $location->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/locations.js') }}"></script>
@endpush