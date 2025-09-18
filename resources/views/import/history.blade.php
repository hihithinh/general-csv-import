@extends('layouts.app')

@section('title', 'Import History')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0 text-gray-800">
                    <i class="bi bi-clock-history"></i> Import History
                </h1>
                <a href="{{ route('import.index') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> New Import
                </a>
            </div>

            <!-- Import History Table -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Import Sessions</h6>
                </div>
                <div class="card-body">
                    <div id="loading-spinner" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading import history...</p>
                    </div>

                    <div id="history-content" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="historyTable">
                                <thead>
                                    <tr>
                                        <th>Session ID</th>
                                        <th>File Name</th>
                                        <th>Import Type</th>
                                        <th>Status</th>
                                        <th>Error Details</th>
                                        <th>Created At</th>
                                        <th>Updated At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="history-tbody">
                                    <!-- History rows will be populated here -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <nav aria-label="Import history pagination" id="pagination-nav" style="display: none;">
                            <ul class="pagination justify-content-center" id="pagination-ul">
                                <!-- Pagination links will be populated here -->
                            </ul>
                        </nav>
                    </div>

                    <div id="no-history" class="text-center py-4" style="display: none;">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <h5 class="text-muted mt-3">No Import History</h5>
                        <p class="text-muted">You haven't performed any imports yet.</p>
                        <a href="{{ route('import.index') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Start Your First Import
                        </a>
                    </div>

                    <div id="error-message" class="alert alert-danger" style="display: none;">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span id="error-text"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resume Import Modal -->
