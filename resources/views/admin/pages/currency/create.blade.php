@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.currencies.index') }}">Currencies</a></li>
        <li><span href="javascript:void(0)">Add New Currency</span></li>
    </ul>
    <div class="row">
        <form action="{{ route('admin.currencies.store') }}" id="create-currency" class="form-horizontal" method="POST">
            @csrf

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Add New Currency</strong></h2>
                    </div>

                    <div class="form-group{{ $errors->has('code') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="currency_code">Code</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="currency_code" name="code" maxlength="3"
                                placeholder="Enter Currency code (e.g., USD)" value="{{ old('code') }}">
                            @if($errors->has('code'))
                                <span class="help-block animation-slideDown">{{ $errors->first('code') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="currency_name">Name</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="currency_name" name="name" maxlength="50"
                                placeholder="Enter Currency name" value="{{ old('name') }}">
                            @if($errors->has('name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('name') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group{{ $errors->has('exchange_rate') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="exchange_rate">Exchange Rate</label>
                        <div class="col-md-9">
                            <input type="text" class="form-control" id="exchange_rate" name="exchange_rate"
                                placeholder="Enter Exchange Rate" value="{{ old('exchange_rate') }}">
                            @if($errors->has('exchange_rate'))
                                <span class="help-block animation-slideDown">{{ $errors->first('exchange_rate') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>
                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.currencies.index') }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('extrascripts')
    <script type="text/javascript" src="{{ asset('public/js/libraries/currencies.js') }}"></script>
@endpush
