@extends('layout.admin')

@section('content')
<div class="row">
    <div class="col-12">
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stats-card">
                    <h3>{{ $models->count() }}</h3>
                    <p>Total Models</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <h3>{{ $models->where('status', 'pending')->count() }}</h3>
                    <p>Pending</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
                    <h3>{{ $models->where('status', 'building')->count() }}</h3>
                    <p>Building</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card" style="background: linear-gradient(135deg, #64748b 0%, #475569 100%);">
                    <h3>{{ $models->where('status', 'stopped')->count() }}</h3>
                    <p>Stopped</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <h3>{{ $models->where('status', 'running')->count() }}</h3>
                    <p>Running</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stats-card" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <h3>{{ $models->where('status', 'failed')->count() }}</h3>
                    <p>Failed</p>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">
                    <i class="fas fa-brain me-2"></i>AI Model Management
                </h3>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#helpModal">
                        <i class="fas fa-question-circle me-2"></i>Help
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="dockerInfoBtn">
                        <i class="fas fa-docker me-2"></i>Docker Info
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModelModal">
                        <i class="fas fa-plus me-2"></i>Upload New Model
                    </button>
                </div>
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

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Port</th>
                                <th>Docker Status</th>
                                <th>Process ID</th>
                                <th>Created</th>
                                <th class="text-center">Edit/Delete</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($models as $model)
                            <tr>
                                <td>
                                    <span class="fw-bold text-muted">#{{ $model->id }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $model->name }}</div>
                                </td>
                                <td>
                                    <span class="text-muted">{{ Str::limit($model->description, 50) }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $model->port }}</span>
                                </td>
                                <td>
                                    @switch($model->status)
                                        @case('pending')
                                            <span class="badge bg-warning">
                                                <i class="fas fa-clock me-1"></i>Pending
                                            </span>
                                            @break
                                        @case('building')
                                            <span class="badge bg-info">
                                                <i class="fas fa-cogs fa-spin me-1"></i>Building
                                            </span>
                                            @break
                                        @case('stopped')
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-stop me-1"></i>Stopped
                                            </span>
                                            @break
                                        @case('running')
                                            <span class="badge bg-success">
                                                <i class="fas fa-play me-1"></i>Running
                                            </span>
                                            @break
                                        @case('failed')
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle me-1"></i>Failed
                                            </span>
                                            @break
                                        @case('ready')
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-stop me-1"></i>Stopped (Ready)
                                            </span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-question-circle me-1"></i>{{ ucfirst($model->status) }}
                                            </span>
                                    @endswitch
                                </td>
                                <td>
                                    @if($model->pid)
                                        <span class="fw-semibold text-success">#{{ $model->pid }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ $model->created_at->format('M d, Y') }}</span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('admin.models.edit', $model->id) }}" class="btn btn-sm btn-primary" title="Edit Model">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger delete-model" 
                                                data-model-id="{{ $model->id }}"
                                                data-model-name="{{ $model->name }}"
                                                title="Delete Model">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        {{-- Start Button (for stopped/ready models) --}}
                                        @if($model->status === 'stopped' || $model->status === 'ready')
                                            <button type="button" class="btn btn-sm btn-success start-model" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    title="Start Model">
                                                <i class="fas fa-play"></i>
                                            </button>
                                        @endif
                                        
                                        {{-- Stop Button (for running models) --}}
                                        @if($model->status === 'running')
                                            <button type="button" class="btn btn-sm btn-warning stop-model" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    title="Stop Model">
                                                <i class="fas fa-stop"></i>
                                            </button>
                                        @endif
                                        
                                        {{-- Build Button (for pending models) --}}
                                        @if($model->status === 'pending')
                                            <button type="button" class="btn btn-sm btn-primary start-build" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    title="Start Docker Build">
                                                <i class="fas fa-hammer"></i>
                                            </button>
                                        @endif
                                        
                                        {{-- View Logs Button (for building/failed/running models) --}}
                                        @if($model->status === 'building' || $model->status === 'failed' || $model->status === 'running')
                                            <button type="button" class="btn btn-sm btn-info view-logs" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    data-log-type="{{ $model->status === 'running' ? 'container' : 'build' }}"
                                                    title="{{ $model->status === 'running' ? 'View Container Logs' : 'View Build Logs' }}">
                                                <i class="fas fa-terminal"></i>
                                            </button>
                                        @endif
                                        
                                        {{-- Stop Building Button (for building models) --}}
                                        @if($model->status === 'building')
                                            <button type="button" class="btn btn-sm btn-danger stop-build" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    title="Stop Building">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                        
                                        {{-- Rebuild Button (for failed/stopped/ready models) --}}
                                        @if($model->status === 'failed' || $model->status === 'stopped' || $model->status === 'ready')
                                            <button type="button" class="btn btn-sm btn-info rebuild-model" 
                                                    data-model-id="{{ $model->id }}"
                                                    data-model-name="{{ $model->name }}"
                                                    title="Rebuild Docker Image">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-robot fa-2x mb-3"></i>
                                        <p class="mb-0">No AI models found</p>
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

