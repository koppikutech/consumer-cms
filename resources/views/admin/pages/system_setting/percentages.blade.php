@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
        <li><span href="javascript:void(0)">Percentages</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>Percentage Settings</h1>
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
                <form action="{{ route('admin.settings.percentages.update') }}" method="POST" class="form-horizontal">
                    @csrf

                    <!-- SSS Percentage -->
                    <div class="form-group">
                        <label for="sss_percentage" class="col-sm-2 control-label">SSS Percentage:</label>
                        <div class="col-sm-10">
                            <input type="number" step="0.01" name="sss_percentage" class="form-control" value="{{ old('sss_percentage', $settings->sss_percentage) }}">
                        </div>
                    </div>

                    <!-- PhilHealth Percentage -->
                    <div class="form-group">
                        <label for="philhealth_percentage" class="col-sm-2 control-label">PhilHealth Percentage:</label>
                        <div class="col-sm-10">
                            <input type="number" step="0.01" name="philhealth_percentage" class="form-control" value="{{ old('philhealth_percentage', $settings->philhealth_percentage) }}">
                        </div>
                    </div>

                    <!-- HMDF (Pag-IBIG) Percentage -->
                    <div class="form-group">
                        <label for="hmdf_percentage" class="col-sm-2 control-label">HMDF (Pag-IBIG) Percentage:</label>
                        <div class="col-sm-10">
                            <input type="number" step="0.01" name="hmdf_percentage" class="form-control" value="{{ old('hmdf_percentage', $settings->hmdf_percentage) }}">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Percentages</button>
                </form>
            </div>
        </div>
    </div>
@endsection
