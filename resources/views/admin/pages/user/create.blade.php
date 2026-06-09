@extends('admin.layouts.base')

@section('content')
    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.users.index') }}">Users</a></li>
        <li><span href="javascript:void(0)">Add New User</span></li>
    </ul>
    <div class="row">
        {{-- {{  Form::open([
            'method' => 'POST',
            'id' => 'create-user',
            'route' => ['admin.users.store'],
            'class' => 'form-horizontal '
            ])
        }} --}}

        <form action="{{route('admin.users.store')}}" id="create-user" class="form-horizontal" method="POST" enctype="multipart/form-data">
        @csrf

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-pencil"></i> <strong>Add new User</strong></h2>
                    </div>
                    <div class="form-group{{ $errors->has('first_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="first_name">Firstname</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="first_name" name="first_name"
                                value="{{ old('first_name') }}"
                                placeholder="Enter firstname..">
                            @if($errors->has('first_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('first_name') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('last_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="last_name">Lastname</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="last_name" name="last_name"
                                value="{{ old('last_name') }}"
                                placeholder="Enter lastname..">
                            @if($errors->has('last_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('last_name') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('user_name') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="user_name">Username</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="user_name" name="user_name"
                                value="{{ old('user_name') }}"
                                placeholder="Enter username..">
                            @if($errors->has('user_name'))
                                <span class="help-block animation-slideDown">{{ $errors->first('user_name') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="email">Email</label>

                        <div class="col-md-9">
                            <input type="text" class="form-control" id="email" name="email"
                                value="{{ old('email') }}"
                                placeholder="Enter email..">
                            @if($errors->has('email'))
                                <span class="help-block animation-slideDown">{{ $errors->first('email') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('password') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="password">Password</label>

                        <div class="col-md-9">
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="Enter password..">
                            @if($errors->has('password'))
                                <span class="help-block animation-slideDown">{{ $errors->first('password') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('password_confirmation') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="password_confirmation">Password Confirmation</label>

                        <div class="col-md-9">
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                placeholder="Verify Password..">
                        </div>
                    </div>

                    {{-- <div class="form-group{{ $errors->has('branch_id') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="branch_id">Branch</label>

                        <div class="col-md-9">
                            <select name="branch_id" id="branch_id"
                                    class="supplier-select"
                                    data-placeholder="Choose Branch..">
                                <option value=""></option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ old('branch_id') ? old('branch_id') == $branch->id ? 'selected' : '' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('page_type'))
                                <span class="help-block animation-slideDown">{{ $errors->first('page_type') }}</span>
                            @endif
                        </div>
                    </div> --}}

                    <div class="form-group">
                        <label class="col-md-3 control-label">Is Active?</label>

                        <div class="col-md-9">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="is_active" name="is_active"
                                    value="1" checked>
                                <span></span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group{{ $errors->has('roles') ? ' has-error' : '' }}">
                        <label class="col-md-3 control-label" for="roles">Assign Roles</label>
                        <div class="col-md-9">
                            @if(!$roles->isEmpty())
                                <h4></h4>
                                {{-- @foreach ($roles as $role)
                                    @if ($role->name != 'Guest')
                                        {{ Form::radio('roles[]', $role->id) }}
                                        {{ Form::label($role->name, ucfirst($role->name)) }}<br>
                                    @endif
                                @endforeach --}}
                                @foreach ($roles as $role)
                                    @if ($role->name != 'Guest')
                                        <input type="radio" name="roles[]" value="{{ $role->id }}">
                                        <label for="role_{{ $role->id }}">{{ ucfirst($role->name) }}</label><br>
                                    @endif
                                @endforeach
                            @endif
                            @if($errors->has('roles'))
                                <span class="help-block animation-slideDown">{{ $errors->first('roles') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-warning">Cancel</a>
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
    <script type="text/javascript" src="{{ asset('public/js/libraries/users.js') }}"></script>
@endpush