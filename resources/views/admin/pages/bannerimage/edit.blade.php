@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.bannerimages.index') }}">BannerImages</a></li>
        <li><span href="javascript:void(0)">Edit BannerImage</span></li>
    </ul>
    <div class="row">
        {{-- {{  Form::open([
            'method' => 'PUT',
            'id' => 'edit-bannerimage',
            'route' => ['admin.bannerimages.update', $bannerimage->id],
            'class' => 'form-horizontal ',
            'files' => TRUE
            ])
        }} --}}

        <form action="{{route('admin.bannerimages.update', $bannerimage->id)}}" id="edit-bannerimage" class="form-horizontal" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit BannerImage "{{$bannerimage->name}}"</strong></h2>
                    </div>
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="bannerimage_name">Name</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="bannerimage_name" name="name"
                                value="{{  Request::old('name') ? : $bannerimage->name }}"
                                placeholder="Enter BannerImage name..">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('product_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="product_id">Product</label>

                        <div class="col-md-9">
                            <select class="form-control" id="product_id" name="product_id"
                                placeholder="Enter Product..">
                                <option value="{{ ($bannerimage->product_id == null || $bannerimage->product_id == 0) ? 'selected' : '' }}">No product</option>
                                {{-- @foreach( getProducts() ?? [] as $field )
                                    <option value="{{$field->id}}" {{$field->id == $bannerimage->product_id ? 'selected' : ''}}>{{$field->name}} [ID: {{$field->code}}]</option>
                                @endforeach --}}
                                @foreach( getProducts() ?? [] as $field )
                                    <option value="{{ $field->id }}"
                                        {{ old('product_id') == $field->id ? 'selected' : '' }}
                                        {{ ($field->status ?? 'U') === 'A' ? '' : 'disabled' }}>
                                        {{ $field->name }} [ID: {{ $field->code }}]{{ ($field->status ?? 'U') === 'A' ? '' : ' (Inactive)' }}
                                    </option>
                                @endforeach
                            </select>
                            @if($errors->has('product_id'))
                                <span class="help-block animation-slideDown">{{ $errors->first('product_id') }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- <div class="form-group{{ $errors->has('slug') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="bannerimage_slug">Slug</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="bannerimage_slug" name="slug"
                                value="{{  Request::old('slug') ? : $bannerimage->slug }}"
                                placeholder="Enter BannerImage slug..">
                            @if($errors->has('slug'))
                                <span class="help-block animation-slideDown">{{ $errors->first('slug') }}</span>
                            @endif
                        </div>
                    </div> --}}
                    <div class="form-group{{ $errors->has('banner_image') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="bannerimage_banner_image">Banner Image</label>
                        <div class="col-md-9">
                            <div class="input-group">
                                <label class="input-group-btn">
                                    <span class="btn btn-primary">
                                        Choose File <input type="file" name="banner_image" style="display: none;">
                                    </span>
                                </label>
                                <input type="text" class="form-control" readonly>
                            </div>
                            @if($errors->has('banner_image'))
                                <span class="help-block animation-slideDown">{{ $errors->first('banner_image') }}</span>
                            @endif
                        </div>
                        <div class="col-md-offset-3 col-md-9">
                            <a href="{{ asset($bannerimage->banner_image) }}" class="zoom img-thumbnail" style="cursor: default !important;" data-toggle="lightbox-image">
                                <img src="{{ $bannerimage->banner_image != '' ? asset($bannerimage->banner_image) : '' }}"
                                    alt="{{ $bannerimage->banner_image != '' ? asset($bannerimage->banner_image) : '' }}"
                                    class="img-responsive center-block" style="max-width: 100px;">
                            </a>
                            <br>
                            <a href="javascript:void(0)" class="btn btn-xs btn-danger remove-image-btn"
                            style="display: {{ $bannerimage->banner_image != '' ? '' : 'none' }};"><i class="fa fa-trash"></i> Remove</a>
                            <input type="hidden" name="remove_banner_image" class="remove-image" value="0">
                        </div>
                    </div>
                    
                    <div class="form-group{{ $errors->has('content') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="bannerimage_content">Content</label>

                        <div class="col-md-9">
                        <textarea id="bannerimage_content" name="content" rows="9" class="form-control"
                                placeholder="Enter BannerImage content..">{!! Request::old('content') ? : $bannerimage->content !!}</textarea>
                            @if($errors->has('content'))
                                <span class="help-block animation-slideDown">{{ $errors->first('content') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('footer_note') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="footer_note">Footer Note</label>

                        <div class="col-md-9">
                        <textarea id="footer_note" name="footer_note" rows="9" class="form-control"
                                placeholder="Enter Footer Note..">{!! Request::old('footer_note') ? : $bannerimage->footer_note !!}</textarea>
                            @if($errors->has('footer_note'))
                                <span class="help-block animation-slideDown">{{ $errors->first('footer_note') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group file-container {{ $errors->has('file') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="bannerimage_file">Footer Icon</label>
                        <div class="col-md-9">
                            <div class="input-group">
                                <label class="input-group-btn">
                                    <span class="btn btn-primary">
                                        Choose File <input type="file" name="file" style="display: none;">
                                    </span>
                                </label>
                                <input type="text" class="form-control" readonly>
                            </div>
                            @if($errors->has('file'))
                                <span class="help-block animation-slideDown">{{ $errors->first('file') }}</span>
                            @endif
                        </div>
                        <div class="col-md-offset-3 col-md-9">
                            <a target="_blank" href="{{ asset($bannerimage->file) }}" class="file-anchor">
                                {{ $bannerimage->file }}
                            </a>
                            <br>
                            <a href="javascript:void(0)" class="btn btn-xs btn-danger remove-file-btn"
                            style="display: {{ $bannerimage->file != '' ? '' : 'none' }};"><i class="fa fa-trash"></i> Remove</a>
                            <input type="hidden" name="remove_file" class="remove-file" value="0">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>

                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active"
                                    value="1" {{ Request::old('is_active') ? : ($bannerimage->is_active ? 'checked' : '') }}>
                                <span></span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-md-3 control-label">Is New?</label>

                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_new" name="is_new"
                                    value="1" {{ Request::old('is_new') ? : ($bannerimage->is_new ? 'checked' : '') }}>
                                <span></span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.bannerimages.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        {{-- {{ Form::close() }} --}}
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/ckeditor/ckeditor.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/bannerimages.js') }}"></script>
@endpush