@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create BannerImage'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.bannerimages.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            BannerImage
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
                <strong>BannerImages</strong>
            </h2>
        </div>
        <div class="alert alert-info alert-dismissable bannerimage-empty {{$bannerimages->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No BannerImages found.
        </div>
        <div class="table-responsive {{$bannerimages->count() == 0 ? 'johnCena' : '' }}">
            <table id="bannerimages-table" class="table table-bordered table-striped table-vcenter">
                <thead>
                <tr role="row">
                    <th class="text-center" style="width: 50px;">
                        Order
                    </th>
                    <th class="text-center">
                        ID
                    </th>
                    <th class="text-center">
                        Name
                    </th>
                    <th class="text-left">
                        Slug
                    </th>
                    <th class="text-left">
                        Content
                    </th>
                    <th class="text-center">
                        Date Created
                    </th>
                    <th class="text-center">
                        Action
                    </th>
                </tr>
                </thead>
                <tbody class="sortable">
                @foreach($bannerimages as $bannerimage)
                    <tr data-bannerimage-id="{{$bannerimage->id}}">
                        <td class="text-center handle" style="cursor: move;">
                            <i class="fa fa-bars"></i>
                        </td>
                        <td class="text-center"><strong>{{ $bannerimage->id }}</strong></td>
                        <td class="text-center"><strong>{{ $bannerimage->name }}</strong></td>
                        <td class="text-left">
                            {{$bannerimage->footer_note}}
                        </td>
                        <td class="text-left">{!! str_limit(strip_tags($bannerimage->content), 50) !!}</td>
                        <td class="text-center">{{ $bannerimage->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read BannerImage'))
                                    <a href="{{ route('admin.bannerimages.show', $bannerimage->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update BannerImage'))
                                    <a href="{{ route('admin.bannerimages.edit', $bannerimage->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete BannerImage'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       title=""
                                       class="btn btn-xs btn-danger delete-bannerimage-btn"
                                       data-original-title="Delete"
                                       data-bannerimage-id="{{ $bannerimage->id }}"
                                       data-bannerimage-route="{{ route('admin.bannerimages.delete', $bannerimage->id) }}">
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
    <script type="text/javascript" src="{{ asset('public/js/libraries/bannerimages.js') }}"></script>
@endpush