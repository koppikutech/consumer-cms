@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_sets.index') }}">Menu Sets</a></li>
        <li><span href="javascript:void(0)">View Menu Set</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $menu_set->name }}</h1>
            <h5>{{ $menu_set->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $menu_set->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Menu Set'))
                                <a href="{{ route('admin.menu_sets.edit', $menu_set->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete Menu Set'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-menu_set-btn"
                                   data-original-title="Delete"
                                   data-menu_set-id="{{ $menu_set->id }}"
                                   data-menu_set-route="{{ route('admin.menu_sets.delete', $menu_set->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($menu_set->banner_image) }}" alt="{{ $menu_set->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $menu_set->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/menu_sets.js') }}"></script>
@endpush