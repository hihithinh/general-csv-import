@extends('layouts.app')

@section('title', 'Faculties - Course Management System')
@section('page-title', 'Faculties Management (学部管理)')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-building"></i> Faculties (学部)</h2>
                <p class="text-muted mb-0">Manage university faculties and departments</p>
            </div>
            <div>
                <button class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add Faculty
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
                        <h5 class="card-title mb-0">Faculty Directory</h5>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-primary">{{ $faculties?->count() ?? 0 }} Total</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Faculty Name</th>
                                <th>Courses Count</th>
                                <th>Created Date</th>
                                <th class="pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($faculties as $faculty)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark">{{ $faculty->id }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <i class="bi bi-building text-white"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $faculty->name }}</h6>
                                                <small class="text-muted">Faculty Department</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $faculty->courses?->count() ?? 0 }} courses</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $faculty->created_at->format('M d, Y') }}</span><br>
                                        <small class="text-muted">{{ $faculty->created_at->format('H:i') }}</small>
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
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                            <h5 class="mt-3">No Faculties Found</h5>
                                            <p>Start by importing faculty data or adding them manually.</p>
                                            <a href="{{ route('import.index') }}" class="btn btn-primary">
                                                <i class="bi bi-cloud-upload"></i> Import Faculties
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

@if(($faculties?->count() ?? 0) > 0)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><i class="bi bi-bar-chart"></i> Faculty Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($faculties as $faculty)
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="border rounded p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $faculty->name }}</h6>
                                    <small class="text-muted">{{ $faculty->courses?->count() ?? 0 }} courses</small>
                                </div>
                                <div class="text-primary">
                                    <i class="bi bi-building" style="font-size: 1.5rem;"></i>
                                </div>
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
