@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Header Card -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Edit Subscription: {{ $subscription->name }}
                    </h3>
                    <small class="text-muted">
                        @if($subscription->is_free)
                            <span class="badge badge-success">Free Plan</span>
                        @else
                            <span class="badge badge-secondary">Premium Plan - ${{ number_format($subscription->price, 2) }}</span>
                        @endif
                    </small>
                </div>
                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Subscriptions
                </a>
            </div>
        </div>

        <!-- Edit Form Card -->
        <div class="card">
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.subscriptions.update', $subscription) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <!-- Basic Information -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-info-circle me-2"></i>Basic Information
                            </h5>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="name" class="form-label fw-semibold">Subscription Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="{{ old('name', $subscription->name) }}" 
                                       placeholder="Enter subscription name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="price" class="form-label fw-semibold">Price ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="price" name="price" 
                                           value="{{ old('price', $subscription->price) }}" 
                                           placeholder="0.00" step="0.01" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Limits Configuration -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-cogs me-2"></i>Limits Configuration
                            </h5>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="storage_limit" class="form-label fw-semibold">
                                    <i class="fas fa-hdd me-1"></i>Storage Limit (GB)
                                </label>
                                <input type="number" class="form-control" id="storage_limit" name="storage_limit" 
                                       value="{{ old('storage_limit', $subscription->isStorageUnlimited() ? '' : $subscription->storage_limit / (1024 * 1024 * 1024)) }}" 
                                       placeholder="0 = Unlimited" min="0" step="0.1">
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>Enter 0 for unlimited storage
                                </small>
                                <div id="storage_mb_display" class="text-muted small mt-1 fw-semibold"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="ai_models" class="form-label fw-semibold">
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
                                                           {{ in_array($model->id, old('ai_models', $selectedModels)) ? 'checked' : '' }}>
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
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>Select the AI models available for this subscription
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="operation_limit" class="form-label fw-semibold">
                                    <i class="fas fa-image me-1"></i>Monthly AI Operations
                                </label>
                                <input type="number" class="form-control" id="operation_limit" name="operation_limit" 
                                       value="{{ old('operation_limit', $subscription->isMonthlyAiOperationsUnlimited() ? '' : $subscription->operation_limit) }}" 
                                       placeholder="0 = Unlimited" min="0">
                                <small class="form-text text-muted">Enter 0 for unlimited monthly AI operations</small>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-align-left me-2"></i>Description
                            </h5>
                            <div class="form-group">
                                <label for="description" class="form-label fw-semibold">Subscription Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          placeholder="Enter a detailed description of this subscription plan...">{{ old('description', $subscription->description) }}</textarea>
                                <small class="form-text text-muted">Optional: Describe the benefits and features of this plan</small>
                            </div>
                        </div>
                    </div>

                    <!-- Features -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-star me-2"></i>Features
                            </h5>
                            <div class="form-group">
                                <label class="form-label fw-semibold">Subscription Features</label>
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
                                    @elseif($subscription->features)
                                        @foreach($subscription->features as $feature)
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
                        </div>
                    </div>

                    <!-- Plan Type -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-tag me-2"></i>Plan Type
                            </h5>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="is_free" name="is_free" value="1" 
                                               {{ old('is_free', $subscription->is_free) ? 'checked' : '' }}>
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
                    </div>

                    <!-- Action Buttons -->
                    <div class="row">
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Subscription
                                </button>
                                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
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
            storageMbDisplay.className = 'text-success small mt-1 fw-semibold';
        } else {
            const mb = gb * 1024;
            storageMbDisplay.textContent = `= ${mb.toLocaleString()} MB`;
            storageMbDisplay.className = 'text-muted small mt-1 fw-semibold';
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