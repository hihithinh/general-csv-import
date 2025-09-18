@extends('layouts.app')

@section('title', 'Courses - Course Management System')
@section('page-title', 'Courses Management (科目管理)')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-book"></i> Courses (科目)</h2>
                <p class="text-muted mb-0">Manage university courses and curriculum</p>
            </div>
            <div>
                <button class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add Course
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
                        <h5 class="card-title mb-0">Course Catalog</h5>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-primary">{{ $courses?->count() ?? 0 }} Total</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Faculty</th>
                                <th>Classes</th>
                                <th>Created Date</th>
                                <th class="pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($courses as $course)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark">{{ $course->id }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $course->code }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-success rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <i class="bi bi-book text-white"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $course->name }}</h6>
                                                <small class="text-muted">Course Subject</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-building text-primary me-2"></i>
                                            <span>{{ $course->faculty->name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning">{{ $course->classes?->count() ?? 0 }} classes</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $course->created_at->format('M d, Y') }}</span><br>
                                        <small class="text-muted">{{ $course->created_at->format('H:i') }}</small>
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
                                            <i class="bi bi-book" style="font-size: 3rem;"></i>
                                            <h5 class="mt-3">No Courses Found</h5>
                                            <p>Start by importing course data or adding them manually.</p>
                                            <a href="{{ route('import.index') }}" class="btn btn-primary">
                                                <i class="bi bi-cloud-upload"></i> Import Courses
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

@if(($courses?->count() ?? 0) > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-pie-chart"></i> Courses by Faculty</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @php
                        $facultyCourses = $courses->groupBy('faculty.name');
                    @endphp
                    @foreach($facultyCourses as $facultyName => $facultyCourseList)
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $facultyName }}</h6>
                                    <small class="text-muted">{{ $facultyCourseList?->count() ?? 0 }} courses</small>
                                </div>
                                <div class="text-success">
                                    <i class="bi bi-book" style="font-size: 1.5rem;"></i>
                                </div>
                            </div>
                            <div class="mt-2">
                                @foreach($facultyCourseList->take(3) as $course)
                                    <span class="badge bg-light text-dark me-1 mb-1">{{ $course->code }}</span>
                                @endforeach
                                @if(($facultyCourseList?->count() ?? 0) > 3)
                                    <span class="badge bg-secondary">+{{ ($facultyCourseList?->count() ?? 0) - 3 }} more</span>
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
