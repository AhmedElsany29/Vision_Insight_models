@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Header Card -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="card-title mb-0">
                        <i class="fas fa-credit-card me-2"></i>Subscription Details: {{ $subscription->name }}
                    </h3>
                    <small class="text-muted">
                        @if($subscription->is_free)
                            <span class="badge bg-success">Free Plan</span>
                        @else
                            <span class="badge bg-secondary">Premium Plan</span>
                        @endif
                        • {{ $users->count() }} users
                    </small>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.subscriptions.edit', $subscription) }}" class="btn btn-warning">
                        <i class="fas fa-edit me-2"></i>Edit Subscription
                    </a>
                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Subscriptions
                    </a>
                </div>
            </div>
        </div>

        <!-- Subscription Details -->
        <div class="row">
            <!-- Plan Information -->
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2"></i>Plan Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <strong>Name:</strong>
                                <p>{{ $subscription->name }}</p>
                            </div>
                            <div class="col-6">
                                <strong>Price:</strong>
                                <p>
                                    @if($subscription->is_free)
                                        <span class="text-success fw-bold">Free</span>
                                    @else
                                        <span class="fw-bold">${{ number_format($subscription->price, 2) }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-6">
                                <strong>Storage Limit:</strong>
                                <p>{{ $subscription->getStorageLimitDisplay() }}</p>
                            </div>
                            <div class="col-6">
                                <strong>Monthly AI Operations:</strong>
                                <p>{{ $subscription->getMonthlyAiOperationsDisplay() }}</p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-6">
                                <strong>Available Models:</strong>
                                <p>{{ $subscription->getAvailableModelsDisplay() }}</p>
                            </div>
                            <div class="col-6">
                                <strong>Created:</strong>
                                <p>{{ $subscription->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        
                        @if($subscription->description)
                            <div class="row">
                                <div class="col-12">
                                    <strong>Description:</strong>
                                    <p>{{ $subscription->description }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- AI Models -->
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-brain me-2"></i>Available AI Models ({{ $aiModels->count() }})
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($aiModels->count() > 0)
                            <div class="list-group list-group-flush">
                                @foreach($aiModels as $model)
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">{{ $model->name }}</h6>
                                            <small class="text-muted">{{ $model->description }}</small>
                                        </div>
                                        <span class="badge bg-success">Active</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-robot fa-2x mb-3"></i>
                                <p>No AI models assigned to this subscription</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Using This Subscription -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-users me-2"></i>Users with This Subscription ({{ $users->count() }})
                </h5>
            </div>
            <div class="card-body p-0">
                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Member Since</th>
                                    <th>Subscription Start</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                <tr>
                                    <td>
                                        <span class="fw-bold text-muted">#{{ $user->id }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $user->name }}</div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $user->email }}</span>
                                    </td>
                                    <td>
                                        @if($user->role === 'admin')
                                            <span class="badge bg-danger">Admin</span>
                                        @else
                                            <span class="badge bg-info">User</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $user->created_at->format('M d, Y') }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">
                                            @if($user->subscription_start_date instanceof \Illuminate\Support\Carbon)
                                                {{ $user->subscription_start_date->format('M d, Y') }}
                                            @elseif($user->subscription_start_date)
                                                {{ \Illuminate\Support\Carbon::parse($user->subscription_start_date)->format('M d, Y') }}
                                            @else
                                                N/A
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="{{ route('admin.users.edit', $user) }}" 
                                               class="btn btn-sm btn-warning" title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if($user->role !== 'admin')
                                                <form action="{{ route('admin.users.set-to-free', $user) }}" 
                                                      method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-info" 
                                                            onclick="return confirm('Set this user to Free plan?')"
                                                            title="Set to Free">
                                                        <i class="fas fa-gift"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-users fa-2x mb-3"></i>
                        <p>No users are currently using this subscription</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection 