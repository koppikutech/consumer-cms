@extends('admin.layouts.base')

@section('content')

    <ul class="breadcrumb breadcrumb-top">
        <li><a href="{{ route('admin.locations.index') }}">Locations</a></li>
        <li><a href="{{ route('admin.locations.show', $location->id) }}">{{ $location->name }}</a></li>
        <li><span href="javascript:void(0)">Room Service</span></li>
    </ul>

    <div class="row">
        <form action="{{ route('admin.locations.room-service.update', $location->id) }}" id="room-service-form" class="form-horizontal" method="POST">
            @csrf

            <div class="col-md-12">
                <div class="block">
                    <div class="block-title">
                        <h2><i class="fa fa-bell"></i> <strong>Room Service Settings &mdash; "{{ $location->name }}"</strong></h2>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->has('error'))
                        <div class="alert alert-danger">
                            {{ $errors->first('error') }}
                        </div>
                    @endif

                    {{-- Section 1: Master Toggle --}}
                    <div class="form-group">
                        <label class="col-md-3 control-label">Room Service Enabled?</label>
                        <div class="col-md-9">
                            <input type="hidden" name="room_service_enabled" value="0">
                            <label class="switch switch-primary">
                                <input type="checkbox" id="room_service_enabled" name="room_service_enabled"
                                    value="1" {{ old('room_service_enabled', $location->room_service_enabled) ? 'checked' : '' }}>
                                <span></span>
                            </label>
                        </div>
                    </div>

                    {{-- Section 2: Time Slot Grid --}}
                    <div class="form-group">
                        <label class="col-md-3 control-label">Available Hours:</label>
                        <div class="col-md-9">
                            <p class="help-block">Hours within today's service window can be toggled. Hours outside the service window are shown greyed out.</p>
                            @php
                                $serviceHours = $location->serviceHours;
                                $openHour  = null;
                                $closeHour = null;

                                if ($serviceHours) {
                                    $dayMap = [
                                        'Monday'    => 'mon',
                                        'Tuesday'   => 'tue',
                                        'Wednesday' => 'wed',
                                        'Thursday'  => 'thurs',
                                        'Friday'    => 'fri',
                                        'Saturday'  => 'sat',
                                        'Sunday'    => 'sun',
                                    ];
                                    $prefix = $dayMap[now()->format('l')] ?? null;
                                    if ($prefix) {
                                        $opField    = $prefix . '_operatinghrs';
                                        $startField = $prefix . '_starttime';
                                        $endField   = $prefix . '_endtime';
                                        if ($serviceHours->$opField === '24hrs') {
                                            $openHour  = 0;
                                            $closeHour = 24;
                                        } elseif ($serviceHours->$opField === 'custom' && $serviceHours->$startField && $serviceHours->$endField) {
                                            $openHour  = (int) explode(':', $serviceHours->$startField)[0];
                                            $closeHour = (int) explode(':', $serviceHours->$endField)[0];
                                        }
                                        // 'close' leaves both null — all hours disabled
                                    }
                                }

                                $configuredHours = $location->room_service_hours ?? [];
                            @endphp

                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                @for ($h = 0; $h <= 23; $h++)
                                    @php
                                        $inWindow = ($openHour !== null && $closeHour !== null && $h >= $openHour && $h < $closeHour);
                                        $isChecked = $inWindow && !empty($configuredHours[(string)$h]);
                                        $label = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                                    @endphp

                                    @if ($inWindow)
                                        <label class="btn btn-default btn-sm {{ $isChecked ? 'active' : '' }}" style="font-weight: normal; min-width: 60px; text-align: center;">
                                            <input type="checkbox"
                                                   name="room_service_hours[{{ $h }}]"
                                                   value="1"
                                                   autocomplete="off"
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   style="display: none;">
                                            {{ $label }}
                                        </label>
                                    @else
                                        <span class="btn btn-default btn-sm disabled" style="min-width: 60px; text-align: center; opacity: 0.4;" title="Outside service hours">
                                            {{ $label }}
                                        </span>
                                    @endif
                                @endfor
                            </div>
                            <p class="help-block" style="margin-top: 8px;">
                                <small>Click an hour to toggle it. Only hours within today's service window are selectable.</small>
                            </p>
                        </div>
                    </div>

                    <div class="form-group form-actions">
                        <div class="col-md-9 col-md-offset-3">
                            <a href="{{ route('admin.locations.show', $location->id) }}" class="btn btn-sm btn-warning">Cancel</a>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-floppy-o"></i> Save</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Section 3: Delivery Spots --}}
    <div class="row">
        <div class="col-md-12">
            <div class="block">
                <div class="block-title">
                    <h2><i class="fa fa-map-marker"></i> <strong>Delivery Spots</strong></h2>
                    @if (auth()->user()->can('Update Location'))
                        <div class="block-options pull-right">
                            <button type="button" class="btn btn-sm btn-primary" onclick="showAddSpotForm()">
                                <i class="fa fa-plus"></i> Add Spot
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Inline add-spot form (hidden by default) --}}
                @if (auth()->user()->can('Update Location'))
                    <div id="add-spot-form" style="display: none; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 15px;">
                        <h4 style="margin-top: 0;">New Delivery Spot</h4>
                        <div class="form-horizontal">
                            <div class="form-group">
                                <label class="col-md-2 control-label">Name <span class="text-danger">*</span></label>
                                <div class="col-md-6">
                                    <input type="text" id="new-spot-name" class="form-control" placeholder="e.g. Room 101" maxlength="255">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-md-2 control-label">Description</label>
                                <div class="col-md-6">
                                    <input type="text" id="new-spot-description" class="form-control" placeholder="Optional description" maxlength="255">
                                </div>
                            </div>
                            <div class="form-group form-actions" style="margin-bottom: 0;">
                                <div class="col-md-8 col-md-offset-2">
                                    <button type="button" class="btn btn-sm btn-default" onclick="hideAddSpotForm()">Cancel</button>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="addSpot()">
                                        <i class="fa fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="spots-table">
                        <thead>
                            <tr>
                                <th style="width: 30px;"><i class="fa fa-bars text-muted" title="Drag to reorder"></i></th>
                                <th>Name</th>
                                <th>Description</th>
                                <th style="width: 80px;">Active</th>
                                @if (auth()->user()->can('Update Location'))
                                    <th style="width: 100px;">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody id="spots-tbody">
                            @forelse ($location->roomServiceSpots as $spot)
                                <tr id="spot-row-{{ $spot->id }}"
                                    data-spot-id="{{ $spot->id }}"
                                    data-id="{{ $spot->id }}"
                                    {{ $spot->trashed() ? '' : 'draggable="true"' }}
                                    class="{{ $spot->trashed() ? 'text-muted' : '' }}"
                                    style="{{ $spot->trashed() ? 'text-decoration: line-through; opacity: 0.6;' : '' }}">
                                    <td>
                                        @if (!$spot->trashed())
                                            <span class="drag-handle" style="cursor: move; color: #aaa;">&#8942;</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $spot->name }}
                                        @if ($spot->trashed())
                                            <span class="label label-default" style="font-size: 10px;">deleted</span>
                                        @endif
                                    </td>
                                    <td>{{ $spot->description }}</td>
                                    <td>
                                        @if ($spot->trashed())
                                            <span class="label label-default">—</span>
                                        @elseif ($spot->is_active)
                                            <span class="label label-success" id="active-badge-{{ $spot->id }}">Active</span>
                                        @else
                                            <span class="label label-danger" id="active-badge-{{ $spot->id }}">Inactive</span>
                                        @endif
                                    </td>
                                    @if (auth()->user()->can('Update Location'))
                                        <td>
                                            @if (!$spot->trashed())
                                                <button type="button"
                                                        class="btn btn-xs {{ $spot->is_active ? 'btn-warning' : 'btn-success' }}"
                                                        id="toggle-btn-{{ $spot->id }}"
                                                        onclick="toggleSpotActive({{ $spot->id }}, {{ $spot->is_active ? 'true' : 'false' }})"
                                                        title="{{ $spot->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <i class="fa {{ $spot->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-xs btn-danger"
                                                        onclick="deleteSpot({{ $spot->id }})"
                                                        title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr id="no-spots-row">
                                    <td colspan="{{ auth()->user()->can('Update Location') ? 5 : 4 }}" class="text-center text-muted">
                                        No delivery spots configured yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const locationId = {{ $location->id }};
        const csrfToken = '{{ csrf_token() }}';
        const baseUrl = '/admin/locations/' + locationId + '/room-service/spots';

        // ---- Hour toggle buttons ----
        document.querySelectorAll('#room-service-form .btn-default:not(.disabled)').forEach(function (label) {
            label.addEventListener('click', function () {
                var cb = this.querySelector('input[type="checkbox"]');
                if (!cb) return;
                cb.checked = !cb.checked;
                this.classList.toggle('active', cb.checked);
            });
        });

        // ---- Add spot form ----
        function showAddSpotForm() {
            document.getElementById('add-spot-form').style.display = 'block';
            document.getElementById('new-spot-name').focus();
        }

        function hideAddSpotForm() {
            document.getElementById('add-spot-form').style.display = 'none';
            document.getElementById('new-spot-name').value = '';
            document.getElementById('new-spot-description').value = '';
        }

        function addSpot() {
            var name = document.getElementById('new-spot-name').value.trim();
            var description = document.getElementById('new-spot-description').value.trim();

            if (!name) {
                alert('Name is required.');
                document.getElementById('new-spot-name').focus();
                return;
            }

            fetch('/admin/locations/' + locationId + '/room-service/spots', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ name: name, description: description }),
            })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (!data.success) {
                    alert('Error: ' + (data.message || 'Could not add spot.'));
                    return;
                }
                var spot = data.spot;
                // Remove "no spots" row if present
                var noRow = document.getElementById('no-spots-row');
                if (noRow) noRow.remove();

                var canEdit = {{ auth()->user()->can('Update Location') ? 'true' : 'false' }};
                var tbody = document.getElementById('spots-tbody');
                var tr = document.createElement('tr');
                tr.id = 'spot-row-' + spot.id;
                tr.setAttribute('data-spot-id', spot.id);
                tr.setAttribute('data-id', spot.id);
                tr.setAttribute('draggable', 'true');
                tr.innerHTML =
                    '<td><span class="drag-handle" style="cursor:move;color:#aaa;">&#8942;</span></td>' +
                    '<td>' + escHtml(spot.name) + '</td>' +
                    '<td>' + escHtml(spot.description || '') + '</td>' +
                    '<td><span class="label label-success" id="active-badge-' + spot.id + '">Active</span></td>' +
                    (canEdit
                        ? '<td>' +
                          '<button type="button" class="btn btn-xs btn-warning" id="toggle-btn-' + spot.id + '" onclick="toggleSpotActive(' + spot.id + ', true)" title="Deactivate"><i class="fa fa-pause"></i></button> ' +
                          '<button type="button" class="btn btn-xs btn-danger" onclick="deleteSpot(' + spot.id + ')" title="Delete"><i class="fa fa-trash"></i></button>' +
                          '</td>'
                        : '');
                tbody.appendChild(tr);
                hideAddSpotForm();
            })
            .catch(function (err) {
                alert('Request failed: ' + err.message);
            });
        }

        function deleteSpot(spotId) {
            if (!confirm('Delete this delivery spot?')) return;

            fetch('/admin/locations/' + locationId + '/room-service/spots/' + spotId, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (!data.success) {
                    alert('Error: ' + (data.message || 'Could not delete spot.'));
                    return;
                }
                var row = document.getElementById('spot-row-' + spotId);
                if (row) {
                    // Mark row as deleted (strikethrough) rather than removing it,
                    // consistent with withTrashed() display from server side.
                    row.style.textDecoration = 'line-through';
                    row.style.opacity = '0.6';
                    row.classList.add('text-muted');
                    // Remove action buttons
                    var td = row.querySelector('td:last-child');
                    if (td) td.innerHTML = '';
                    // Update active badge
                    var badge = document.getElementById('active-badge-' + spotId);
                    if (badge) {
                        badge.className = 'label label-default';
                        badge.textContent = '—';
                    }
                    // Add deleted label to name cell
                    var nameTd = row.querySelectorAll('td')[1];
                    if (nameTd) {
                        var deletedBadge = document.createElement('span');
                        deletedBadge.className = 'label label-default';
                        deletedBadge.style.fontSize = '10px';
                        deletedBadge.textContent = 'deleted';
                        nameTd.textContent = nameTd.textContent.trim() + ' ';
                        nameTd.appendChild(deletedBadge);
                    }
                    // Remove drag handle
                    var drag = row.querySelector('.drag-handle');
                    if (drag) drag.remove();
                }
            })
            .catch(function (err) {
                alert('Request failed: ' + err.message);
            });
        }

        function toggleSpotActive(spotId, currentlyActive) {
            var newActive = !currentlyActive;

            fetch('/admin/locations/' + locationId + '/room-service/spots/' + spotId, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ is_active: newActive }),
            })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (!data.success) {
                    alert('Error: ' + (data.message || 'Could not update spot.'));
                    return;
                }
                var isNowActive = data.spot.is_active;
                var badge = document.getElementById('active-badge-' + spotId);
                if (badge) {
                    badge.className = isNowActive ? 'label label-success' : 'label label-danger';
                    badge.textContent = isNowActive ? 'Active' : 'Inactive';
                }
                var btn = document.getElementById('toggle-btn-' + spotId);
                if (btn) {
                    btn.className = isNowActive ? 'btn btn-xs btn-warning' : 'btn btn-xs btn-success';
                    btn.setAttribute('onclick', 'toggleSpotActive(' + spotId + ', ' + (isNowActive ? 'true' : 'false') + ')');
                    btn.title = isNowActive ? 'Deactivate' : 'Activate';
                    btn.innerHTML = '<i class="fa ' + (isNowActive ? 'fa-pause' : 'fa-play') + '"></i>';
                }
            })
            .catch(function (err) {
                alert('Request failed: ' + err.message);
            });
        }

        function escHtml(str) {
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(str));
            return d.innerHTML;
        }

        // Drag-to-reorder
        var draggingRow = null;

        document.addEventListener('dragstart', function(e) {
            var row = e.target.closest('tr[data-id]');
            if (!row) return;
            draggingRow = row;
            row.style.opacity = '0.5';
        });

        document.addEventListener('dragend', function(e) {
            var row = e.target.closest('tr[data-id]');
            if (!row) return;
            row.style.opacity = '';
            draggingRow = null;
        });

        document.addEventListener('dragover', function(e) {
            e.preventDefault();
            var row = e.target.closest('tr[data-id]');
            if (!row || row === draggingRow) return;
            var tbody = row.parentNode;
            var rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
            var dragIndex = rows.indexOf(draggingRow);
            var targetIndex = rows.indexOf(row);
            if (dragIndex < targetIndex) {
                tbody.insertBefore(draggingRow, row.nextSibling);
            } else {
                tbody.insertBefore(draggingRow, row);
            }
        });

        document.addEventListener('drop', function(e) {
            e.preventDefault();
            var tbody = document.querySelector('#spots-tbody');
            if (!tbody) return;
            var order = Array.from(tbody.querySelectorAll('tr[data-id]')).map(function(r) {
                return parseInt(r.getAttribute('data-id'));
            });
            fetch(baseUrl + '/reorder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ order: order })
            })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                if (!data.success) alert('Failed to save order');
            })
            .catch(err => alert('Error: ' + err.message));
        });
    </script>

@endsection
