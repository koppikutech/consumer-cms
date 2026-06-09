@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.discounts.index') }}">Discounts</a></li>
        <li><span href="javascript:void(0)">Edit Discount</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.discounts.update', $discount->id) }}" id="edit-discount" class="form-horizontal" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Edit Discount "{{ $discount->code }}"</strong></h2>
                    </div>

                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="discount_code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="discount_code" name="code"
                                value="{{ old('code', $discount->code) }}" placeholder="Enter Discount code..">
                            @if($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('description') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="discount_description">Description</label>
                        <div class="col-md-9">
                            <textarea id="discount_description" name="description" rows="9" class="form-control ckeditor"
                                placeholder="Enter Discount description..">{{ old('description', $discount->description) }}</textarea>
                            @if($errors->has('description'))
                                <span class="help-block animation-slideDown">{{ $errors->first('description') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('discount_type') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="discount_discount_type">Discount Type</label>
                        <div class="col-md-9">
                            <select class="form-control" name="discount_type" id="discount_type">
                                <option value="Fixed" {{ old('discount_type', $discount->discount_type) == 'Fixed' ? 'selected' : '' }}>Fixed</option>
                                <option value="Percentage" {{ old('discount_type', $discount->discount_type) == 'Percentage' ? 'selected' : '' }}>Percentage</option>
                            </select>
                            @if($errors->has('discount_type'))
                                <span class="help-block animation-slideDown">{{ $errors->first('discount_type') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('amount') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="amount">Amount</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="amount" name="amount"
                                value="{{ old('amount', $discount->amount) }}" placeholder="Enter Discount amount..">
                            @if($errors->has('amount'))
                                <span class="help-block animation-slideDown">{{ $errors->first('amount') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>
                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active" value="1"
                                    {{ old('is_active', $discount->is_active) ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.discounts.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/ckeditor/ckeditor.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/libraries/discounts.js') }}"></script>
@endpush
