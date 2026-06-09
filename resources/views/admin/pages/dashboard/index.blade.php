@extends('admin.layouts.base')

@section('content')
    <div class="content-header">
        <div class="header-section">
            <h1>
                <i class="gi gi-brush"></i>Dashboard<br>
                <small>Business Overview</small>
            </h1>
        </div>
    </div>
    <ul class="breadcrumb breadcrumb-top">
        <li>Koppiku</li>
        <li><a href="">Dashboard</a></li>
    </ul>

    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h1>{{ number_format($totalCustomers) }}</h1>
                    <p>Total Customers</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h1>{{ $locationStats['with_menu'] }} / {{ $locationStats['total'] }}</h1>
                    <p>Active Locations with Menu</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h1>{{ number_format($totalTransactions) }}</h1>
                    <p>Total Transactions</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h1>{{ number_format($totalItemsSold) }}</h1>
                    <p>Total Items Sold</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col-md-6">
                            <h2>Total Sales</h2>
                            <h1>RM{{ number_format($totalGrossSales, 2) }}</h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h2>{{ now()->format('F Y') }}</h2>
                    <h1>RM {{ number_format($currentMonthSales, 2) }}</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="block">
                <div class="block-title">
                    <h2><i class="fa fa-shopping-cart"></i> Recent Orders</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Order Ref</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td>{{ $order->zeoniq_ref_id ?? 'N/A' }}</td>
                                    <td>
                                        <span class="label label-{{ 
                                            match($order->status_flag) {
                                                'Open' => 'info',
                                                'Redeemed' => 'primary',
                                                'Preparing' => 'warning',
                                                'PendingPickup' => 'info',
                                                'OrderCancelled' => 'danger',
                                                'Closed' => 'success',
                                                'Allocated' => 'primary',
                                                'Pickup' => 'warning',
                                                'CustomerCancelled' => 'danger',
                                                default => 'default'
                                            }
                                        }}">
                                            {{ $order->status_flag }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.transactions.show', $order->id) }}" 
                                           class="btn btn-xs btn-default" 
                                           data-toggle="tooltip" 
                                           title="View Order">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">No recent orders</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="block">
                <div class="block-title">
                    <h2><i class="fa fa-users"></i> Recent Customers</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentCustomers as $customer)
                                <tr>
                                    <td>{{ $customer->first_name }} {{ $customer->last_name }}</td>
                                    <td>{{ $customer->mobile_no }}</td>
                                    <td>{{ $customer->created_at->format('M d, Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">No recent customers</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="block">
                <div class="block-title">
                    <h2><i class="fa fa-clock-o"></i> Recent Activities</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Order Ref</th>
                                <th>Status Change</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentActivities as $activity )
                                <tr>
                                    <td>{{ $activity->order->zeoniq_ref_id ?? 'N/A' }}</td>
                                    <td>
                                        <span class="label label-{{ 
                                            match($activity->previous_status) {
                                                'Open' => 'info',
                                                'Redeemed' => 'primary',
                                                'Preparing' => 'warning',
                                                'PendingPickup' => 'info',
                                                'OrderCancelled' => 'danger',
                                                'Closed' => 'success',
                                                'Allocated' => 'primary',
                                                'Pickup' => 'warning',
                                                'CustomerCancelled' => 'danger',
                                                default => 'default'
                                            }
                                        }}">
                                            {{ $activity->previous_status }}
                                        </span>
                                        <i class="fa fa-arrow-right mx-1"></i>
                                        <span class="label label-{{ 
                                            match($activity->new_status) {
                                                'Open' => 'info',
                                                'Redeemed' => 'primary',
                                                'Preparing' => 'warning',
                                                'PendingPickup' => 'info',
                                                'OrderCancelled' => 'danger',
                                                'Closed' => 'success',
                                                'Allocated' => 'primary',
                                                'Pickup' => 'warning',
                                                'CustomerCancelled' => 'danger',
                                                default => 'default'
                                            }
                                        }}">
                                            {{ $activity->new_status }}
                                        </span>
                                    </td>
                                    <td>{{ $activity->created_at->format('h:i A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">No recent activities</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('extrascripts')
@endpush