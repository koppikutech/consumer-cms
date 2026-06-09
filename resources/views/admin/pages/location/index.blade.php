@php
use Illuminate\Support\Str;
@endphp

@extends('admin.layouts.base')

@section('content')
@if (auth()->user()->can('Create Location'))
<div class="row text-center">
    <div class="col-sm-12 col-lg-12">
        <div class="row">
            <div class="col-sm-4">
                <a href="{{ route('admin.locations.create') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background">
                        <h4 class="widget-content-light"><strong>Add New</strong> Location</h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-primary animation-expandOpen"><i class="fa fa-plus"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-sm-4">
                <a href="{{ route('admin.locations.sync') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background-success">
                        <h4 class="widget-content-light"><strong>Sync</strong> Locations</h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-success animation-expandOpen"><i class="fa fa-refresh"></i></span>
                    </div>
                </a>
            </div>
            <div class="col-sm-4">
                <a href="{{ route('admin.locations.sync-menu') }}" class="widget widget-hover-effect2">
                    <div class="widget-extra themed-background-warning">
                        <h4 class="widget-content-light"><strong>Sync All</strong> Menus</h4>
                    </div>
                    <div class="widget-extra-full">
                        <span class="h2 text-warning animation-expandOpen"><i class="fa fa-cutlery"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
@endif