<!-- Help Modal -->
<div class="modal fade" id="helpModal" tabindex="-1" aria-labelledby="helpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="helpModalLabel">
                    <i class="fas fa-question-circle me-2"></i>How to Create AI Models
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">Required Files</h6>
                        <p>Your ZIP file must contain these files:</p>
                        <ul class="list-group list-group-flush mb-3">
                            <li class="list-group-item">
                                <i class="fas fa-file-code text-success me-2"></i>
                                <strong>Dockerfile</strong> - Container configuration
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-file-code text-success me-2"></i>
                                <strong>app.py</strong> - Main Flask application
                            </li>
                            <li class="list-group-item">
                                <i class="fas fa-file-code text-success me-2"></i>
                                <strong>requirements.txt</strong> - Python dependencies
                            </li>
                        </ul>

                        <h6 class="fw-bold text-primary">API Requirements</h6>
                        <p>Your <code>app.py</code> must implement:</p>
                        <ul>
                            <li><code>/predict</code> endpoint (POST)</li>
                            <li>Handle multipart form data with 'files' field</li>
                            <li>Handle JSON with 'image_urls' array</li>
                            <li>Return JSON with 'predictions' array</li>
                        </ul>

                        <h6 class="fw-bold text-primary">Response Format</h6>
                        <pre class="bg-light p-2 rounded"><code>{
  "predictions": [
    {
      "predicted_label": "class_name",
      "confidence": 0.95
    }
  ]
}</code></pre>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">Example Files</h6>
                        
                        <h6 class="fw-semibold">Dockerfile</h6>
                        <pre class="bg-light p-2 rounded small"><code>FROM python:3.10-slim
WORKDIR /app
COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt
COPY . .
EXPOSE 8000
CMD ["python", "app.py"]</code></pre>

                        <h6 class="fw-semibold">requirements.txt</h6>
                        <pre class="bg-light p-2 rounded small"><code>Flask==3.0.0
numpy
opencv-python
Pillow
requests
# Add your AI/ML libraries here</code></pre>

                        <h6 class="fw-semibold">app.py (Basic Structure)</h6>
                        <pre class="bg-light p-2 rounded small"><code>from flask import Flask, request, jsonify
import os

app = Flask(__name__)

@app.route("/predict", methods=["POST"])
def predict():
    # Your prediction logic here
    return jsonify({"predictions": [...]})

