@extends('layouts.app')

@section('title', 'Students - Course Management System')
@section('page-title', 'Students Management (学生管理)')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-person"></i> Students (学生)</h2>
                <p class="text-muted mb-0">Manage student records and enrollment information</p>
            </div>
            <div>
                <button class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add Student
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
                        <h5 class="card-title mb-0">Student Directory</h5>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-primary">{{ $students?->count() ?? 0 }} Total</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Student Code</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Enrollments</th>
                                <th>Created Date</th>
                                <th class="pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $student)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark">{{ $student->id }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">{{ $student->student_code }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-danger rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <i class="bi bi-person text-white"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $student->full_name }}</h6>
                                                <small class="text-muted">Student</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-envelope text-info me-2"></i>
                                            <a href="mailto:{{ $student->email }}" class="text-decoration-none">{{ $student->email }}</a>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $student->classes->count() }} courses</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $student->created_at->format('M d, Y') }}</span><br>
                                        <small class="text-muted">{{ $student->created_at->format('H:i') }}</small>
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
                                    <td colspan="7" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-person" style="font-size: 3rem;"></i>
                                            <h5 class="mt-3">No Students Found</h5>
                                            <p>Start by importing student data or adding them manually.</p>
                                            <a href="{{ route('import.index') }}" class="btn btn-primary">
                                                <i class="bi bi-cloud-upload"></i> Import Students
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

@if($students->count() > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-graph-up"></i> Student Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="border rounded p-3 text-center">
                            <div class="text-primary mb-2">
                                <i class="bi bi-people" style="font-size: 2rem;"></i>
                            </div>
                            <h4 class="mb-1">{{ $students->count() }}</h4>
                            <small class="text-muted">Total Students</small>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="border rounded p-3 text-center">
                            <div class="text-success mb-2">
                                <i class="bi bi-person-check" style="font-size: 2rem;"></i>
                            </div>
                            <h4 class="mb-1">{{ $enrolledStudents }}</h4>
                            <small class="text-muted">Enrolled Students</small>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="border rounded p-3 text-center">
                            <div class="text-info mb-2">
                                <i class="bi bi-book" style="font-size: 2rem;"></i>
                            </div>
                            <h4 class="mb-1">{{ $students->sum(function($student) { return $student->enrollments->count(); }) }}</h4>
                            <small class="text-muted">Total Enrollments</small>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-3">
                        <div class="border rounded p-3 text-center">
                            <div class="text-warning mb-2">
                                <i class="bi bi-trophy" style="font-size: 2rem;"></i>
                            </div>
                            <h4 class="mb-1">{{ number_format($averageGrade ?? 0, 1) }}</h4>
                            <small class="text-muted">Average Grade</small>
                        </div>
                    </div>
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