<div class="block full">
    <div class="block-title">
        <h2><i class="fa fa-map-marker sidebar-nav-icon"></i> <strong>Locations</strong></h2>
    </div>

    @if(session('flash_message2'))
        <div id="initialMessage" class="alert alert-{{ session('flash_message2')['type'] }}">
            <h4>{{ session('flash_message2')['title'] }}</h4>
            <p>{{ session('flash_message2')['message'] }}</p>
        </div>

        <div id="syncProgress">
            <div class="progress">
                <div class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%">
                    <span class="progress-text">0%</span>
                </div>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <div class="dataTables_wrapper form-inline no-footer">

            @include('vendor.pagination.pagination-header', ['route' => 'admin.locations.index'])

            <table id="" class="table table-bordered table-striped table-vcenter dataTable no-footer">
                <thead>
                    <tr role="row">
                     <th class="text-center clickable-sort {{ thSortClass('id') }}" data-url="{{ thSortUrl('id') }}">
                            ID</th>
                        <th class="text-center clickable-sort {{ thSortClass('loc_code') }}"
                            data-url="{{ thSortUrl('loc_code') }}">Location Code</th>
                        <th class="text-center clickable-sort {{ thSortClass('name') }}"
                            data-url="{{ thSortUrl('name') }}">Name</th>
                        <th class="text-left clickable-sort {{ thSortClass('address') }}"
                            data-url="{{ thSortUrl('address') }}">Address</th>
                        <th class="text-left clickable-sort {{ thSortClass('withMenu') }}"
                            data-url="{{ thSortUrl('withMenu') }}">With Menu</th>
                        <th class="text-left clickable-sort {{ thSortClass('status') }}"
                            data-url="{{ thSortUrl('status') }}">Status</th>    
                        <th class="text-center clickable-sort {{ thSortClass('created_at') }}"
                            data-url="{{ thSortUrl('created_at') }}">Date Created</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($locations as $location)
                    <tr data-location-id="{{ $location->id }}">
                        <td class="text-center"><strong>{{ $location->id }}</strong></td>
                        <td class="text-center"><strong>{{ $location->loc_code }}</strong></td>
                        <td class="text-center">{{ $location->name }}</td>
                        <td class="text-left">{{ $location->address }}</td>
                        <td class="text-center">{{ $location->with_menu ? 'Yes' : 'No' }}</td>
                        <td class="text-center">{{ $location->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="text-center">{{ $location->created_at->format('F d, Y') }}</td>
                        <td class="text-center">
                            <div class="btn-group btn-group-xs">
                                @if (auth()->user()->can('Read Location'))
                                <a href="{{ route('admin.locations.sync_loc', $location->id) }}" class="btn btn-default"
                                    data-toggle="tooltip" title="Sync Menu">
                                    <i class="fa fa-refresh"></i>
                                </a>
                                @endif
                                @if (auth()->user()->can('Update Location'))
                                <a href="{{ route('admin.locations.edit', $location->id) }}" class="btn btn-default"
                                    data-toggle="tooltip" title="Edit">
                                    <i class="fa fa-pencil"></i>
                                </a>
                                @endif
                                @if (auth()->user()->can('Update Location'))
                                <a href="{{ route('admin.locations.servicehrs', $location->id) }}"
                                    class="btn btn-default" data-toggle="tooltip" title="Edit Service Hours">
                                    <i class="fa fa-clock-o"></i>
                                </a>
                                @endif
                                @if (auth()->user()->can('Delete Location'))
                                <a href="javascript:void(0)" data-toggle="tooltip"
                                    class="btn btn-xs btn-danger delete-location-btn" data-original-title="Delete"
                                    data-location-id="{{ $location->id }}"
                                    data-location-route="{{ route('admin.locations.delete', $location->id) }}">
                                    <i class="fa fa-times"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if ($locations->count() == 0)
                    <tr>
                        <td colspan="8">No Locations found.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
            @include('vendor.pagination.pagination-footer', ['items' => $locations, 'hasPage' => $perPage])

        </div>
    </div>
</div>
@endsection

@push('extrascripts')
<script type="text/javascript" src="{{ asset('public/js/libraries/pagination.js') }}"></script>
<script type="text/javascript" src="{{ asset('public/js/libraries/locations.js') }}"></script>
<script>
$(document).ready(function() {
    $('.toggle-message').click(function() {
        var $messageContent = $(this).closest('.message-content');
        var $preview = $messageContent.find('.message-preview');
        var $full = $messageContent.find('.message-full');
        var $toggle = $(this);

        if ($preview.is(':visible')) {
            $preview.hide();
            $full.show();
            $toggle.text('Show Less');
        } else {
            $preview.show();
            $full.hide();
            $toggle.text('Read More');
        }
    });
});
</script>
<style>
.message-content {
    position: relative;
}

.toggle-message {
    color: #3c8dbc;
    text-decoration: none;
    cursor: pointer;
    display: inline-block;
    margin-top: 5px;
}

.toggle-message:hover {
    text-decoration: underline;
}

.message-preview,
.message-full {
    margin-bottom: 5px;
}

.alert {
    margin-bottom: 20px;
}
</style>
@endpush

@push('extrascripts')
    <script>
        function updateProgress() {
            $.ajax({
                url: '{{ route("admin.locations.queue-status") }}',
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    const progressBar = document.querySelector('.progress-bar');
                    const progressText = document.querySelector('.progress-text');
                    
                    if (data.is_complete) {
                        // Remove initial message
                        const initialMessage = document.getElementById('initialMessage');
                        if (initialMessage) {
                            initialMessage.remove();
                        }
                        
                        // Show completion message
                        progressBar.style.width = '100%';
                        progressBar.classList.remove('active');
                        progressBar.classList.add('progress-bar-success');
                        progressText.textContent = '100%';
                        
                        const progressDiv = document.getElementById('syncProgress');
                        progressDiv.innerHTML = `
                            <div class="alert alert-success">
                                <i class="fa fa-check-circle"></i> Menu sync completed successfully!
                            </div>
                        `;
                        return;
                    }

                    // Calculate percentage based on remaining jobs
                    // Assuming we start with 100 jobs (this is just for visual purposes)
                    const totalJobs = 100;
                    const percentage = Math.max(0, Math.min(100, ((totalJobs - data.remaining) / totalJobs) * 100));
                    
                    // Update progress bar
                    progressBar.style.width = percentage + '%';
                    progressText.textContent = Math.round(percentage) + '%';
                    
                    // Show remaining jobs
                    const progressDiv = document.getElementById('syncProgress');
                    progressDiv.innerHTML = `
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped active" role="progressbar" style="width: ${percentage}%">
                                <span class="progress-text">${Math.round(percentage)}%</span>
                            </div>
                        </div>
                        <div class="alert alert-info mt-2">
                            <i class="fa fa-spinner fa-spin"></i> Syncing menus... (${data.remaining} jobs remaining)
                        </div>
                    `;

                    // Continue checking if not complete
                    setTimeout(updateProgress, 500);
                },
                error: function(xhr, status, error) {
                    console.error('Error checking sync status:', error);
                    setTimeout(updateProgress, 500);
                }
            });
        }

        // Start progress tracking when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const flashMessage = @json(session('flash_message2'));
            if (flashMessage && flashMessage.type === 'info' && flashMessage.title === 'Menu Sync Queued') {
                updateProgress();
            }
        });
    </script>
@endpush