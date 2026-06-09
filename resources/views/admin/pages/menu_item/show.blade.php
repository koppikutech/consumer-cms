@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.menu_items.index') }}">Menu Items</a></li>
        <li><span href="javascript:void(0)">View Menu Item</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>{{ $menu_item->name }}</h1>
            <h5>{{ $menu_item->slug }}</h5>
        </div>
    </div>
    <div class="row">
        <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">
            <div class="block block-alt-noborder">
                <article>
                    <h3 class="sub-header text-center"><strong> {{ $menu_item->created_at->format('F d, Y') }} </strong>
                        <div class="btn-group btn-group-xs pull-right">
                            @if (auth()->user()->can('Update Menu Item'))
                                <a href="{{ route('admin.menu_items.edit', $menu_item->id) }}"
                                   data-toggle="tooltip"
                                   title=""
                                   class="btn btn-default"
                                   data-original-title="Edit"><i class="fa fa-pencil"></i> Edit</a>
                            @endif
                            @if (auth()->user()->can('Delete Menu Item'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                   title=""
                                   class="btn btn-xs btn-danger delete-menu_item-btn"
                                   data-original-title="Delete"
                                   data-menu_item-id="{{ $menu_item->id }}"
                                   data-menu_item-route="{{ route('admin.menu_items.delete', $menu_item->id) }}">
                                    <i class="fa fa-times"> Delete</i>
                                </a>
                            @endif
                        </div>
                    </h3>

                    <img src="{{ asset($menu_item->banner_image) }}" alt="{{ $menu_item->banner_image }}" class="img-responsive center-block" style="max-width: 100px;">

                    <p>{!! $menu_item->content !!}</p>
                </article>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/menu_items.js') }}"></script>
@endpush