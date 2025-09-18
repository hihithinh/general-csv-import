<?php

namespace App\Http\Controllers;

use App\Helpers\FileHelper;
use App\Services\ImportSessionService;
use App\Services\ImportService;
use App\Models\Import\ImportSession;
use App\Exceptions\Import\ImportException;
use App\Helpers\CsvHelper;
use App\Helpers\EncodingHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ImportController extends Controller
{
    protected $importSessionService;
    protected $advancedImportService;

    public function __construct(ImportSessionService $importSessionService, ImportService $advancedImportService)
    {
        $this->importSessionService = $importSessionService;
        $this->advancedImportService = $advancedImportService;
    }

    /**
     * Show the import form
     */
    public function index(Request $request)
    {
        $sessionId = $request->get('session_id');
        $sessionData = null;

        // If session_id is provided, load the session data
        if ($sessionId) {
            $session = ImportSession::find($sessionId);
            if ($session) {
                $sessionData = [
                    'id' => $session->id,
                    'type' => $session->type,
                    'status' => $session->status,
                    'file_name' => $session->file_name,
                    'file_path' => $session->file_path,
                    'validation_results' => $session->validation_results,
                    'script_data' => $session->script_data,
                    'import_results' => $session->import_results,
                    'created_at' => $session->created_at,
                    'updated_at' => $session->updated_at,
                ];
            }
        }

        return view('import.index', compact('sessionData'));
    }

    /**
     * Process uploaded CSV file (Stage 1: Upload & Validate)
     */
    public function processUploadedCsv(Request $request)
    {
        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:10240',
            'type' => 'required|integer|min:1|max:5'
        ]);

        $type = (int) $request->get('type');
        $csv = $request->file('csv');

        // Get selected type CSV config to validate csv structure
        $config = config("import.{$type}");
        if (empty($config)) {
            return response()->json([
                'message' => 'Selected import type is not configured',
            ], 422);
        }

        // Read CSV header and detect encoding using helper classes
        $csvData = fopen($csv->getPathname(), "r");
        $headers = FileHelper::fgetcsv($csvData);

        // Use EncodingHelper for better encoding detection
        $encoding = EncodingHelper::getEncoding($headers);
        fclose($csvData);

        // Convert encoding if needed using EncodingHelper
        if ($encoding !== 'UTF-8') {
            $headers = EncodingHelper::convert($headers, $encoding, 'UTF-8');
        }

        // Get expected headers using CsvHelper and validate
        try {
            $expectedHeaders = CsvHelper::getCsvHeaders($type);

            if (count($headers) !== count($expectedHeaders)) {
                return response()->json([
                    'message' => "CSV header count mismatch. Expected " . count($expectedHeaders) . " columns, got " . count($headers),
                ], 422);
            }

            foreach ($expectedHeaders as $index => $expectedHeader) {
                $actualHeader = trim($headers[$index] ?? '');
                if ($actualHeader !== $expectedHeader) {
                    return response()->json([
                        'message' => "CSV header validation failed at position " . ($index + 1) . ". Expected '{$expectedHeader}', got '{$actualHeader}'",
                    ], 422);
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Header validation error: ' . $e->getMessage(),
            ], 422);
        }

        try {
            // Save file to storage and create import session
            $records = $this->importSessionService->store([
                'type' => $type,
                'csv' => $csv,
                'encoding' => $encoding,
            ]);

            // Process CSV and generate commands
            $this->importSessionService->processImportCSV($type, $records['session']);

            return response()->json([
                'success' => true,
                'session_id' => $records['session']->id,
                'message' => 'CSV uploaded and validated successfully',
            ]);

        } catch (ImportException $e) {
            return response()->json([
                'message' => 'Import processing failed: ' . $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Unexpected error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate script plan (Stage 2: Script Planning)
     */
    public function generateScriptPlan(Request $request)
    {
        $request->validate([
            'session_id' => 'required|integer|exists:import_sessions,id'
        ]);

        try {
            $session = $this->importSessionService->getSession($request->session_id);

            if (!$session->isStatus(ImportSession::STATUS_VALIDATED)) {
                return response()->json([
                    'message' => 'Session must be validated before generating script plan',
                ], 422);
            }

            $commands = $session->commands_data ?? [];
            $plan = $this->advancedImportService->generateScriptPlan($commands);

            // Update session status to REVIEWED for 3-step workflow
            // In the new workflow, script generation includes review
            $session->updateStatus(ImportSession::STATUS_REVIEWED);

            return response()->json([
                'success' => true,
                'plan' => $plan,
                'commands' => $commands,
                'commands_count' => count($commands),
                'session_id' => $session->id,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate script plan: ' . $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Execute import (Step 2: Execute Import)
     */
    public function executeImport(Request $request)
    {
        try {
            $request->validate([
                'session_id' => 'required|integer|exists:import_sessions,id'
            ]);

            $session = $this->importSessionService->getSession($request->session_id);

            if (!$session->isStatus(ImportSession::STATUS_REVIEWED)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session must be reviewed before execution',
                ], 422);
            }

            // Track execution time
            $startTime = microtime(true);
            $result = $this->advancedImportService->executeImportSession($session);
            $executionTime = round((microtime(true) - $startTime) * 1000, 2); // Convert to milliseconds

            return response()->json([
                'success' => $result['success'],
                'message' => $result['success'] ? 'Import completed successfully' : 'Import completed with errors',
                'statistics' => $result['statistics'],
                'errors' => $result['errors'],
                'session_id' => $session->id,
                'execution_time' => $executionTime, // Add execution time in milliseconds
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Import execution failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to execute import: ' . $e->getMessage(),
                'error_type' => get_class($e),
            ], 500);
        }
    }

    /**
     * Get import history
     */
    public function getHistory(Request $request)
    {
        try {
            $sessions = ImportSession::orderBy('created_at', 'desc')
                ->paginate(20);

            // Transform sessions to include error information for failed imports
            $transformedSessions = $sessions->items();
            foreach ($transformedSessions as $session) {
                if ($session->status === ImportSession::STATUS_FAILED) {
                    // Extract error message and details from import_errors
                    $importErrors = $session->import_errors ?? [];

                    if (isset($importErrors['general_error'])) {
                        $session->error_message = $importErrors['general_error'];
                        $session->error_details = [];
                    } else {
                        // Handle command-specific errors
                        $errorMessages = [];
                        $errorDetails = [];

                        foreach ($importErrors as $error) {
                            if (is_array($error) && isset($error['error'])) {
                                $errorMessages[] = $error['error'];
                                if (isset($error['command'])) {
                                    $errorDetails[] = "Command error: " . $error['error'];
                                }
                            } elseif (is_string($error)) {
                                $errorMessages[] = $error;
                                $errorDetails[] = $error;
                            }
                        }

                        $session->error_message = !empty($errorMessages)
                            ? implode('; ', array_unique($errorMessages))
                            : 'Import failed with unknown error';
                        $session->error_details = array_unique($errorDetails);
                    }
                } else {
                    $session->error_message = null;
                    $session->error_details = [];
                }
            }

            return response()->json([
                'success' => true,
                'sessions' => $transformedSessions,
                'pagination' => [
                    'current_page' => $sessions->currentPage(),
                    'last_page' => $sessions->lastPage(),
                    'per_page' => $sessions->perPage(),
                    'total' => $sessions->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load import history: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resume an incomplete import session
     */
    public function resumeSession(Request $request)
    {
        try {
            $request->validate([
                'session_id' => 'required|integer|exists:import_sessions,id'
            ]);

            $session = $this->importSessionService->getSession($request->session_id);

            // Check if session can be resumed
            if ($session->isStatus(ImportSession::STATUS_COMPLETED)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This import session has already been completed',
                ], 422);
            }

            // Check if CSV file still exists
            $filePath = storage_path('app/' . $session->file_path);
            if (!file_exists($filePath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'CSV file no longer exists. Please upload the file again.',
                ], 422);
            }

            // Regenerate script to ensure it's current
            $this->importSessionService->processImportCSV($session->type, $session);

            return response()->json([
                'success' => true,
                'message' => 'Import session resumed successfully. Script has been regenerated.',
                'session_id' => $session->id,
                'status' => $session->status,
                'file_name' => $session->file_name,
                'type' => $session->type,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Failed to resume import session: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to resume import session: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get import session status
     */
    public function getSessionStatus(Request $request)
    {
        $request->validate([
            'session_id' => 'required|integer|exists:import_sessions,id'
        ]);

        try {
            $session = $this->importSessionService->getSession($request->session_id);

            return response()->json([
                'success' => true,
                'session' => [
                    'id' => $session->id,
                    'status' => $session->status,
                    'total_rows' => $session->total_rows,
                    'processed_rows' => $session->processed_rows,
                    'progress_percentage' => $session->getProgressPercentage(),
                    'validation_errors' => $session->validation_errors,
                    'import_errors' => $session->import_errors,
                    'started_at' => $session->started_at,
                    'completed_at' => $session->completed_at,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to get session status: ' . $e->getMessage(),
            ], 500);
        }
    }
}
