@extends('admin.layouts.base')

@section('content')
    @if (auth()->user()->can('Create UOM'))
        <div class="row text-center">
            <div class="col-sm-12 col-lg-12">
                <a href="{{ route('admin.uoms.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light">
                            <strong>Add New</strong>
                            UOM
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
                <strong>UOMS</strong>
            </h2>
        </div>
        <div class="alert alert-info alert-dismissable uom-empty {{$uoms->count() == 0 ? '' : 'johnCena' }}">
            <i class="fa fa-info-circle"></i> No UOMS found.
        </div>
        <div class="table-responsive {{$uoms->count() == 0 ? 'johnCena' : '' }}">
            <table id="uoms-table" class="table table-bordered table-striped table-vcenter">
                <thead>
                <tr role="row">
                    <th class="text-center">
                        ID
                    </th>
                    <th class="text-center">
                        Code
                    </th>
                    <th class="text-left">
                        Name
                    </th>
                    <th class="text-center">
                        Date Created
                    </th>
                    <th class="text-center">
                        Action
                    </th>
                </tr>
                </thead>
                <tbody>
                @foreach($uoms as $uom)
                    <tr data-uom-id="{{$uom->id}}">
                        <td class="text-center"><strong>{{ $uom->id }}</strong></td>
                        <td class="text-center"><strong>{{ $uom->code }}</strong></td>
                        <td class="text-center"><strong>{{ $uom->name }}</strong></td>
                        <td class="text-center">{{ $uom->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                {{-- @if (auth()->user()->can('Read UOM'))
                                    <a href="{{ route('admin.uoms.show', $uom->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="View"><i class="fa fa-eye"></i></a>
                                @endif --}}
                                @if (auth()->user()->can('Update UOM'))
                                    <a href="{{ route('admin.uoms.edit', $uom->id) }}"
                                       data-toggle="tooltip"
                                       title=""
                                       class="btn btn-default"
                                       data-original-title="Edit"><i class="fa fa-pencil"></i></a>
                                @endif
                                @if (auth()->user()->can('Delete UOM'))
                                    <a href="javascript:void(0)" data-toggle="tooltip"
                                       title=""
                                       class="btn btn-xs btn-danger delete-uom-btn"
                                       data-original-title="Delete"
                                       data-uom-id="{{ $uom->id }}"
                                       data-uom-route="{{ route('admin.uoms.delete', $uom->id) }}">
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
    <script type="text/javascript" src="{{ asset('public/js/libraries/uoms.js') }}"></script>
@endpush