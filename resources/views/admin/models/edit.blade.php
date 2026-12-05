@extends('layout.admin')

@section('content')
<div class="container mt-4">
    <h2>Edit Model</h2>
    <form action="{{ route('admin.models.update', $model->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $model->name) }}" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description">{{ old('description', $model->description) }}</textarea>
        </div>
        <div class="mb-3">
            <label for="port" class="form-label">Port</label>
            <input type="number" class="form-control" id="port" name="port" value="{{ old('port', $model->port) }}" required>
        </div>
        <button type="submit" class="btn btn-primary">Update Model</button>
        <a href="{{ route('admin.models.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection 