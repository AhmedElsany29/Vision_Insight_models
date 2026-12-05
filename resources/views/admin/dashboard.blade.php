@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Welcome Header -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-1">
                            <i class="fas fa-tachometer-alt me-2 text-primary"></i>Admin Dashboard
                        </h2>
                        <p class="text-muted mb-0">
                            Welcome back! Here's an overview of your Vision AI platform.
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="text-muted">
                            <small>Last updated: {{ now()->format('M d, Y H:i') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Key Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon bg-primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-1">{{ number_format($stats['total_users']) }}</h3>
                            <p class="mb-0">Total Users</p>
                            <small class="text-success">
                                <i class="fas fa-arrow-up me-1"></i>
                                +{{ $stats['new_users_this_month'] }} this month
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon bg-white">
                            <i class="fas fa-brain text-success"></i>
                        </div>
                        <div class="ms-3 text-white">
                            <h3 class="mb-1">{{ number_format($stats['ai_operations_this_month']) }}</h3>
                            <p class="mb-0">AI Operations</p>
                            <small class="text-white-50">This month</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon bg-white">
                            <i class="fas fa-hdd text-warning"></i>
                        </div>
                        <div class="ms-3 text-white">
                            <h3 class="mb-1">{{ number_format($stats['total_storage_used'] / (1024 * 1024 * 1024), 1) }} GB</h3>
                            <p class="mb-0">Storage Used</p>
                            <small class="text-white-50">Total platform</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon bg-white">
                            <i class="fas fa-robot text-purple"></i>
                        </div>
                        <div class="ms-3 text-white">
                            <h3 class="mb-1">{{ $stats['active_ai_models'] }}/{{ $stats['total_ai_models'] }}</h3>
                            <p class="mb-0">AI Models</p>
                            <small class="text-white-50">Active/Total</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <!-- User Growth Chart -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-line me-2"></i>User Growth (Last 6 Months)
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="userGrowthChart" height="300"></canvas>
                    </div>
                </div>
            </div>

            <!-- Storage Usage Chart -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-area me-2"></i>Storage Usage (Last 6 Months)
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="storageUsageChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI Operations and Subscription Distribution -->
        <div class="row mb-4">
            <!-- AI Operations Chart -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-bar me-2"></i>AI Operations (Last 6 Months)
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="aiOperationsChart" height="300"></canvas>
                    </div>
                </div>
            </div>

            <!-- Subscription Distribution -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-pie me-2"></i>Subscription Distribution
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="subscriptionChart" height="300"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity and Top Users -->
        <div class="row">
            <!-- Recent Activity -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clock me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @foreach($recentActivity['recentUsers'] as $user)
                            <div class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="avatar me-3">
                                        <i class="fas fa-user-circle fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">{{ $user->name }}</h6>
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>New user registered
                                            <span class="ms-2">{{ $user->created_at->diffForHumans() }}</span>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-secondary">{{ $user->subscription->name ?? 'No Plan' }}</span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Users by Usage -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-trophy me-2"></i>Top Users by Storage Usage
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @foreach($topUsers as $index => $user)
                            <div class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="rank-badge me-3">
                                        <span class="rank-number">{{ $index + 1 }}</span>
                                    </div>
                                    <div class="avatar me-3">
                                        <i class="fas fa-user-circle fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">{{ $user->name }}</h6>
                                        <small class="text-muted">
                                            {{ number_format($user->files_count) }} files
                                            <span class="ms-2">•</span>
                                            <span class="ms-2">{{ number_format($user->files_sum_size_in_bytes / (1024 * 1024), 1) }} MB</span>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-secondary">{{ $user->subscription->name ?? 'No Plan' }}</span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stats-card {
    background: #fff;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}

.stats-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
}

.avatar {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #f8f9fa;
}

.rank-badge {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    display: flex;
    align-items: center;
    justify-content: center;
}

.rank-number {
    color: white;
    font-weight: bold;
    font-size: 0.9rem;
}

.list-group-item {
    border: none;
    border-bottom: 1px solid #f1f3f4;
    padding: 1rem;
}

.list-group-item:last-child {
    border-bottom: none;
}

.list-group-item:hover {
    background-color: #f8f9fa;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // User Growth Chart
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
    new Chart(userGrowthCtx, {
        type: 'line',
        data: {
            labels: @json(array_column($chartData['userGrowth'], 'month')),
            datasets: [{
                label: 'Users',
                data: @json(array_column($chartData['userGrowth'], 'users')),
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Admins',
                data: @json(array_column($chartData['userGrowth'], 'admins')),
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Storage Usage Chart
    const storageCtx = document.getElementById('storageUsageChart').getContext('2d');
    new Chart(storageCtx, {
        type: 'area',
        data: {
            labels: @json(array_column($chartData['storageUsage'], 'month')),
            datasets: [{
                label: 'Storage (MB)',
                data: @json(array_column($chartData['storageUsage'], 'storage')),
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // AI Operations Chart
    const aiOpsCtx = document.getElementById('aiOperationsChart').getContext('2d');
    new Chart(aiOpsCtx, {
        type: 'bar',
        data: {
            labels: @json(array_column($chartData['aiOperations'], 'month')),
            datasets: [{
                label: 'AI Operations',
                data: @json(array_column($chartData['aiOperations'], 'operations')),
                backgroundColor: '#10b981',
                borderColor: '#059669',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Subscription Distribution Chart
    const subscriptionCtx = document.getElementById('subscriptionChart').getContext('2d');
    new Chart(subscriptionCtx, {
        type: 'doughnut',
        data: {
            labels: @json(array_column($chartData['subscriptionDistribution'], 'name')),
            datasets: [{
                data: @json(array_column($chartData['subscriptionDistribution'], 'users')),
                backgroundColor: [
                    '#3b82f6',
                    '#10b981',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6',
                    '#06b6d4'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
});
</script>
@endsection 