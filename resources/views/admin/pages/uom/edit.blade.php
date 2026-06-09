@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.uoms.index') }}">UOMs</a></li>
        <li><span href="javascript:void(0)">Edit UOM</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.uoms.update', $uom->id) }}" id="edit-uom" class="form-horizontal" method="POST">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit UOM "{{ $uom->name }}"</strong></h2>
                    </div>

                    <!-- Code Field -->
                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="uom_code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="uom_code" name="code"
                                value="{{ old('code', $uom->code) }}"
                                placeholder="Enter UOM code..">
                            @if($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Name Field -->
                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="uom_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="uom_name" name="name"
                                value="{{ old('name', $uom->name) }}"
                                placeholder="Enter UOM name..">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.uoms.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>

        </form>
    </div>
@endsection
