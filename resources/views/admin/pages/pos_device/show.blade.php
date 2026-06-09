@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.pos_devices.index') }}">POS Devices</a></li>
        <li><span href="javascript:void(0)">View POS Device</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $pos_device->name }}</h1>
            <h5>{{ $pos_device->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $pos_device->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update POS Device'))
                                <a href="{{ route('admin.pos_devices.edit', $pos_device->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete POS Device'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-pos_device-btn"
                                   data-original-title="Delete"
                                   data-pos_device-id="{{ $pos_device->id }}"
                                   data-pos_device-route="{{ route('admin.pos_devices.delete', $pos_device->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($pos_device->banner_image) }}" alt="{{ $pos_device->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $pos_device->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/pos_devices.js') }}"></script>
@endpush