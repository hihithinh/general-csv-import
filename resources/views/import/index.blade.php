@extends('layouts.app')

@section('title', 'CSV Import - Course Management System')
@section('page-title', 'Advanced CSV Import System (インポートシステム)')

@push('styles')
<style>
    .stage-indicator {
        display: flex;
        justify-content: space-between;
        margin-bottom: 2rem;
    }
    .stage {
        flex: 1;
        text-align: center;
        padding: 1rem;
        border-radius: 0.5rem;
        margin: 0 0.25rem;
        transition: all 0.3s ease;
    }
    .stage.active {
        background-color: #0d6efd;
        color: white;
    }
    .stage.completed {
        background-color: #198754;
        color: white;
    }
    .stage.failed {
        background-color: #dc3545;
        color: white;
    }
    .stage.pending {
        background-color: #f8f9fa;
        color: #6c757d;
        border: 1px solid #dee2e6;
    }
    .stage-clickable:hover {
        background-color: #e9ecef;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .stage-clickable.completed:hover {
        background-color: #157347;
    }
    .stage-clickable.active:hover {
        background-color: #0b5ed7;
    }
    .command-preview {
        max-height: 600px;
        overflow-y: auto;
        font-family: 'Courier New', monospace;
        font-size: 0.875rem;
    }
    .import-summary {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        padding: 1rem;
        margin-bottom: 1rem;
    }
    .summary-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .summary-stat {
        flex: 1;
        min-width: 120px;
        text-align: center;
        padding: 0.5rem;
        border-radius: 0.25rem;
        background: white;
        border: 1px solid #e9ecef;
    }
    .summary-stat.error {
        background: #f8d7da;
        border-color: #f5c6cb;
        color: #721c24;
    }
    .progress-container {
        display: none;
    }
    .spinner-border-sm {
        width: 1rem;
        height: 1rem;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1"><i class="bi bi-cloud-upload"></i> Advanced CSV Import System</h2>
                <p class="text-muted mb-0">Staged Import Workflow with Japanese Headers Support</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">

                        <!-- Stage Indicator -->
                        <div class="stage-indicator">
                            <div class="stage active stage-clickable" id="stage-upload" data-stage="upload" style="cursor: pointer;">
                                <i class="bi bi-cloud-upload"></i><br>
                                <strong>Step 1: Upload & Validate</strong><br>
                                <small>Select CSV file and validate structure</small>
                            </div>
                            <div class="stage pending stage-clickable" id="stage-review" data-stage="review" style="cursor: pointer;">
                                <i class="bi bi-eye"></i><br>
                                <strong>Step 2: Review & Confirm</strong><br>
                                <small>Review commands and fix errors</small>
                            </div>
                            <div class="stage pending" id="stage-execute" data-stage="execute">
                                <i class="bi bi-play-circle"></i><br>
                                <strong>Step 3: Import Results</strong><br>
                                <small>Execute import and show results</small>
                            </div>
                        </div>

                        <!-- Alert Messages -->
                        <div id="alert-container"></div>

                        <!-- Progress Bar -->
                        <div class="progress-container">
                            <div class="progress mb-3">
                                <div class="progress-bar" role="progressbar" style="width: 0%" id="import-progress"></div>
                            </div>
                        </div>

                        <!-- Upload Form -->
                        <div id="upload-section">
                            <form id="upload-form" enctype="multipart/form-data">
                                @csrf

                                <div class="mb-3">
                                    <label for="type" class="form-label">CSV Type</label>
                                    <select class="form-select" id="type" name="type" required>
                                        <option value="">Select CSV Type</option>
                                        <option value="1">Faculties (学部 - Khoa)</option>
                                        <option value="2">Students (学生 - Sinh viên)</option>
                                        <option value="3">Courses (科目 - Môn học)</option>
                                        <option value="4">Classes (クラス - Lớp học)</option>
                                        <option value="5">Enrollments (履修 - Đăng ký học)</option>
                                    </select>
                                    <div class="form-text">Select the type of data you want to import (Japanese headers required)</div>
                                </div>

                                <div class="mb-3">
                                    <label for="csv" class="form-label">CSV File</label>
                                    <input type="file" class="form-control" id="csv" name="csv" accept=".csv,.txt" required>
                                    <div class="form-text">Upload a CSV file with Japanese headers (max 2MB)</div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary" id="upload-btn">
                                        <span class="spinner-border spinner-border-sm d-none" id="upload-spinner"></span>
                                        <i class="bi bi-cloud-upload"></i> Upload & Generate Script Plan
                                    </button>
                                </div>
                            </form>
                        </div>


                        <!-- Review Section -->
                        <div id="review-section" style="display: none;">
                            <h5><i class="bi bi-eye"></i> Step 2: Review Import Plan</h5>

                            <!-- Import Summary (Separate Section) -->
                            <div id="import-summary" style="display: none;"></div>

                            <!-- Commands Preview (Larger Section) -->
                            <div class="mt-3">
                                <h6><i class="bi bi-list-check"></i> Commands Preview</h6>
                                <div id="script-results" class="command-preview border p-3 bg-light"></div>
                            </div>

                            <div class="d-grid gap-2 mt-3">
                                <button class="btn btn-success" id="review-btn">
                                    <span class="spinner-border spinner-border-sm d-none" id="review-spinner"></span>
                                    <i class="bi bi-play-circle"></i> Execute Import
                                </button>
                                <button class="btn btn-outline-secondary" id="back-to-upload-btn">
                                    <i class="bi bi-arrow-left"></i> Back to Upload
                                </button>
                            </div>
                        </div>

                        <!-- Execute Section -->
                        <div id="execute-section" style="display: none;">
                            <h5><i class="bi bi-play-circle"></i> Step 3: Execute Import</h5>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                <strong>Warning:</strong> This will execute the import commands and modify your database.
                                Please review the commands above before proceeding.
                            </div>
                            <div class="d-grid">
                                <button class="btn btn-success" id="execute-btn">
                                    <span class="spinner-border spinner-border-sm d-none" id="execute-spinner"></span>
                                    Execute Import
                                </button>
                            </div>
                        </div>

                        <!-- Results Section -->
                        <div id="results-section" style="display: none;">
                            <h5><i class="bi bi-check-circle-fill text-success"></i> Step 3: Import Results</h5>
                            <div id="import-results"></div>
                            <div class="mt-3">
                                <button class="btn btn-primary" onclick="location.reload()">Start New Import</button>
                                <a href="{{ route('import.history.view') }}" class="btn btn-outline-secondary ms-2">View Import History</a>
                            </div>
                        </div>

                        <!-- Import Instructions -->
                        <div class="mt-5">
                            <h5><i class="bi bi-info-circle"></i> CSV Format Requirements (Japanese Headers)</h5>
                            <div class="accordion" id="importInstructions">
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="facultiesHeader">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#facultiesCollapse">
                                            <i class="bi bi-building"></i> Faculties CSV Format (学部)
                                        </button>
                                    </h2>
                                    <div id="facultiesCollapse" class="accordion-collapse collapse" data-bs-parent="#importInstructions">
                                        <div class="accordion-body">
                                            <strong>Required Japanese Header:</strong> 学部名<br>
                                            <strong>Data Language:</strong> English (for developer clarity)<br>
                                            <strong>Example:</strong><br>
                                            <code>
                                                学部名<br>
                                                Information Technology Faculty<br>
                                                Economics Faculty<br>
                                                Foreign Languages Faculty
                                            </code>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="studentsHeader">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#studentsCollapse">
                                            <i class="bi bi-person"></i> Students CSV Format (学生)
                                        </button>
                                    </h2>
                                    <div id="studentsCollapse" class="accordion-collapse collapse" data-bs-parent="#importInstructions">
                                        <div class="accordion-body">
                                            <strong>Required Japanese Headers:</strong> 学生番号,氏名,メールアドレス<br>
                                            <strong>Data Language:</strong> English names, English emails<br>
                                            <strong>Example:</strong><br>
                                            <code>
                                                学生番号,氏名,メールアドレス<br>
                                                B20CN123,Nguyen Van An,an.nv@university.edu<br>
                                                B20KT456,Tran Thi Binh,binh.tt@university.edu
                                            </code>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="coursesHeader">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#coursesCollapse">
                                            <i class="bi bi-book"></i> Courses CSV Format (科目)
                                        </button>
                                    </h2>
                                    <div id="coursesCollapse" class="accordion-collapse collapse" data-bs-parent="#importInstructions">
                                        <div class="accordion-body">
                                            <strong>Required Japanese Headers:</strong> 科目コード,科目名,学部名<br>
                                            <strong>Dependencies:</strong> Faculty must exist before importing courses<br>
                                            <strong>Data Language:</strong> English course names and faculty names<br>
                                            <strong>Example:</strong><br>
                                            <code>
                                                科目コード,科目名,学部名<br>
                                                CS101,Object-Oriented Programming,Information Technology Faculty<br>
                                                EC202,Microeconomics,Economics Faculty
                                            </code>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="classesHeader">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#classesCollapse">
                                            <i class="bi bi-calendar3"></i> Classes CSV Format (クラス)
                                        </button>
                                    </h2>
                                    <div id="classesCollapse" class="accordion-collapse collapse" data-bs-parent="#importInstructions">
                                        <div class="accordion-body">
                                            <strong>Required Japanese Headers:</strong> クラスコード,学期,科目コード,学部名,科目名<br>
                                            <strong>Dependencies:</strong> Course must exist before importing classes<br>
                                            <strong>Data Language:</strong> English semester names and course info<br>
                                            <strong>Example:</strong><br>
                                            <code>
                                                クラスコード,学期,科目コード,学部名,科目名<br>
                                                CS101-T2S,Spring 2025,CS101,Information Technology Faculty,Object-Oriented Programming<br>
                                                EC202-C4S,Spring 2025,EC202,Economics Faculty,Microeconomics
                                            </code>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="enrollmentsHeader">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#enrollmentsCollapse">
                                            <i class="bi bi-clipboard-check"></i> Enrollments CSV Format (履修)
                                        </button>
                                    </h2>
                                    <div id="enrollmentsCollapse" class="accordion-collapse collapse" data-bs-parent="#importInstructions">
                                        <div class="accordion-body">
                                            <strong>Required Japanese Headers:</strong> 学生番号,クラスコード,成績,氏名,メールアドレス,科目コード,科目名,学部名,学期<br>
                                            <strong>Dependencies:</strong> Student and Class must exist before importing enrollments<br>
                                            <strong>Data Language:</strong> English names and course info<br>
                                            <strong>Example:</strong><br>
                                            <code>
                                                学生番号,クラスコード,成績,氏名,メールアドレス,科目コード,科目名,学部名,学期<br>
                                                B20CN123,CS101-T2S,8.5,Nguyen Van An,an.nv@university.edu,CS101,Object-Oriented Programming,Information Technology Faculty,Spring 2025
                                            </code>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        // Global variables
        let currentSessionId = null;
        let currentStage = 'upload';

        // Stage management functions
        function updateStage(stage) {
            // Reset all stages
            document.querySelectorAll('.stage').forEach(s => {
                s.className = 'stage pending';
            });

            // Update stages based on current stage (simplified 3-step workflow)
            const stages = ['upload', 'review', 'execute'];
            const currentIndex = stages.indexOf(stage);

            for (let i = 0; i <= currentIndex; i++) {
                const stageElement = document.getElementById(`stage-${stages[i]}`);
                if (stageElement) {
                    if (i < currentIndex) {
                        stageElement.className = 'stage completed';
                    } else if (i === currentIndex) {
                        stageElement.className = 'stage active';
                    }
                }
            }

            // Show/hide sections - only handle existing sections
            const sections = ['upload-section', 'review-section', 'execute-section', 'results-section'];
            sections.forEach(sectionId => {
                const section = document.getElementById(sectionId);
                if (section) {
                    section.style.display = 'none';
                }
            });

            // Show the appropriate section
            const targetSection = document.getElementById(`${stage}-section`);
            if (targetSection) {
                targetSection.style.display = 'block';
            }

            currentStage = stage;
        }

        function showAlert(type, message) {
            const alertContainer = document.getElementById('alert-container');
            if (alertContainer) {
                alertContainer.innerHTML = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;
            }
        }

        function showProgress(show = true) {
            const progressContainer = document.querySelector('.progress-container');
            if (progressContainer) {
                progressContainer.style.display = show ? 'block' : 'none';
            }
        }

        function updateProgress(percent) {
            const progressBar = document.getElementById('import-progress');
            if (progressBar) {
                progressBar.style.width = percent + '%';
                progressBar.textContent = percent + '%';
            }
        }

        // Upload form handler - Step 1: Upload & Validate & Generate Script
        const uploadForm = document.getElementById('upload-form');
        if (uploadForm) {
            uploadForm.addEventListener('submit', async function(e) {
                e.preventDefault();

                const uploadBtn = document.getElementById('upload-btn');
                const uploadSpinner = document.getElementById('upload-spinner');

                if (uploadBtn) {
                    uploadBtn.disabled = true;
                    uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
                }
                if (uploadSpinner) {
                    uploadSpinner.classList.remove('d-none');
                }

            const formData = new FormData(this);

            try {
                // Step 1a: Upload & Validate CSV
                showAlert('info', 'Step 1: Uploading and validating CSV...');
                const uploadResponse = await fetch('{{ route("import.upload") }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                const uploadResult = await uploadResponse.json();

                if (!uploadResponse.ok) {
                    showAlert('danger', uploadResult.message || 'Upload failed');
                    return;
                }

                currentSessionId = uploadResult.session_id;
                showAlert('success', 'CSV uploaded and validated successfully!');

                // Step 1b: Generate Script Plan automatically
                showAlert('info', 'Generating script plan...');
                const scriptResponse = await fetch('{{ route("import.script") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        session_id: currentSessionId
                    })
                });

                const scriptResult = await scriptResponse.json();

                if (!scriptResponse.ok) {
                    showAlert('danger', scriptResult.message || 'Script generation failed');
                    return;
                }

                // Move to Step 2: Review & Execute
                showAlert('success', 'Script plan generated successfully! Ready for execution.');
                updateStage('review');
                displayScriptResults(scriptResult);

            } catch (error) {
                showAlert('danger', 'Network error: ' + error.message);
            } finally {
                if (uploadBtn) {
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<i class="bi bi-cloud-upload"></i> Upload & Generate Script Plan';
                }
                if (uploadSpinner) {
                    uploadSpinner.classList.add('d-none');
                }
            }
        });
        }

        // Review button handler - Step 2: Execute Script
        const reviewBtn = document.getElementById('review-btn');
        if (reviewBtn) {
            reviewBtn.addEventListener('click', async function() {
                if (!currentSessionId) {
                    showAlert('danger', 'No active session. Please upload a CSV first.');
                    return;
                }

                const reviewSpinner = document.getElementById('review-spinner');

                this.disabled = true;
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Executing Import...';
                if (reviewSpinner) {
                    reviewSpinner.classList.remove('d-none');
                }

            try {
                // Step 2: Execute the import directly
                showAlert('info', 'Step 2: Executing import script...');
                const response = await fetch('{{ route("import.execute") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        session_id: currentSessionId
                    })
                });

                const result = await response.json();

                if (response.ok) {
                    showAlert('success', 'Import executed successfully!');
                    updateStage('execute');
                    displayImportResults(result);
                } else {
                    showAlert('danger', result.message || 'Import execution failed');
                }
            } catch (error) {
                showAlert('danger', 'Network error: ' + error.message);
            } finally {
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-play-circle"></i> Execute Import';
                if (reviewSpinner) {
                    reviewSpinner.classList.add('d-none');
                }
            }
        });
        }

        // Back to Upload button handler
        const backToUploadBtn = document.getElementById('back-to-upload-btn');
        if (backToUploadBtn) {
            backToUploadBtn.addEventListener('click', function() {
                // Reset to upload stage
                updateStage('upload');

                // Clear session data
                currentSessionId = null;

                // Clear form
                const uploadForm = document.getElementById('upload-form');
                if (uploadForm) {
                    uploadForm.reset();
                }

                // Clear results
                const importSummary = document.getElementById('import-summary');
                const scriptResults = document.getElementById('script-results');
                if (importSummary) {
                    importSummary.style.display = 'none';
                    importSummary.innerHTML = '';
                }
                if (scriptResults) {
                    scriptResults.innerHTML = '';
                }

                // Show success message
                showAlert('info', 'Returned to upload step. You can now select a new CSV file.');
            });
        }

        // Stage navigation click handlers
        document.addEventListener('DOMContentLoaded', function() {
            const stageClickables = document.querySelectorAll('.stage-clickable');
            stageClickables.forEach(stage => {
                stage.addEventListener('click', function() {
                    const targetStage = this.getAttribute('data-stage');
                    const currentStageIndex = ['upload', 'review', 'execute'].indexOf(currentStage);
                    const targetStageIndex = ['upload', 'review', 'execute'].indexOf(targetStage);

                    // Only allow navigation to previous stages or current stage
                    if (targetStageIndex <= currentStageIndex) {
                        handleStageNavigation(targetStage);
                    } else {
                        showAlert('warning', 'You cannot skip ahead to future steps. Please complete the current step first.');
                    }
                });
            });
        });

        function handleStageNavigation(targetStage) {
            switch(targetStage) {
                case 'upload':
                    // Reset to upload stage
                    updateStage('upload');
                    currentSessionId = null;

                    // Clear form
                    const uploadForm = document.getElementById('upload-form');
                    if (uploadForm) {
                        uploadForm.reset();
                    }

                    // Clear results
                    const importSummary = document.getElementById('import-summary');
                    const scriptResults = document.getElementById('script-results');
                    if (importSummary) {
                        importSummary.style.display = 'none';
                        importSummary.innerHTML = '';
                    }
                    if (scriptResults) {
                        scriptResults.innerHTML = '';
                    }

                    showAlert('info', 'Returned to upload step. You can select a new CSV file.');
                    break;

                case 'review':
                    // Only allow if we have session data
                    if (currentSessionId) {
                        updateStage('review');
                        showAlert('info', 'Returned to review step. You can review the generated commands.');
                    } else {
                        showAlert('warning', 'No session data available. Please upload a CSV file first.');
                        updateStage('upload');
                    }
                    break;

                default:
                    showAlert('warning', 'Invalid stage navigation.');
            }
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Check if session data is provided from backend
            @if(isset($sessionData) && $sessionData)
                initializeWithSessionData(@json($sessionData));
            @else
                updateStage('upload');
            @endif
        });

        // Initialize page with existing session data
        function initializeWithSessionData(sessionData) {
            console.log('Initializing with session data:', sessionData);

            // Set current session ID
            currentSessionId = sessionData.id;

            // Update UI based on session status
            switch(sessionData.status) {
                case 'uploaded':
                    updateStage('validate');
                    updateProgress(20);
                    showAlert('info', `Resumed session ${sessionData.id}. File "${sessionData.file_name}" is ready for validation.`);
                    break;

                case 'validated':
                    updateStage('script');
                    updateProgress(40);
                    showAlert('info', `Resumed session ${sessionData.id}. File "${sessionData.file_name}" has been validated and is ready for script generation.`);

                    // Show validation results if available
                    if (sessionData.validation_results) {
                        displayValidationResults(sessionData.validation_results);
                    }
                    break;

                case 'scripted':
                    updateStage('review');
                    updateProgress(50);
                    showAlert('info', `Resumed session ${sessionData.id}. Script has been generated and is ready for review.`);

                    // Show validation results and script data
                    if (sessionData.validation_results) {
                        displayValidationResults(sessionData.validation_results);
                    }
                    if (sessionData.script_data) {
                        displayScriptResults(sessionData.script_data);
                    }
                    break;

                case 'reviewed':
                    updateStage('execute');
                    updateProgress(60);
                    showAlert('info', `Resumed session ${sessionData.id}. Commands have been reviewed and are ready for execution.`);

                    // Show all previous results
                    if (sessionData.validation_results) {
                        displayValidationResults(sessionData.validation_results);
                    }
                    if (sessionData.script_data) {
                        displayScriptResults(sessionData.script_data);
                    }
                    break;

                case 'failed':
                    updateStage('upload');
                    updateProgress(0);
                    showAlert('warning', `Retrying failed session ${sessionData.id}. You can start over or resume from any completed stage.`);

                    // Show import results/errors if available
                    if (sessionData.import_results) {
                        displayImportResults(sessionData.import_results);
                    }
                    break;

                case 'completed':
                    updateStage('upload');
                    updateProgress(100);
                    showAlert('success', `Session ${sessionData.id} was completed successfully. You can start a new import.`);

                    // Show final results
                    if (sessionData.import_results) {
                        displayImportResults(sessionData.import_results);
                    }
                    break;

                default:
                    updateStage('upload');
                    updateProgress(0);
                    showAlert('info', `Resumed session ${sessionData.id}. Starting from upload stage.`);
            }
        }

        // Helper function to display validation results
        function displayValidationResults(validationResults) {
            if (!validationResults) return;

            const uploadSection = document.getElementById('upload-section');
            const validationSection = document.getElementById('validation-section');
            const resultsDiv = document.getElementById('validation-results');

            if (uploadSection) uploadSection.style.display = 'none';
            if (validationSection) validationSection.style.display = 'block';

            if (!resultsDiv) return;
            resultsDiv.innerHTML = `
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i>
                    <strong>Validation completed successfully!</strong>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <h6>File Information:</h6>
                        <ul class="list-unstyled">
                            <li><strong>Rows:</strong> ${validationResults.total_rows || 'N/A'}</li>
                            <li><strong>Columns:</strong> ${validationResults.total_columns || 'N/A'}</li>
                            <li><strong>Type:</strong> ${validationResults.import_type_name || 'N/A'}</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Validation Status:</h6>
                        <ul class="list-unstyled">
                            <li><i class="bi bi-check-circle text-success"></i> Headers validated</li>
                            <li><i class="bi bi-check-circle text-success"></i> Data structure verified</li>
                            <li><i class="bi bi-check-circle text-success"></i> Ready for processing</li>
                        </ul>
                    </div>
                </div>
            `;
        }

        // Helper function to display script results
        function displayScriptResults(scriptData) {
            if (!scriptData) return;

            const validationSection = document.getElementById('validation-section');
            const scriptSection = document.getElementById('script-section');
            const resultsDiv = document.getElementById('script-results');

            if (validationSection) validationSection.style.display = 'none';
            if (scriptSection) scriptSection.style.display = 'block';

            if (!resultsDiv) return;
            let commands = [];

            try {
                commands = typeof scriptData === 'string' ? JSON.parse(scriptData) : scriptData;
                if (!Array.isArray(commands)) {
                    commands = commands.commands || [];
                }
            } catch (e) {
                console.error('Error parsing script data:', e);
                commands = [];
            }

            let previewHtml = `
                <div class="alert alert-success">
                    <i class="bi bi-gear"></i>
                    <strong>Script generated successfully!</strong>
                    Found ${commands.length} command(s) to execute.
                </div>
            `;

            let hasErrors = false;
            commands.forEach((command, index) => {
                const commandType = command.type || 'unknown';
                if (commandType === 'error') {
                    hasErrors = true;
                }
                const badgeClass = {
                    'create': 'bg-success',
                    'update': 'bg-warning',
                    'delete': 'bg-danger',
                    'nothing_changed': 'bg-secondary',
                    'error': 'bg-danger'
                }[commandType] || 'bg-info';

                const cardClass = commandType === 'error' ? 'border-danger' : '';

                const rowNumber = commandType === 'error' && command.data && command.data.row_number
                    ? command.data.row_number
                    : (index + 1);

                previewHtml += `
                    <div class="card mb-2 ${cardClass}">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center ${commandType === 'error' ? 'bg-danger text-white' : ''}">
                            <span><strong>Command ${index + 1}</strong> ${commandType === 'error' ? '<i class="bi bi-exclamation-triangle ms-2"></i>' : ''}</span>
                            <span class="badge ${badgeClass}">${commandType.toUpperCase()}</span>
                        </div>
                        <div class="card-body py-2">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Table:</strong> ${command.table || 'Unknown'}<br>
                                    <strong>CSV Row:</strong> ${rowNumber}
                                </div>
                                <div class="col-md-6">
                                    <strong>Data Fields:</strong><br>
                                    <small class="text-muted">
                `;

                if (command.data && typeof command.data === 'object') {
                    if (commandType === 'error') {
                        // Special handling for error commands
                        previewHtml += `<div class="alert alert-danger mb-2">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Validation Error:</strong> ${command.data.error || 'Unknown error'}
                        </div>`;

                        // Show raw data from the command structure
                        if (command.rawData && command.rawData.length > 0) {
                            const rawDataDisplay = command.rawData.map(item =>
                                item === null ? '<em class="text-muted">empty</em>' : item
                            ).join(', ');
                            previewHtml += `<strong>Raw CSV Data:</strong> <code class="text-danger">[${rawDataDisplay}]</code><br>`;
                        }

                        // Show additional error details if available
                        if (command.data.row_number) {
                            previewHtml += `<strong>CSV Row Number:</strong> <span class="badge bg-danger">${command.data.row_number}</span><br>`;
                        }
                    } else {
                        // Show data fields for non-error commands
                        Object.keys(command.data).forEach(key => {
                            const value = command.data[key];
                            let displayValue;

                            if (typeof value === 'object' && value !== null) {
                                if (value.query && value.bindings) {
                                    displayValue = `<span class="text-info">${value.query}</span>`;
                                } else {
                                    displayValue = `<span class="text-warning">${JSON.stringify(value)}</span>`;
                                }
                            } else {
                                displayValue = `<span class="text-success">${value}</span>`;
                            }

                            previewHtml += `${key}: <code>${displayValue}</code><br>`;
                        });

                        // Show raw CSV data for successful commands
                        if (command.rawData && command.rawData.length > 0) {
                            const rawDataDisplay = command.rawData.map(item =>
                                item === null ? '<em class="text-muted">null</em>' : item
                            ).join(', ');
                            previewHtml += `<strong>CSV Data:</strong> <code class="text-info">[${rawDataDisplay}]</code><br>`;
                        }

                        // Show queries if available
                        if (command.queries && Object.keys(command.queries).length > 0) {
                            previewHtml += `<strong>Query Fields:</strong><br>`;
                            Object.keys(command.queries).forEach(key => {
                                previewHtml += `&nbsp;&nbsp;${key}: <code class="text-primary">${command.queries[key]}</code><br>`;
                            });
                        }
                    }
                }

                previewHtml += `
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });

            // Display Import Summary separately
            const commandCounts = {
                create: 0,
                update: 0,
                delete: 0,
                nothing_changed: 0,
                error: 0
            };

            commands.forEach(command => {
                const type = command.type || 'unknown';
                if (commandCounts.hasOwnProperty(type)) {
                    commandCounts[type]++;
                }
            });

            // Display Import Summary in separate section
            displayImportSummary(commandCounts, commands.length, hasErrors);

            // Display Commands Preview without summary
            if (resultsDiv) {
                resultsDiv.innerHTML = previewHtml;
            }

            // Disable/Enable review button based on errors
            const reviewBtnForUpdate = document.getElementById('review-btn');
            if (reviewBtnForUpdate) {
                reviewBtnForUpdate.disabled = hasErrors;
                if (hasErrors) {
                    reviewBtnForUpdate.classList.add('btn-secondary');
                    reviewBtnForUpdate.classList.remove('btn-success');
                    reviewBtnForUpdate.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Cannot Execute - Fix Errors First';
                } else {
                    reviewBtnForUpdate.classList.add('btn-success');
                    reviewBtnForUpdate.classList.remove('btn-secondary');
                    reviewBtnForUpdate.innerHTML = '<i class="bi bi-play-circle"></i> Execute Import';
                }
            }
        }

        // Helper function to display import summary
        function displayImportSummary(commandCounts, totalCommands, hasErrors) {
            const summaryDiv = document.getElementById('import-summary');
            if (!summaryDiv) return;

            let summaryHtml = `
                <div class="import-summary">
                    <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Import Summary</h5>
                    <div class="summary-stats">
                        <div class="summary-stat">
                            <div class="h4 text-success mb-1">${commandCounts.create}</div>
                            <small class="text-muted">Create</small>
                        </div>
                        <div class="summary-stat">
                            <div class="h4 text-warning mb-1">${commandCounts.update}</div>
                            <small class="text-muted">Update</small>
                        </div>
                        <div class="summary-stat">
                            <div class="h4 text-danger mb-1">${commandCounts.delete}</div>
                            <small class="text-muted">Delete</small>
                        </div>
                        <div class="summary-stat">
                            <div class="h4 text-secondary mb-1">${commandCounts.nothing_changed}</div>
                            <small class="text-muted">No Change</small>
                        </div>
                        <div class="summary-stat ${commandCounts.error > 0 ? 'error' : ''}">
                            <div class="h4 mb-1">${commandCounts.error}</div>
                            <small>Errors</small>
                        </div>
                        <div class="summary-stat">
                            <div class="h4 text-primary mb-1">${totalCommands}</div>
                            <small class="text-muted">Total</small>
                        </div>
                    </div>
                    ${hasErrors ? `
                    <div class="alert alert-danger mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>Import cannot proceed!</strong> There are ${commandCounts.error} error(s) that must be fixed before import.
                    </div>
                    ` : ''}
                </div>
            `;

            if (summaryDiv) {
                summaryDiv.innerHTML = summaryHtml;
                summaryDiv.style.display = 'block';
            }
        }

        // Helper function to display import results
        function displayImportResults(importResults) {
            if (!importResults) return;

            const executeSection = document.getElementById('execute-section');
            const resultsSection = document.getElementById('results-section');
            const resultsDiv = document.getElementById('import-results');

            if (executeSection) executeSection.style.display = 'none';
            if (resultsSection) resultsSection.style.display = 'block';

            if (!resultsDiv) return;

            try {
                const results = typeof importResults === 'string' ? JSON.parse(importResults) : importResults;

                let resultsHtml = '';
                if (results.success) {
                    const stats = results.statistics || {};
                    resultsHtml = `
                        <div class="alert alert-success">
                            <h6><i class="bi bi-check-circle"></i> Import Completed Successfully</h6>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Import Statistics:</h6>
                                <ul class="list-unstyled">
                                    <li><strong>Created:</strong> <span class="badge bg-success">${stats.created || 0}</span></li>
                                    <li><strong>Updated:</strong> <span class="badge bg-warning">${stats.updated || 0}</span></li>
                                    <li><strong>Deleted:</strong> <span class="badge bg-danger">${stats.deleted || 0}</span></li>
                                    <li><strong>No change:</strong> <span class="badge bg-secondary">${stats.nothing_changed || 0}</span></li>
                                    <li><strong>Total processed:</strong> <span class="badge bg-primary">${stats.total_processed || 0}</span></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Execution Details:</h6>
                                <ul class="list-unstyled">
                                    <li><strong>Session ID:</strong> ${currentSessionId}</li>
                                    <li><strong>Execution Time:</strong> ${results.execution_time ? results.execution_time + ' ms' : 'N/A'}</li>
                                </ul>
                            </div>
                        </div>
                    `;
                } else {
                    resultsHtml = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Import failed!</strong> ${results.message || 'Unknown error occurred.'}
                        </div>
                    `;
                }

                if (resultsDiv) {
                    resultsDiv.innerHTML = resultsHtml;
                }
            } catch (e) {
                console.error('Error parsing import results:', e);
                if (resultsDiv) {
                    resultsDiv.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Could not parse import results.</strong>
                        </div>
                    `;
                }
            }
        }
    </script>
@endpush