<div class="modal fade" id="resumeModal" tabindex="-1" aria-labelledby="resumeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resumeModalLabel">Resume Import Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to resume this import session?</p>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    <strong>Note:</strong> The import script will be regenerated to ensure it's current and compatible with the existing data.
                </div>
                <div id="resume-session-info">
                    <!-- Session info will be populated here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmResumeBtn">
                    <i class="bi bi-play-circle"></i> Resume Import
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentPage = 1;
    let selectedSessionId = null;

    // Load import history on page load
    loadImportHistory();

    // Resume modal event handlers
    const resumeModal = new bootstrap.Modal(document.getElementById('resumeModal'));
    const confirmResumeBtn = document.getElementById('confirmResumeBtn');

    confirmResumeBtn.addEventListener('click', function() {
        if (selectedSessionId) {
            resumeImportSession(selectedSessionId);
        }
    });

    function loadImportHistory(page = 1) {
        showLoading();
        
        fetch(`/import/history/data?page=${page}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                displayHistory(data.sessions);
                displayPagination(data.pagination);
            } else {
                showError(data.message || 'Failed to load import history');
            }
        })
        .catch(error => {
            hideLoading();
            showError('Network error: ' + error.message);
        });
    }

    function displayHistory(sessions) {
        const tbody = document.getElementById('history-tbody');
        const historyContent = document.getElementById('history-content');
        const noHistory = document.getElementById('no-history');

        if (sessions.length === 0) {
            historyContent.style.display = 'none';
            noHistory.style.display = 'block';
            return;
        }

        historyContent.style.display = 'block';
        noHistory.style.display = 'none';

        tbody.innerHTML = '';

        sessions.forEach(session => {
            const row = document.createElement('tr');
            
            const statusBadge = getStatusBadge(session.status);
            const typeName = getTypeName(session.type);
            const canResume = ['uploaded', 'validated', 'scripted', 'reviewed'].includes(session.status);
            const canRetry = session.status === 'failed';
            
            const errorDetails = getErrorDetails(session);
            
            row.innerHTML = `
                <td>${session.id}</td>
                <td>
                    <i class="bi bi-file-earmark-text text-muted"></i>
                    ${session.file_name || 'Unknown'}
                </td>
                <td>
                    <span class="badge bg-info">${typeName}</span>
                </td>
                <td>${statusBadge}</td>
                <td>${errorDetails}</td>
                <td>
                    <small class="text-muted">
                        ${new Date(session.created_at).toLocaleString()}
                    </small>
                </td>
                <td>
                    <small class="text-muted">
                        ${new Date(session.updated_at).toLocaleString()}
                    </small>
                </td>
                <td>
                    ${canResume ? `
                        <button class="btn btn-sm btn-outline-primary" onclick="showResumeModal(${session.id}, '${session.file_name}', '${typeName}', '${session.status}')">
                            <i class="bi bi-play-circle"></i> Resume
                        </button>
                    ` : canRetry ? `
                        <button class="btn btn-sm btn-outline-warning" onclick="showResumeModal(${session.id}, '${session.file_name}', '${typeName}', '${session.status}')">
                            <i class="bi bi-arrow-clockwise"></i> Retry
                        </button>
                    ` : `
                        <span class="text-muted small">
                            ${session.status === 'completed' ? 'Completed' : 'Cannot resume'}
                        </span>
                    `}
                </td>
            `;
            
            tbody.appendChild(row);
        });
    }

    function displayPagination(pagination) {
        const paginationNav = document.getElementById('pagination-nav');
        const paginationUl = document.getElementById('pagination-ul');

        if (pagination.last_page <= 1) {
            paginationNav.style.display = 'none';
            return;
        }

        paginationNav.style.display = 'block';
        paginationUl.innerHTML = '';

        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${pagination.current_page === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `
            <a class="page-link" href="#" onclick="loadImportHistory(${pagination.current_page - 1}); return false;">
                Previous
            </a>
        `;
        paginationUl.appendChild(prevLi);

        // Page numbers
        for (let i = 1; i <= pagination.last_page; i++) {
            const li = document.createElement('li');
            li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
            li.innerHTML = `
                <a class="page-link" href="#" onclick="loadImportHistory(${i}); return false;">
                    ${i}
                </a>
            `;
            paginationUl.appendChild(li);
        }

        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`;
        nextLi.innerHTML = `
            <a class="page-link" href="#" onclick="loadImportHistory(${pagination.current_page + 1}); return false;">
                Next
            </a>
        `;
        paginationUl.appendChild(nextLi);
    }

    function getStatusBadge(status) {
        const statusConfig = {
            'uploaded': { class: 'bg-secondary', text: 'Uploaded' },
            'validated': { class: 'bg-info', text: 'Validated' },
            'reviewed': { class: 'bg-warning', text: 'Reviewed' },
            'completed': { class: 'bg-success', text: 'Completed' },
            'failed': { class: 'bg-danger', text: 'Failed' }
        };
        
        const config = statusConfig[status] || { class: 'bg-secondary', text: status };
        return `<span class="badge ${config.class}">${config.text}</span>`;
    }

    function getTypeName(type) {
        const typeNames = {
            1: 'Faculties',
            2: 'Students', 
            3: 'Courses',
            4: 'Classes',
            5: 'Enrollments'
        };
        return typeNames[type] || `Type ${type}`;
    }

    function getErrorDetails(session) {
        if (session.status !== 'failed') {
            return '<span class="text-muted">-</span>';
        }
        
        let errorHtml = '';
        
        if (session.error_message) {
            errorHtml = `
                <div class="text-danger small">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Error:</strong> ${session.error_message}
                </div>
            `;
        }
        
        if (session.error_details && session.error_details.length > 0) {
            errorHtml += `
                <div class="mt-1">
                    <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#error-details-${session.id}" aria-expanded="false">
                        <i class="bi bi-list-ul"></i> View Details
                    </button>
                    <div class="collapse mt-2" id="error-details-${session.id}">
                        <div class="card card-body small bg-light">
                            <ul class="mb-0">
                                ${session.error_details.map(detail => `<li class="text-danger">${detail}</li>`).join('')}
                            </ul>
                        </div>
                    </div>
                </div>
            `;
        }
        
        if (!session.error_message && (!session.error_details || session.error_details.length === 0)) {
            errorHtml = '<span class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Import failed (no details available)</span>';
        }
        
        return errorHtml;
    }

    window.showResumeModal = function(sessionId, fileName, typeName, status) {
        selectedSessionId = sessionId;
        
        // Determine if this is a resume or retry operation
        const isRetry = status === 'failed';
        const modalTitle = document.getElementById('resumeModalLabel');
        const modalMessage = document.querySelector('#resumeModal .modal-body p');
        const confirmBtn = document.getElementById('confirmResumeBtn');
        
        if (isRetry) {
            modalTitle.textContent = 'Retry Import Session';
            modalMessage.textContent = 'Are you sure you want to retry this failed import session?';
            confirmBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Retry Import';
            confirmBtn.className = 'btn btn-warning';
        } else {
            modalTitle.textContent = 'Resume Import Session';
            modalMessage.textContent = 'Are you sure you want to resume this import session?';
            confirmBtn.innerHTML = '<i class="bi bi-play-circle"></i> Resume Import';
            confirmBtn.className = 'btn btn-primary';
        }
        
        document.getElementById('resume-session-info').innerHTML = `
            <div class="row">
                <div class="col-sm-4"><strong>Session ID:</strong></div>
                <div class="col-sm-8">${sessionId}</div>
            </div>
            <div class="row">
                <div class="col-sm-4"><strong>File Name:</strong></div>
                <div class="col-sm-8">${fileName}</div>
            </div>
            <div class="row">
                <div class="col-sm-4"><strong>Import Type:</strong></div>
                <div class="col-sm-8">${typeName}</div>
            </div>
            <div class="row">
                <div class="col-sm-4"><strong>Current Status:</strong></div>
                <div class="col-sm-8">${getStatusBadge(status)}</div>
            </div>
        `;
        
        resumeModal.show();
    };

    function resumeImportSession(sessionId) {
        const btn = confirmResumeBtn;
        const originalText = btn.innerHTML;
        const isRetry = btn.innerHTML.includes('Retry');
        
        btn.disabled = true;
        btn.innerHTML = isRetry ? 
            '<i class="bi bi-hourglass-split"></i> Retrying...' : 
            '<i class="bi bi-hourglass-split"></i> Resuming...';

        fetch('/import/resume', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                session_id: sessionId
            })
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            if (data.success) {
                resumeModal.hide();
                
                // Show success message and redirect to import page
                const action = isRetry ? 'retried' : 'resumed';
                alert(`Import session ${action} successfully! Redirecting to import page...`);
                window.location.href = '/import?session_id=' + sessionId;
            } else {
                const action = isRetry ? 'retry' : 'resume';
                alert('Error: ' + (data.message || `Failed to ${action} import session`));
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            alert('Network error: ' + error.message);
        });
    }

    function showLoading() {
        document.getElementById('loading-spinner').style.display = 'block';
        document.getElementById('history-content').style.display = 'none';
        document.getElementById('no-history').style.display = 'none';
        document.getElementById('error-message').style.display = 'none';
    }

    function hideLoading() {
        document.getElementById('loading-spinner').style.display = 'none';
    }

    function showError(message) {
        document.getElementById('error-text').textContent = message;
        document.getElementById('error-message').style.display = 'block';
        document.getElementById('history-content').style.display = 'none';
        document.getElementById('no-history').style.display = 'none';
    }

    // Make loadImportHistory available globally for pagination
    window.loadImportHistory = loadImportHistory;
});
</script>
@endsection
