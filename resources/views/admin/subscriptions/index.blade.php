@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <h3>{{ $subscriptions->count() }}</h3>
                    <p>Total Subscriptions</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <h3>{{ $subscriptions->where('is_free', true)->count() }}</h3>
                    <p>Free Plans</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <h3>{{ $subscriptions->where('is_free', false)->count() }}</h3>
                    <p>Premium Plans</p>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">
                    <i class="fas fa-credit-card me-2"></i>Subscription Management
                </h3>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSubscriptionModal">
                    <i class="fas fa-plus me-2"></i>Create New Subscription
                </button>
            </div>
            <div class="card-body p-0">
                @if(session('success'))
                    <div class="alert alert-success m-3">
                        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                    </div>
                @endif

                @if(session('info'))
                    <div class="alert alert-info m-3">
                        <i class="fas fa-info-circle me-2"></i>{{ session('info') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Storage</th>
                                <th>AI Models</th>
                                <th>Monthly AI Operations</th>
                                <th>Features</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subscriptions as $subscription)
                            <tr>
                                <td>
                                    <span class="fw-bold text-muted">#{{ $subscription->id }}</span>
                                </td>
                                <td>
                                    <div>
                                        <div class="fw-semibold">{{ $subscription->name }}</div>
                                        @if($subscription->description)
                                            <small class="text-muted">{{ Str::limit($subscription->description, 50) }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($subscription->is_free)
                                        <span class="fw-bold text-success">Free</span>
                                    @else
                                        <span class="fw-bold">${{ number_format($subscription->price, 2) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold">
                                        @if($subscription->isStorageUnlimited())
                                            <span class="text-success">
                                                <i class="fas fa-infinity me-1"></i>Unlimited
                                            </span>
                                        @else
                                            {{ $subscription->getStorageLimitDisplay() }}
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-semibold">
                                        {{ $subscription->getAvailableModelsDisplay() }}
                                    </span>
                                    @if($subscription->aiModels->count() > 0)
                                        <br>
                                        <small class="text-muted">
                                            @foreach($subscription->aiModels->take(2) as $model)
                                                {{ $model->name }}@if(!$loop->last), @endif
                                            @endforeach
                                            @if($subscription->aiModels->count() > 2)
                                                +{{ $subscription->aiModels->count() - 2 }} more
                                            @endif
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold">
                                        @if($subscription->isMonthlyAiOperationsUnlimited())
                                            <span class="text-success">
                                                <i class="fas fa-infinity me-1"></i>Unlimited
                                            </span>
                                        @else
                                            {{ $subscription->getMonthlyAiOperationsDisplay() }}
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    @if($subscription->features && count($subscription->features) > 0)
                                        <div class="features-list">
                                            @foreach(array_slice($subscription->features, 0, 3) as $feature)
                                                <span class="badge bg-light text-dark me-1 mb-1">
                                                    <i class="fas fa-star me-1"></i>{{ $feature }}
                                                </span>
                                            @endforeach
                                            @if(count($subscription->features) > 3)
                                                <span class="badge bg-secondary">
                                                    +{{ count($subscription->features) - 3 }} more
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted small">No features</span>
                                    @endif
                                </td>
                                <td>
                                    @if($subscription->is_free)
                                        <span class="badge bg-success">
                                            <i class="fas fa-gift me-1"></i>Free
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-crown me-1"></i>Premium
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('admin.subscriptions.show', $subscription) }}" 
                                           class="btn btn-sm btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.subscriptions.edit', $subscription) }}" 
                                           class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if(!$subscription->is_free)
                                            <form action="{{ route('admin.subscriptions.destroy', $subscription) }}" 
                                                  method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this subscription?')"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-inbox fa-2x mb-3"></i>
                                        <p class="mb-0">No subscriptions found</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Subscription Modal -->
<div class="modal fade" id="createSubscriptionModal" tabindex="-1" aria-labelledby="createSubscriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createSubscriptionModalLabel">
                    <i class="fas fa-plus me-2"></i>Create New Subscription
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.subscriptions.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="name" class="form-label fw-semibold">Subscription Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="{{ old('name') }}" placeholder="Enter subscription name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="price" class="form-label fw-semibold">Price ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="price" name="price" 
                                           value="{{ old('price', 0) }}" placeholder="0.00" step="0.01" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="storage_limit" class="form-label fw-semibold">
                                    <i class="fas fa-hdd me-1"></i>Storage Limit (GB)
                                </label>
                                <input type="number" class="form-control" id="storage_limit" name="storage_limit" 
                                       value="{{ old('storage_limit', 1) }}" placeholder="0 = Unlimited" min="0" step="0.1">
                                <small class="form-text text-muted">Enter 0 for unlimited storage</small>
                                <div id="storage_mb_display" class="text-muted small mt-1"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="operation_limit" class="form-label fw-semibold">
                                    <i class="fas fa-image me-1"></i>Monthly AI Operations
                                </label>
                                <input type="number" class="form-control" id="operation_limit" name="operation_limit" 
                                       value="{{ old('operation_limit', 1000) }}" placeholder="0 = Unlimited" min="0">
                                <small class="form-text text-muted">Enter 0 for unlimited monthly AI operations</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-brain me-1"></i>Available AI Models
                                </label>
                                <div class="ai-models-container">
                                    <div class="ai-models-header">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="select-all-models">
                                            <i class="fas fa-check-square"></i> Select All
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="deselect-all-models">
                                            <i class="fas fa-square"></i> Deselect All
                                        </button>
                                        <span class="selected-count text-muted small ms-2">0 selected</span>
                                    </div>
                                    <div class="ai-models-list">
                                        @foreach($aiModels as $model)
                                            <div class="ai-model-item">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input ai-model-checkbox" 
                                                           id="ai_model_{{ $model->id }}" name="ai_models[]" 
                                                           value="{{ $model->id }}"
                                                           {{ in_array($model->id, old('ai_models', [])) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="ai_model_{{ $model->id }}">
                                                        <div class="model-info">
                                                            <strong>{{ $model->name }}</strong>
                                                            <small class="text-muted d-block">{{ $model->description }}</small>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <small class="form-text text-muted">Select the AI models available for this subscription</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Enter a detailed description of this subscription plan...">{{ old('description') }}</textarea>
                        <small class="form-text text-muted">Optional: Describe the benefits and features of this plan</small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-star me-1"></i>Features
                        </label>
                        <div id="features-container">
                            @if(old('features'))
                                @foreach(old('features') as $index => $feature)
                                    <div class="feature-item mb-2">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="features[]" 
                                                   value="{{ $feature }}" placeholder="Enter a feature...">
                                            <button type="button" class="btn btn-outline-danger remove-feature">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="add-feature">
                            <i class="fas fa-plus me-1"></i>Add Feature
                        </button>
                        <small class="form-text text-muted">Add the key features and benefits included in this subscription plan</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 offset-md-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="is_free" name="is_free" value="1" 
                                       {{ old('is_free') ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="is_free">
                                    <i class="fas fa-gift me-2 text-success"></i>Free Plan
                                </label>
                                <small class="form-text text-muted d-block ms-4">
                                    Check this if this is a free subscription plan. Only one plan can be free at a time.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Create Subscription
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.ai-models-container {
    border: 1px solid #ddd;
    border-radius: 0.375rem;
    background: #f8f9fa;
}

.ai-models-header {
    padding: 0.75rem;
    border-bottom: 1px solid #ddd;
    background: #fff;
    border-radius: 0.375rem 0.375rem 0 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.ai-models-list {
    max-height: 200px;
    overflow-y: auto;
    padding: 0.5rem;
}

.ai-model-item {
    padding: 0.5rem;
    border-bottom: 1px solid #eee;
    transition: background-color 0.2s;
}

.ai-model-item:last-child {
    border-bottom: none;
}

.ai-model-item:hover {
    background-color: #e9ecef;
}

.ai-model-item .form-check {
    margin: 0;
}

.ai-model-item .form-check-label {
    cursor: pointer;
    width: 100%;
    padding: 0.25rem 0;
}

.model-info strong {
    color: #495057;
    font-size: 0.9rem;
}

.model-info small {
    font-size: 0.8rem;
    line-height: 1.2;
}

.selected-count {
    font-weight: 500;
}

.ai-model-checkbox:checked + label .model-info strong {
    color: #0d6efd;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const storageInput = document.getElementById('storage_limit');
    const storageMbDisplay = document.getElementById('storage_mb_display');
    
    function updateStorageDisplay() {
        const gb = parseFloat(storageInput.value) || 0;
        
        if (gb === 0) {
            storageMbDisplay.textContent = '= Unlimited Storage';
            storageMbDisplay.className = 'text-success small mt-1';
        } else {
            const mb = gb * 1024;
            const bytes = mb * 1024 * 1024;
            const formattedBytes = new Intl.NumberFormat().format(bytes);
            storageMbDisplay.textContent = `= ${mb.toLocaleString()} MB (${formattedBytes} bytes)`;
            storageMbDisplay.className = 'text-muted small mt-1';
        }
    }
    
    storageInput.addEventListener('input', updateStorageDisplay);
    updateStorageDisplay(); // Initial display

    // AI Models selection functionality
    const selectAllBtn = document.getElementById('select-all-models');
    const deselectAllBtn = document.getElementById('deselect-all-models');
    const aiModelCheckboxes = document.querySelectorAll('.ai-model-checkbox');
    const selectedCountSpan = document.querySelector('.selected-count');

    function updateSelectedCount() {
        const selectedCount = document.querySelectorAll('.ai-model-checkbox:checked').length;
        const totalCount = aiModelCheckboxes.length;
        selectedCountSpan.textContent = `${selectedCount} of ${totalCount} selected`;
        
        if (selectedCount === totalCount) {
            selectAllBtn.innerHTML = '<i class="fas fa-check-square"></i> All Selected';
            selectAllBtn.classList.remove('btn-outline-primary');
            selectAllBtn.classList.add('btn-primary');
        } else {
            selectAllBtn.innerHTML = '<i class="fas fa-check-square"></i> Select All';
            selectAllBtn.classList.remove('btn-primary');
            selectAllBtn.classList.add('btn-outline-primary');
        }
    }

    selectAllBtn.addEventListener('click', function() {
        aiModelCheckboxes.forEach(checkbox => {
            checkbox.checked = true;
        });
        updateSelectedCount();
    });

    deselectAllBtn.addEventListener('click', function() {
        aiModelCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        updateSelectedCount();
    });

    aiModelCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    // Initial count update
    updateSelectedCount();

    // Features management
    const featuresContainer = document.getElementById('features-container');
    const addFeatureBtn = document.getElementById('add-feature');

    function addFeature() {
        const featureItem = document.createElement('div');
        featureItem.className = 'feature-item mb-2';
        featureItem.innerHTML = `
            <div class="input-group">
                <input type="text" class="form-control" name="features[]" placeholder="Enter a feature...">
                <button type="button" class="btn btn-outline-danger remove-feature">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        featuresContainer.appendChild(featureItem);
    }

    function removeFeature(event) {
        if (event.target.closest('.remove-feature')) {
            event.target.closest('.feature-item').remove();
        }
    }

    addFeatureBtn.addEventListener('click', addFeature);
    featuresContainer.addEventListener('click', removeFeature);
});
</script>
@endsection 