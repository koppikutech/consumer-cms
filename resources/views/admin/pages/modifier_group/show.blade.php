@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.modifier_groups.index') }}">Modifier Groups</a></li>
        <li><span href="javascript:void(0)">View Modifier Group</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $modifier_group->name }}</h1>
            <h5>{{ $modifier_group->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $modifier_group->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Modifier Group'))
                                <a href="{{ route('admin.modifier_groups.edit', $modifier_group->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete Modifier Group'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-modifier_group-btn"
                                   data-original-title="Delete"
                                   data-modifier_group-id="{{ $modifier_group->id }}"
                                   data-modifier_group-route="{{ route('admin.modifier_groups.delete', $modifier_group->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($modifier_group->banner_image) }}" alt="{{ $modifier_group->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $modifier_group->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/modifier_groups.js') }}"></script>
@endpush