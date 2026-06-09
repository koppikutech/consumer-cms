@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
        <li><span href="javascript:void(0)">License Settings</span></li>
    </ul>
    <div class="content-header">
        <div class="header-section">
            <h1>License Settings</h1>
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
                <form action="{{ route('admin.settings.license.update') }}" method="POST" class="form-horizontal">
                    @csrf
                    <!-- School Name -->
                    <div class="form-group">
                        <label for="school_name" class="col-sm-2 control-label">School Name:</label>
                        <div class="col-sm-10">
                            <input type="text" name="school_name" class="form-control" value="{{ old('school_name', $license->school_name) }}" readonly>
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="form-group">
                        <label for="address" class="col-sm-2 control-label">Address:</label>
                        <div class="col-sm-10">
                            <input type="text" name="address" class="form-control" value="{{ old('address', $license->address) }}" readonly>
                        </div>
                    </div>

                    <!-- Population -->
                    <div class="form-group">
                        <label for="population" class="col-sm-2 control-label">Population:</label>
                        <div class="col-sm-10">
                            <input type="number" name="population" class="form-control" value="{{ old('population', $license->population) }}" min="0" readonly>
                        </div>
                    </div>

                    <!-- Expiration Date and Time -->
                    <div class="form-group">
                        <label for="expiration" class="col-sm-2 control-label">Expiration Date:</label>
                        <div class="col-sm-10">
                            <input type="DATE" name="expiration" class="form-control" value="{{ old('expiration', $license->expiration) }}" readonly>
                        </div>
                    </div>

                    <!-- Hardware Signature -->
                    <div class="form-group">
                        <label for="hardware_signature" class="col-sm-2 control-label">Hardware Signature:</label>
                        <div class="col-sm-10">
                            <input type="text" name="hardware_signature" class="form-control" value="{{ old('hardware_signature', $license->hardware_signature) }}">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Update License</button>
                </form>
            </div>
        </div>
    </div>
@endsection