if __name__ == "__main__":
    port = int(os.environ.get('PORT', 8000))
    app.run(host="0.0.0.0", port=port)</code></pre>

                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Tip:</strong> Use the port assigned in the model configuration. 
                            The system will automatically route requests to your model's port.
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Build Logs Modal -->
<div class="modal fade" id="buildLogsModal" tabindex="-1" aria-labelledby="buildLogsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="buildLogsModalLabel">
                    <i class="fas fa-terminal me-2"></i>Real-Time Docker Build Logs
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-semibold">Model: <span id="buildLogsModelName"></span></span>
                            <span class="badge bg-info ms-2" id="buildStatusBadge">Building</span>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success" id="autoScrollBtn" onclick="toggleAutoScroll()">
                                <i class="fas fa-arrow-down me-1"></i>Auto-scroll
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshBuildLogs()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearBuildLogs()">
                                <i class="fas fa-trash me-1"></i>Clear
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Build Progress -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted" id="buildStatus">Initializing build...</small>
                        <small class="text-muted" id="buildTime">00:00</small>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div id="buildProgress" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                    </div>
                </div>
                
                <!-- Logs Container -->
                <div class="bg-dark text-light p-3 rounded" style="height: 450px; overflow-y: auto;" id="logsContainer">
                    <pre id="buildLogsContent" class="text-light mb-0" style="font-family: 'Courier New', monospace; font-size: 11px; line-height: 1.4;"></pre>
                </div>
                
                <!-- Logs Info -->
                <div class="mt-2 d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <span id="lastUpdate">Never updated</span>
                    </small>
                    <small class="text-muted">
                        <i class="fas fa-file-alt me-1"></i>
                        <span id="logLines">0 lines</span>
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-info" onclick="downloadLogs()">
                    <i class="fas fa-download me-1"></i>Download Logs
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Container Logs Modal -->
<div class="modal fade" id="containerLogsModal" tabindex="-1" aria-labelledby="containerLogsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="containerLogsModalLabel">
                    <i class="fas fa-terminal me-2"></i>Real-Time Container Logs
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-semibold">Model: <span id="containerLogsModelName"></span></span>
                            <span class="badge bg-success ms-2" id="containerStatusBadge">Running</span>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success" id="autoScrollContainerBtn" onclick="toggleAutoScrollContainer()">
                                <i class="fas fa-arrow-down me-1"></i>Auto-scroll
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshContainerLogs()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearContainerLogs()">
                                <i class="fas fa-trash me-1"></i>Clear
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Logs Container -->
                <div class="bg-dark text-light p-3 rounded" style="height: 450px; overflow-y: auto;" id="containerLogsContainer">
                    <pre id="containerLogsContent" class="text-light mb-0" style="font-family: 'Courier New', monospace; font-size: 11px; line-height: 1.4;"></pre>
                </div>
                
                <!-- Logs Info -->
                <div class="mt-2 d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <span id="lastUpdateContainer">Never updated</span>
                    </small>
                    <small class="text-muted">
                        <i class="fas fa-file-alt me-1"></i>
                        <span id="logLinesContainer">0 lines</span>
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-info" onclick="downloadContainerLogs()">
                    <i class="fas fa-download me-1"></i>Download Logs
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Upload Model Modal -->
<div class="modal fade" id="uploadModelModal" tabindex="-1" aria-labelledby="uploadModelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadModelModalLabel">
                    <i class="fas fa-upload me-2"></i>Upload AI Model
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadModelForm" action="{{ route('admin.models.store') }}" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="name" class="form-label fw-semibold">Model Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                                <small class="form-text text-muted">Enter a descriptive name for the model</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="port" class="form-label fw-semibold">Port Number</label>
                                <input type="number" class="form-control" id="port" name="port" min="1000" max="9999" required>
                                <small class="form-text text-muted">Port for the model service (1000-9999)</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        <small class="form-text text-muted">Describe what this model does</small>
                    </div>
                    <div class="form-group mb-3">
                        <label for="model" class="form-label fw-semibold">Model File (ZIP)</label>
                        <input type="file" class="form-control" id="model" name="model" accept=".zip" required>
                        <small class="form-text text-muted">Upload a ZIP file containing the model with app.py</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i>Upload Model
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
console.log('Script loaded!');
console.log('Looking for buttons...');

// Real-time table updates
let tableRefreshInterval = null;

function startTableRefresh() {
    // Refresh table every 5 seconds
    tableRefreshInterval = setInterval(() => {
        refreshTable();
    }, 5000);
}

function refreshTable() {
    fetch('{{ route("admin.models.index") }}', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.text())
    .then(html => {
        // Extract just the table body
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newTableBody = doc.querySelector('tbody');
        const currentTableBody = document.querySelector('tbody');
        
        if (newTableBody && currentTableBody) {
            currentTableBody.innerHTML = newTableBody.innerHTML;
            // Re-attach event listeners
            attachEventListeners();
        }
    })
    .catch(error => {
        console.error('Error refreshing table:', error);
    });
}

