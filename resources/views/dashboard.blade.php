@extends('layouts.app')

@section('title', 'Dashboard - Course Management System')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">Welcome to EduSystem</h2>
                <p class="text-muted mb-0">Advanced Course Management & CSV Import System</p>
            </div>
            <div class="text-end">
                <small class="text-muted">Last updated: {{ now()->format('M d, Y H:i') }}</small>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon me-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <h3 class="mb-0">{{ \App\Models\Faculty::count() }}</h3>
                    <small class="text-muted">Faculties (学部)</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon me-3" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="bi bi-book"></i>
                </div>
                <div>
                    <h3 class="mb-0">{{ \App\Models\Course::count() }}</h3>
                    <small class="text-muted">Courses (科目)</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon me-3" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="bi bi-calendar3"></i>
                </div>
                <div>
                    <h3 class="mb-0">{{ \App\Models\ClassModel::count() }}</h3>
                    <small class="text-muted">Classes (クラス)</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon me-3" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <i class="bi bi-person"></i>
                </div>
                <div>
                    <h3 class="mb-0">{{ \App\Models\Student::count() }}</h3>
                    <small class="text-muted">Students (学生)</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions and Recent Activity -->
<div class="row">
    <!-- Quick Actions -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <a href="{{ route('import.index') }}" class="btn btn-outline-primary w-100 py-3">
                            <i class="bi bi-cloud-upload d-block mb-2" style="font-size: 1.5rem;"></i>
                            <strong>Import CSV</strong><br>
                            <small>Upload & Process Data</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('faculties.index') }}" class="btn btn-outline-success w-100 py-3">
                            <i class="bi bi-building d-block mb-2" style="font-size: 1.5rem;"></i>
                            <strong>Manage Faculties</strong><br>
                            <small>View & Edit Faculties</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('students.index') }}" class="btn btn-outline-info w-100 py-3">
                            <i class="bi bi-person d-block mb-2" style="font-size: 1.5rem;"></i>
                            <strong>View Students</strong><br>
                            <small>Student Directory</small>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('courses.index') }}" class="btn btn-outline-warning w-100 py-3">
                            <i class="bi bi-book d-block mb-2" style="font-size: 1.5rem;"></i>
                            <strong>Course Catalog</strong><br>
                            <small>Browse Courses</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Features -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-gear"></i> System Features</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex align-items-center px-0">
                        <i class="bi bi-check-circle-fill text-success me-3"></i>
                        <div>
                            <strong>Advanced CSV Import</strong><br>
                            <small class="text-muted">Staged workflow with Japanese header support</small>
                        </div>
                    </div>
                    <div class="list-group-item d-flex align-items-center px-0">
                        <i class="bi bi-check-circle-fill text-success me-3"></i>
                        <div>
                            <strong>Dependency Resolution</strong><br>
                            <small class="text-muted">Automatic import order management</small>
                        </div>
                    </div>
                    <div class="list-group-item d-flex align-items-center px-0">
                        <i class="bi bi-check-circle-fill text-success me-3"></i>
                        <div>
                            <strong>Encoding Detection</strong><br>
                            <small class="text-muted">UTF-8, SJIS automatic conversion</small>
                        </div>
                    </div>
                    <div class="list-group-item d-flex align-items-center px-0">
                        <i class="bi bi-check-circle-fill text-success me-3"></i>
                        <div>
                            <strong>Transaction Safety</strong><br>
                            <small class="text-muted">Rollback on errors, data integrity</small>
                        </div>
                    </div>
                    <div class="list-group-item d-flex align-items-center px-0">
                        <i class="bi bi-check-circle-fill text-success me-3"></i>
                        <div>
                            <strong>Session Management</strong><br>
                            <small class="text-muted">Track import progress and status</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Workflow Overview -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-diagram-3"></i> Import Workflow Overview</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-cloud-upload text-primary" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Upload</h6>
                            <small class="text-muted">Select CSV file with Japanese headers</small>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Validate</h6>
                            <small class="text-muted">Check structure & encoding</small>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-gear text-info" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Script</h6>
                            <small class="text-muted">Generate import commands</small>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-eye text-warning" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Review</h6>
                            <small class="text-muted">Preview changes</small>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-play-circle text-danger" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Execute</h6>
                            <small class="text-muted">Import to database</small>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <div class="p-3 border rounded">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 2rem;"></i>
                            <h6 class="mt-2 mb-1">Complete</h6>
                            <small class="text-muted">View results</small>
                        </div>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="{{ route('import.index') }}" class="btn btn-primary btn-lg">
                        <i class="bi bi-rocket-takeoff"></i> Start Import Process
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Import Sessions (if any) -->
@if(\App\Models\Import\ImportSession::count() > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Recent Import Sessions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Session ID</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(\App\Models\Import\ImportSession::latest()->take(5)->get() as $session)
                            <tr>
                                <td><code>{{ $session->id }}</code></td>
                                <td>
                                    <span class="badge bg-info">{{ ucfirst($session->type) }}</span>
                                </td>
                                <td>
                                    @switch($session->status)
                                        @case('uploaded')
                                            <span class="badge bg-primary">Uploaded</span>
                                            @break
                                        @case('validated')
                                            <span class="badge bg-info">Validated</span>
                                            @break
                                        @case('scripted')
                                            <span class="badge bg-warning">Scripted</span>
                                            @break
                                        @case('reviewed')
                                            <span class="badge bg-secondary">Reviewed</span>
                                            @break
                                        @case('completed')
                                            <span class="badge bg-success">Completed</span>
                                            @break
                                        @case('failed')
                                            <span class="badge bg-danger">Failed</span>
                                            @break
                                        @default
                                            <span class="badge bg-light text-dark">{{ ucfirst($session->status) }}</span>
                                    @endswitch
                                </td>
                                <td>{{ $session->created_at->format('M d, H:i') }}</td>
                                <td>
                                    @php
                                        $progress = 0;
                                        switch($session->status) {
                                            case 'uploaded': $progress = 25; break;
                                            case 'scripted': $progress = 50; break;
                                            case 'reviewed': $progress = 75; break;
                                            case 'completed': $progress = 100; break;
                                            case 'failed': $progress = 100; break;
                                            default: $progress = 0;
                                        }
                                    @endphp
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar {{ $session->status === 'failed' ? 'bg-danger' : 'bg-success' }}" style="width: {{ $progress }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ $progress }}%</small>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
