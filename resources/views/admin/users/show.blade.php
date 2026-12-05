@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Header Card -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="card-title mb-0">
                        <i class="fas fa-eye me-2"></i>User Preview: {{ $user->name }}
                    </h3>
                    <small class="text-muted">
                        <span class="badge bg-{{ $user->role === 'admin' ? 'danger' : 'info' }}">
                            {{ ucfirst($user->role) }}
                        </span>
                        • {{ $user->email }}
                        • Member since {{ $user->created_at->format('M d, Y') }}
                    </small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-warning">
                        <i class="fas fa-edit me-2"></i>Edit User
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Users
                    </a>
                </div>
            </div>
        </div>

        <!-- User Information -->
        <div class="row mb-4">
            <!-- Basic Information -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user me-2"></i>Basic Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <strong>Name:</strong>
                                <p class="mb-2">{{ $user->name }}</p>
                            </div>
                            <div class="col-6">
                                <strong>Email:</strong>
                                <p class="mb-2">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <strong>Role:</strong>
                                <p class="mb-2">
                                    <span class="badge bg-{{ $user->role === 'admin' ? 'danger' : 'info' }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </p>
                            </div>
                            <div class="col-6">
                                <strong>Member Since:</strong>
                                <p class="mb-2">{{ $user->created_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <strong>Last Updated:</strong>
                                <p class="mb-2">{{ $user->updated_at->format('M d, Y H:i') }}</p>
                            </div>
                            <div class="col-6">
                                <strong>User ID:</strong>
                                <p class="mb-2">#{{ $user->id }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Subscription Information -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-credit-card me-2"></i>Subscription Details
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($user->subscription)
                            <div class="row">
                                <div class="col-6">
                                    <strong>Current Plan:</strong>
                                    <p class="mb-2">
                                        @if($user->subscription->is_free)
                                            <span class="text-success fw-bold">{{ $user->subscription->name }}</span>
                                        @else
                                            <span class="fw-bold">{{ $user->subscription->name }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="col-6">
                                    <strong>Price:</strong>
                                    <p class="mb-2">
                                        @if($user->subscription->is_free)
                                            <span class="text-success fw-bold">Free</span>
                                        @else
                                            <span class="fw-bold">${{ number_format($user->subscription->price, 2) }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <strong>Storage Limit:</strong>
                                    <p class="mb-2">{{ $user->subscription->getStorageLimitDisplay() }}</p>
                                </div>
                                <div class="col-6">
                                    <strong>AI Operations Limit:</strong>
                                    <p class="mb-2">{{ $user->subscription->getMonthlyAiOperationsDisplay() }}</p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <strong>Available Models:</strong>
                                    <p class="mb-2">{{ $user->subscription->getAvailableModelsDisplay() }}</p>
                                </div>
                                <div class="col-6">
                                    <strong>Subscription Start:</strong>
                                    <p class="mb-2">
                                        @if($user->subscription_start_date)
                                            {{ $user->subscription_start_date->format('M d, Y') }}
                                        @else
                                            N/A
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if($user->subscription->description)
                                <div class="row">
                                    <div class="col-12">
                                        <strong>Plan Description:</strong>
                                        <p class="mb-2">{{ $user->subscription->description }}</p>
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                <p class="mb-0">No subscription assigned</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="row mb-4">
            <!-- Storage Usage Chart -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-hdd me-2"></i>Storage Usage
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="storageChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- AI Operations Chart -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-brain me-2"></i>AI Operations Trend
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="aiOperationsChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Usage Statistics -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-bar me-2"></i>Usage Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Current Month Stats -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-calendar-alt me-2"></i>Current Month ({{ now()->format('F Y') }})
                                </h6>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Storage Used</h6>
                                        <p class="card-text fw-bold">
                                            {{ number_format(($user->getCurrentMonthUsage()->storage_used ?? 0) / (1024 * 1024), 1) }} MB
                                        </p>
                                        @if($user->subscription)
                                            <small class="text-muted">
                                                of {{ $user->subscription->getStorageLimitDisplay() }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">AI Operations</h6>
                                        <p class="card-text fw-bold">
                                            {{ $user->getCurrentMonthUsage()->ai_operations ?? 0 }}
                                        </p>
                                        @if($user->subscription)
                                            <small class="text-muted">
                                                of {{ $user->subscription->getMonthlyAiOperationsDisplay() }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Files Uploaded</h6>
                                        <p class="card-text fw-bold">
                                            {{ $user->getCurrentMonthUsage()->files_uploaded ?? 0 }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Usage Status</h6>
                                        <p class="card-text fw-bold">
                                            @php
                                                $monthlyUsage = $user->getCurrentMonthUsage();
                                                $storageLimit = $user->subscription ? $user->subscription->storage_limit : 0;
                                                $aiLimit = $user->subscription ? $user->subscription->operation_limit : 0;
                                                $storageUsed = $monthlyUsage->storage_used ?? 0;
                                                $aiUsed = $monthlyUsage->ai_operations ?? 0;
                                                
                                                if (($storageLimit > 0 && $storageUsed >= $storageLimit) || 
                                                    ($aiLimit > 0 && $aiUsed >= $aiLimit)) {
                                                    echo '<span class="text-danger">Limit Exceeded</span>';
                                                } elseif (($storageLimit > 0 && $storageUsed >= $storageLimit * 0.8) || 
                                                         ($aiLimit > 0 && $aiUsed >= $aiLimit * 0.8)) {
                                                    echo '<span class="text-warning">Near Limit</span>';
                                                } else {
                                                    echo '<span class="text-success">Normal</span>';
                                                }
                                            @endphp
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- All-Time Statistics -->
                        <div class="row">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-history me-2"></i>All-Time Statistics
                                </h6>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Total Storage Used</h6>
                                        <p class="card-text fw-bold">
                                            {{ number_format(($user->used_storage ?? 0) / (1024 * 1024), 1) }} MB
                                        </p>
                                        @if($user->subscription)
                                            <small class="text-muted">
                                                of {{ $user->subscription->getStorageLimitDisplay() }}
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Total Files</h6>
                                        <p class="card-text fw-bold">{{ $user->files_count ?? 0 }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Photos</h6>
                                        <p class="card-text fw-bold">{{ $user->photos_count ?? 0 }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">AI Models</h6>
                                        <p class="card-text fw-bold">{{ $user->models_count ?? 0 }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Usage History -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar me-2"></i>Monthly Usage History
                        </h5>
                    </div>
                    <div class="card-body">
                        @php
                            $monthlyUsages = $user->monthlyUsages()->orderBy('month_year', 'desc')->take(12)->get();
                        @endphp
                        
                        @if($monthlyUsages->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Month/Year</th>
                                            <th>Storage Used</th>
                                            <th>AI Operations</th>
                                            <th>Files Uploaded</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($monthlyUsages as $usage)
                                            <tr>
                                                <td>
                                                    <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $usage->month_year)->format('F Y') }}</strong>
                                                </td>
                                                <td>
                                                    {{ number_format($usage->storage_used / (1024 * 1024), 1) }} MB
                                                </td>
                                                <td>
                                                    {{ $usage->ai_operations }}
                                                </td>
                                                <td>
                                                    {{ $usage->files_uploaded }}
                                                </td>
                                                <td>
                                                    @php
                                                        $storageLimit = $user->subscription ? $user->subscription->storage_limit : 0;
                                                        $aiLimit = $user->subscription ? $user->subscription->operation_limit : 0;
                                                        
                                                        if (($storageLimit > 0 && $usage->storage_used >= $storageLimit) || 
                                                            ($aiLimit > 0 && $usage->ai_operations >= $aiLimit)) {
                                                            echo '<span class="badge bg-danger">Exceeded</span>';
                                                        } elseif (($storageLimit > 0 && $usage->storage_used >= $storageLimit * 0.8) || 
                                                                 ($aiLimit > 0 && $usage->ai_operations >= $aiLimit * 0.8)) {
                                                            echo '<span class="badge bg-warning">Near Limit</span>';
                                                        } else {
                                                            echo '<span class="badge bg-success">Normal</span>';
                                                        }
                                                    @endphp
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-chart-line fa-2x mb-3"></i>
                                <p>No usage history available</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    @php
        $monthlyUsages = $user->monthlyUsages()->orderBy('month_year', 'asc')->take(12)->get();
        $labels = [];
        $storageData = [];
        $aiOperationsData = [];
        
        foreach($monthlyUsages as $usage) {
            $labels[] = \Carbon\Carbon::createFromFormat('Y-m', $usage->month_year)->format('M Y');
            $storageData[] = round($usage->storage_used / (1024 * 1024), 1);
            $aiOperationsData[] = $usage->ai_operations;
        }
        
        $storageLimit = $user->subscription ? round($user->subscription->storage_limit / (1024 * 1024), 1) : 0;
        $aiLimit = $user->subscription ? $user->subscription->operation_limit : 0;
    @endphp

    // Storage Usage Chart
    const storageCtx = document.getElementById('storageChart').getContext('2d');
    const storageChart = new Chart(storageCtx, {
        type: 'doughnut',
        data: {
            labels: ['Used Storage', 'Available Storage'],
            datasets: [{
                data: [
                    {{ ($user->used_storage ?? 0) / (1024 * 1024) }},
                    {{ $user->subscription && $user->subscription->storage_limit > 0 ? max(0, ($user->subscription->storage_limit - ($user->used_storage ?? 0)) / (1024 * 1024)) : 0 }}
                ],
                backgroundColor: [
                    '#dc3545',
                    '#e9ecef'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed.toFixed(1) + ' MB';
                        }
                    }
                }
            }
        }
    });

    // AI Operations Trend Chart
    const aiCtx = document.getElementById('aiOperationsChart').getContext('2d');
    const aiChart = new Chart(aiCtx, {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [{
                label: 'AI Operations',
                data: @json($aiOperationsData),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }@if($aiLimit > 0), {
                label: 'Limit',
                data: Array(@json(count($labels))).fill({{ $aiLimit }}),
                borderColor: '#dc3545',
                backgroundColor: 'transparent',
                borderWidth: 1,
                borderDash: [5, 5],
                fill: false
            }@endif]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'AI Operations'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Month'
                    }
                }
            }
        }
    });
});
</script>
@endsection 