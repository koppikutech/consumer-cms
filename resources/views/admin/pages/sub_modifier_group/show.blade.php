@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.sub_modifier_groups.index') }}">Sub Modifier Groups</a></li>
        <li><span href="javascript:void(0)">View Sub Modifier Group</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $sub_modifier_group->name }}</h1>
            <h5>{{ $sub_modifier_group->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $sub_modifier_group->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Sub Modifier Group'))
                                <a href="{{ route('admin.sub_modifier_groups.edit', $sub_modifier_group->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete Sub Modifier Group'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-sub_modifier_group-btn"
                                   data-original-title="Delete"
                                   data-sub_modifier_group-id="{{ $sub_modifier_group->id }}"
                                   data-sub_modifier_group-route="{{ route('admin.sub_modifier_groups.delete', $sub_modifier_group->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($sub_modifier_group->banner_image) }}" alt="{{ $sub_modifier_group->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $sub_modifier_group->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/sub_modifier_groups.js') }}"></script>
@endpush