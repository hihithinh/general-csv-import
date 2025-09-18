@extends('layouts.app')

@section('title', 'Classes - Course Management System')
@section('page-title', 'Classes Management (クラス管理)')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-calendar3"></i> Classes (クラス)</h2>
                <p class="text-muted mb-0">Manage class schedules and course sessions</p>
            </div>
            <div>
                <button class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add Class
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="card-title mb-0">Class Schedule</h5>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-primary">{{ $classes?->count() ?? 0 }} Total</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Class Code</th>
                                <th>Semester</th>
                                <th>Course</th>
                                <th>Faculty</th>
                                <th>Enrollments</th>
                                <th>Created Date</th>
                                <th class="pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classes as $class)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark">{{ $class->id }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning">{{ $class->class_code }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-info rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <i class="bi bi-calendar3 text-white"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $class->semester }}</h6>
                                                <small class="text-muted">Academic Term</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-book text-success me-2"></i>
                                            <div>
                                                <span class="fw-bold">{{ $class->course->name }}</span><br>
                                                <small class="text-muted">{{ $class->course->code }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-building text-primary me-2"></i>
                                            <span>{{ $class->course->faculty->name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">{{ $class->enrollments?->count() ?? 0 }} students</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $class->created_at->format('M d, Y') }}</span><br>
                                        <small class="text-muted">{{ $class->created_at->format('H:i') }}</small>
                                    </td>
                                    <td class="pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-secondary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-calendar3" style="font-size: 3rem;"></i>
                                            <h5 class="mt-3">No Classes Found</h5>
                                            <p>Start by importing class data or adding them manually.</p>
                                            <a href="{{ route('import.index') }}" class="btn btn-primary">
                                                <i class="bi bi-cloud-upload"></i> Import Classes
                                            </a>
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

@if(($classes?->count() ?? 0) > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-graph-up"></i> Classes by Semester</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @php
                        $semesterClasses = $classes->groupBy('semester');
                    @endphp
                    @foreach($semesterClasses as $semester => $semesterClassList)
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $semester }}</h6>
                                    <small class="text-muted">{{ $semesterClassList?->count() ?? 0 }} classes</small>
                                </div>
                                <div class="text-info">
                                    <i class="bi bi-calendar3" style="font-size: 1.5rem;"></i>
                                </div>
                            </div>
                            <div class="mt-2">
                                @foreach($semesterClassList->take(3) as $class)
                                    <span class="badge bg-light text-dark me-1 mb-1">{{ $class->class_code }}</span>
                                @endforeach
                                @if(($semesterClassList?->count() ?? 0) > 3)
                                    <span class="badge bg-secondary">+{{ ($semesterClassList?->count() ?? 0) - 3 }} more</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('styles')
<style>
    .avatar-sm {
        width: 40px;
        height: 40px;
    }
</style>
@endpush