function attachEventListeners() {
    console.log('Attaching event listeners...');
    
    // Start Model
    document.querySelectorAll('.start-model').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to start "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}/start`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    // Show success message and refresh table
                    alert(data.message);
                    refreshTable();
                } else {
                    alert('Start failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Start failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // Stop Model
    document.querySelectorAll('.stop-model').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to stop "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}/stop`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    refreshTable();
                } else {
                    alert('Stop failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Stop failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // Start Build (for pending models)
    document.querySelectorAll('.start-build').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to start the Docker build for "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}/rebuild`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    refreshTable();
                } else {
                    alert('Build start failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Build start failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // Rebuild Model (for failed/stopped/ready models)
    document.querySelectorAll('.rebuild-model').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to rebuild the Docker image for "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}/rebuild`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    refreshTable();
                } else {
                    alert('Rebuild failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Rebuild failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // View Logs
    document.querySelectorAll('.view-logs').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            const logType = this.dataset.logType;
            
            // Set model name in modal
            document.getElementById('buildLogsModelName').textContent = modelName;
            document.getElementById('containerLogsModelName').textContent = modelName;
            
            // Show appropriate modal
            if (logType === 'container') {
                const modal = new bootstrap.Modal(document.getElementById('containerLogsModal'));
                modal.show();
                startContainerLogsPolling(modelId);
            } else {
                const modal = new bootstrap.Modal(document.getElementById('buildLogsModal'));
                modal.show();
                startBuildLogsPolling(modelId);
            }
        });
    });

    // Stop Build (for building models)
    document.querySelectorAll('.stop-build').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to stop building the model "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}/stop-build`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.message) {
                    alert(data.message);
                    refreshTable();
                } else {
                    alert('Stop build failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Stop build failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // Delete Model
    document.querySelectorAll('.delete-model').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            if (!confirm(`Are you sure you want to delete "${modelName}"? This action cannot be undone.`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch(`{{ url('admin/models') }}/${modelId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('successfully')) {
                    location.reload();
                } else {
                    alert('Delete failed: ' + data);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Delete failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });
    
    console.log('Event listeners attached successfully');
}

// Debug: Check if buttons exist
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded');
    console.log('Start model buttons:', document.querySelectorAll('.start-model').length);
    console.log('Stop model buttons:', document.querySelectorAll('.stop-model').length);
    console.log('Start build buttons:', document.querySelectorAll('.start-build').length);
    console.log('Stop build buttons:', document.querySelectorAll('.stop-build').length);
    console.log('Rebuild buttons:', document.querySelectorAll('.rebuild-model').length);
    console.log('View logs buttons:', document.querySelectorAll('.view-logs').length);
    console.log('Delete buttons:', document.querySelectorAll('.delete-model').length);
    
    // Start real-time updates
    startTableRefresh();
    
    // Attach initial event listeners
    attachEventListeners();
});

    const uploadForm = document.getElementById('uploadModelForm');
console.log('uploadForm:', uploadForm);
if (uploadForm) {
    uploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        // Debug logs
        console.log('Upload form submitted!');
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        console.log('CSRF meta:', csrfMeta);
        let csrfToken = null;
        if (csrfMeta) {
            csrfToken = csrfMeta.getAttribute('content');
            console.log('CSRF token:', csrfToken);
            if (!csrfToken) {
                alert('CSRF token is missing or empty!');
                return;
            }
        } else {
            alert('CSRF meta tag not found!');
            return;
        }
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Uploading...';
        console.log('About to fetch...');
        fetch('{{ route("admin.models.store") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(response => response.text())
        .then(data => {
            console.log('Fetch response:', data);
            if (data.includes('successfully')) {
                location.reload();
            } else {
                alert('Upload failed: ' + data);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Upload failed. Please try again.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });
}



    // Start Build (for pending models)
    document.querySelectorAll('.start-build').forEach(button => {
        console.log('Setting up start-build listener for button:', button);
        button.addEventListener('click', function() {
            console.log('Start build button clicked!');
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            
            console.log('Model ID:', modelId, 'Model Name:', modelName);
            
            if (!confirm(`Are you sure you want to start the Docker build for "${modelName}"?`)) {
                return;
            }
            
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            console.log('Sending rebuild request...');
            fetch(`{{ url('admin/models') }}/${modelId}/rebuild`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.message) {
                    // Show success message and reload
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Build start failed. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Build start failed. Please try again.');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalHTML;
            });
        });
    });

    // View Logs
    document.querySelectorAll('.view-logs').forEach(button => {
        button.addEventListener('click', function() {
            const modelId = this.dataset.modelId;
            const modelName = this.dataset.modelName;
            const logType = this.dataset.logType;
            
            // Set model name in modal
            document.getElementById('buildLogsModelName').textContent = modelName;
            document.getElementById('containerLogsModelName').textContent = modelName;
            
            // Show appropriate modal
            if (logType === 'container') {
                const modal = new bootstrap.Modal(document.getElementById('containerLogsModal'));
                modal.show();
                startContainerLogsPolling(modelId);
            } else {
                const modal = new bootstrap.Modal(document.getElementById('buildLogsModal'));
                modal.show();
                startBuildLogsPolling(modelId);
            }
        });
    });

    // Build Logs Functions
    let buildLogsInterval = null;
    let currentModelId = null;
    let buildStartTime = null;
    let autoScrollEnabled = true;
    let lastLogLength = 0;

    function startBuildLogsPolling(modelId) {
        currentModelId = modelId;
        buildStartTime = new Date();
        lastLogLength = 0;
        autoScrollEnabled = true;
        
        // Update UI
        document.getElementById('buildStatusBadge').textContent = 'Building';
        document.getElementById('buildStatusBadge').className = 'badge bg-info ms-2';
        document.getElementById('autoScrollBtn').innerHTML = '<i class="fas fa-arrow-down me-1"></i>Auto-scroll';
        document.getElementById('autoScrollBtn').className = 'btn btn-sm btn-outline-success';
        
        refreshBuildLogs();
        
        // Poll every 1 second for real-time updates
        buildLogsInterval = setInterval(() => {
            refreshBuildLogs();
        }, 1000);
    }

    function refreshBuildLogs() {
        if (!currentModelId) return;
        
        fetch(`{{ url('admin/models') }}/${currentModelId}/logs`, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.logs) {
                const logsContent = document.getElementById('buildLogsContent');
                const logsContainer = document.getElementById('logsContainer');
                
                // Check if content has changed
                if (data.logs.length !== lastLogLength) {
                    logsContent.textContent = data.logs;
                    lastLogLength = data.logs.length;
                    
                    // Auto-scroll if enabled
                    if (autoScrollEnabled) {
                        logsContainer.scrollTop = logsContainer.scrollHeight;
                    }
                    
                    // Update line count
                    const lines = data.logs.split('\n').length;
                    document.getElementById('logLines').textContent = `${lines} lines`;
                    
                    // Update last update time
                    const now = new Date();
                    document.getElementById('lastUpdate').textContent = now.toLocaleTimeString();
                }
                
                // Update progress
                if (data.progress !== undefined) {
                    const progressBar = document.getElementById('buildProgress');
                    progressBar.style.width = data.progress + '%';
                }
                
                // Update status and time
                if (data.status) {
                    document.getElementById('buildStatus').textContent = data.status;
                }
                
                // Update build time
                if (buildStartTime) {
                    const elapsed = Math.floor((new Date() - buildStartTime) / 1000);
                    const minutes = Math.floor(elapsed / 60);
                    const seconds = elapsed % 60;
                    document.getElementById('buildTime').textContent = 
                        `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                }
                
                // Update status badge based on completion
                if (data.completed) {
                    if (data.model_status === 'ready') {
                        document.getElementById('buildStatusBadge').textContent = 'Success';
                        document.getElementById('buildStatusBadge').className = 'badge bg-success ms-2';
                    } else if (data.model_status === 'failed') {
                        document.getElementById('buildStatusBadge').textContent = 'Failed';
                        document.getElementById('buildStatusBadge').className = 'badge bg-danger ms-2';
                    }
                    
                    clearInterval(buildLogsInterval);
                    buildLogsInterval = null;
                }
            }
        })
        .catch(error => {
            console.error('Error fetching build logs:', error);
            document.getElementById('buildStatus').textContent = 'Error fetching logs';
        });
    }

    function clearBuildLogs() {
        document.getElementById('buildLogsContent').textContent = '';
        document.getElementById('buildProgress').style.width = '0%';
        document.getElementById('buildStatus').textContent = 'Logs cleared';
        document.getElementById('buildTime').textContent = '00:00';
        document.getElementById('lastUpdate').textContent = 'Never updated';
        document.getElementById('logLines').textContent = '0 lines';
        lastLogLength = 0;
    }

    function toggleAutoScroll() {
        autoScrollEnabled = !autoScrollEnabled;
        const btn = document.getElementById('autoScrollBtn');
        
        if (autoScrollEnabled) {
            btn.innerHTML = '<i class="fas fa-arrow-down me-1"></i>Auto-scroll';
            btn.className = 'btn btn-sm btn-outline-success';
            // Scroll to bottom when enabling
            const logsContainer = document.getElementById('logsContainer');
            logsContainer.scrollTop = logsContainer.scrollHeight;
        } else {
            btn.innerHTML = '<i class="fas fa-pause me-1"></i>Paused';
            btn.className = 'btn btn-sm btn-outline-warning';
        }
    }

    function downloadLogs() {
        const logsContent = document.getElementById('buildLogsContent').textContent;
        const modelName = document.getElementById('buildLogsModelName').textContent;
        const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
        
        const blob = new Blob([logsContent], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `docker-build-logs-${modelName}-${timestamp}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    // Stop polling when modal is closed
    document.getElementById('buildLogsModal').addEventListener('hidden.bs.modal', function() {
        if (buildLogsInterval) {
            clearInterval(buildLogsInterval);
            buildLogsInterval = null;
        }
        currentModelId = null;
    });

    // Container Logs Functions
    let containerLogsInterval = null;
    let currentContainerModelId = null;
    let containerStartTime = null;
    let autoScrollContainerEnabled = true;
    let lastContainerLogLength = 0;

    function startContainerLogsPolling(modelId) {
        currentContainerModelId = modelId;
        containerStartTime = new Date();
        lastContainerLogLength = 0;
        autoScrollContainerEnabled = true;
        
        // Update UI
        document.getElementById('containerStatusBadge').textContent = 'Running';
        document.getElementById('containerStatusBadge').className = 'badge bg-success ms-2';
        document.getElementById('autoScrollContainerBtn').innerHTML = '<i class="fas fa-arrow-down me-1"></i>Auto-scroll';
        document.getElementById('autoScrollContainerBtn').className = 'btn btn-sm btn-outline-success';
        
        refreshContainerLogs();
        
        // Poll every 1 second for real-time updates
        containerLogsInterval = setInterval(() => {
            refreshContainerLogs();
        }, 1000);
    }

    function refreshContainerLogs() {
        if (!currentContainerModelId) return;
        
        fetch(`{{ url('admin/models') }}/${currentContainerModelId}/container-logs`, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.logs) {
                const logsContent = document.getElementById('containerLogsContent');
                const logsContainer = document.getElementById('containerLogsContainer');
                
                // Check if content has changed
                if (data.logs.length !== lastContainerLogLength) {
                    logsContent.textContent = data.logs;
                    lastContainerLogLength = data.logs.length;
                    
                    // Auto-scroll if enabled
                    if (autoScrollContainerEnabled) {
                        logsContainer.scrollTop = logsContainer.scrollHeight;
                    }
                    
                    // Update line count
                    const lines = data.logs.split('\n').length;
                    document.getElementById('logLinesContainer').textContent = `${lines} lines`;
                    
                    // Update last update time
                    const now = new Date();
                    document.getElementById('lastUpdateContainer').textContent = now.toLocaleTimeString();
                }
                
                // Update status badge based on completion
                if (data.completed) {
                    document.getElementById('containerStatusBadge').textContent = 'Stopped';
                    document.getElementById('containerStatusBadge').className = 'badge bg-secondary ms-2';
                    
                    clearInterval(containerLogsInterval);
                    containerLogsInterval = null;
                }
            }
        })
        .catch(error => {
            console.error('Error fetching container logs:', error);
            document.getElementById('containerStatusBadge').textContent = 'Error';
        });
    }

    function clearContainerLogs() {
        document.getElementById('containerLogsContent').textContent = '';
        document.getElementById('lastUpdateContainer').textContent = 'Never updated';
        document.getElementById('logLinesContainer').textContent = '0 lines';
        lastContainerLogLength = 0;
    }

    function toggleAutoScrollContainer() {
        autoScrollContainerEnabled = !autoScrollContainerEnabled;
        const btn = document.getElementById('autoScrollContainerBtn');
        
        if (autoScrollContainerEnabled) {
            btn.innerHTML = '<i class="fas fa-arrow-down me-1"></i>Auto-scroll';
            btn.className = 'btn btn-sm btn-outline-success';
            // Scroll to bottom when enabling
            const logsContainer = document.getElementById('containerLogsContainer');
            logsContainer.scrollTop = logsContainer.scrollHeight;
        } else {
            btn.innerHTML = '<i class="fas fa-pause me-1"></i>Paused';
            btn.className = 'btn btn-sm btn-outline-warning';
        }
    }

    function downloadContainerLogs() {
        const logsContent = document.getElementById('containerLogsContent').textContent;
        const modelName = document.getElementById('containerLogsModelName').textContent;
        const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
        
        const blob = new Blob([logsContent], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `container-logs-${modelName}-${timestamp}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    // Stop polling when modal is closed
    document.getElementById('containerLogsModal').addEventListener('hidden.bs.modal', function() {
        if (containerLogsInterval) {
            clearInterval(containerLogsInterval);
            containerLogsInterval = null;
        }
        currentContainerModelId = null;
    });

    // Debug: Add event listener to Docker Info button
    document.addEventListener('DOMContentLoaded', function() {
        console.log('=== DOM LOADED ===');
        console.log('Looking for Docker info button...');
        
        const dockerInfoButton = document.getElementById('dockerInfoBtn');
        console.log('Found Docker info button:', dockerInfoButton);
        
        if (dockerInfoButton) {
            console.log('Adding event listener to Docker info button');
            dockerInfoButton.addEventListener('click', function(e) {
                console.log('=== DOCKER INFO BUTTON CLICKED ===');
                console.log('Event:', e);
                checkDockerInfo(e);
            });
        } else {
            console.error('Docker info button not found!');
        }
        
        // Test if JavaScript is working
        console.log('JavaScript is working - DOM loaded successfully');
        
    });



    // Docker Info
    function checkDockerInfo(event) {
        console.log('=== DOCKER INFO FUNCTION CALLED ===');
        console.log('Docker info button clicked');
        console.log('Event:', event);
        console.log('Event target:', event.target);
        console.log('Event currentTarget:', event.currentTarget);
        
        // Prevent default behavior
        event.preventDefault();
        event.stopPropagation();
        
        const button = event.target;
        console.log('Button element:', button);
        console.log('Button HTML:', button.innerHTML);
        
        const originalHTML = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Checking...';
        
        const url = '{{ url("admin/docker/info") }}';
        console.log('Fetching from:', url);
        console.log('CSRF Token:', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        
        fetch(url, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.info) {
                // Create modal to display Docker info
                const modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.id = 'dockerInfoModal';
                modal.innerHTML = `
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-docker me-2"></i>Docker System Information
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <pre class="bg-light p-3 rounded">${data.info}</pre>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
                
                const bootstrapModal = new bootstrap.Modal(modal);
                bootstrapModal.show();
                
                // Remove modal from DOM after it's hidden
                modal.addEventListener('hidden.bs.modal', function() {
                    document.body.removeChild(modal);
                });
            } else if (data.error) {
                alert('Docker Info Error: ' + data.error);
            } else {
                alert('Failed to get Docker information - no data received');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to get Docker information: ' + error.message);
        })
        .finally(() => {
            button.disabled = false;
            button.innerHTML = originalHTML;
        });
    }



    // Helper function to show alerts
    function showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Remove any existing alerts
        $('.alert').remove();
        
        // Add new alert at the top of the card body
        $('.card-body').prepend(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            $('.alert').fadeOut();
        }, 5000);
    }
</script>
@endsection 