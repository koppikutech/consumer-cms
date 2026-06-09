@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
        <li><span href="javascript:void(0)">General Settings</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>General Settings</h1>
        </div>
    </div>
    
    <!-- Display success message -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            {{ session('success') }}
        </div>
    @endif


    <div class="row">
        <div class="col-md-12">
            <div class="block block-alt-noborder">
                <form action="{{ route('admin.settings.general.update') }}" method="POST" class="form-horizontal" enctype="multipart/form-data">
                    @csrf
                    <!-- Idle/Splash Time -->
                    <div class="form-group">
                        <label for="idle_time" class="col-sm-2 control-label">Idle/Splash Time (in seconds):</label>
                        <div class="col-sm-10">
                            <input type="number" name="idle_time" class="form-control" value="{{ old('idle_time', $settings->idle_time) }}" min="0">
                        </div>
                    </div>

                    <!-- Maintenance Mode Toggle -->
                    <div class="form-group">
                        <label class="col-md-2 control-label">Maintenance Mode</label>
                        <div class="col-md-10">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" {{ old('maintenance_mode', $settings->maintenance_mode) == 1 ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    <!-- Minimum Taps to Show -->
                    <div class="form-group">
                        <label for="min_taps" class="col-sm-2 control-label">Minimum Taps to Show:</label>
                        <div class="col-sm-10">
                            <input type="number" name="min_taps" class="form-control" value="{{ old('min_taps', $settings->min_taps) }}" min="0">
                        </div>
                    </div>

                    <!-- Logo Upload -->
                    <div class="form-group{{ $errors->has('logo') ? ' has-error' : '' }}">
                        <label class="col-md-2 control-label" for="logo">Logo</label>
                        <div class="col-md-10">
                            <div class="input-group">
                                <label class="input-group-btn">
                                    <span class="btn btn-primary">
                                        Choose File <input type="file" name="logo" style="display: none;">
                                    </span>
                                </label>
                                <input type="text" class="form-control" readonly>
                            </div>
                            @if($errors->has('logo'))
                                <span class="help-block animation-slideDown">{{ $errors->first('logo') }}</span>
                            @endif
                        </div>
                        <div class="col-md-offset-2 col-md-10">
                            @if($settings->logo)
                                <a href="{{ asset($settings->logo) }}" class="zoom img-thumbnail" style="cursor: default !important;" data-toggle="lightbox-image">
                                    <img src="{{ asset($settings->logo) }}" alt="Logo" class="img-responsive center-block" style="max-width: 100px;">
                                </a>
                                <input type="hidden" name="remove_logo" class="remove-image" value="0">
                            @endif
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Update General Settings</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('extrastylesheets')
    <style>
        .form-horizontal .control-label {
            text-align: left;
        }
    </style>
@endpush

@push('extrascripts')
    <script>
        $(document).on('change', ':file', function () {
            var input = $(this),
                label = input.val().replace(/\\/g, '/').replace(/.*\//, '');
            input.closest('.input-group').find('input[type="text"]').val(label);
        });

        $('.remove-image-btn').click(function () {
            $(this).siblings('.remove-image').val('1');
            $(this).closest('.img-thumbnail').remove();
            $(this).hide();
        });
    </script>
@endpush
