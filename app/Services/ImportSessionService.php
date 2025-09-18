<?php

namespace App\Services;

use App\Helpers\FileHelper;
use App\Models\Import\ImportSession;
use App\Models\Import\Command;
use App\Exceptions\Import\ImportException;
use App\Helpers\CsvHelper;
use App\Helpers\EncodingHelper;
use App\Helpers\ValidatorHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportSessionService
{
    /**
     * Store uploaded CSV file and create import session
     *
     * @param array $data
     * @return array
     */
    public function store(array $data)
    {
        $type = $data['type'];
        $csv = $data['csv'];
        $encoding = $data['encoding'];

        // Ensure imports directory exists
        $importsPath = storage_path('app/imports');
        if (!is_dir($importsPath)) {
            mkdir($importsPath, 0755, true);
        }

        // Generate unique filename
        $fileName = time() . '_' . Str::random(10) . '.' . $csv->getClientOriginalExtension();

        // Store file with error checking
        try {
            $filePath = $csv->storeAs('imports', $fileName, 'local');

            if (!$filePath) {
                throw new ImportException('Failed to store uploaded file');
            }

            $fullPath = storage_path('app/' . $filePath);

            // Verify file was actually stored
            if (!file_exists($fullPath)) {
                throw new ImportException('File was not properly stored at: ' . $fullPath);
            }

            // Count total rows in CSV
            $totalRows = $this->countCsvRows($fullPath);

            // Create import session
            $session = ImportSession::create([
                'type' => $type,
                'file_path' => $filePath,
                'file_name' => $csv->getClientOriginalName(),
                'encoding' => $encoding,
                'status' => ImportSession::STATUS_UPLOADED,
                'total_rows' => $totalRows,
                'processed_rows' => 0,
            ]);

            return [
                'session' => $session,
                'file_path' => $filePath,
            ];

        } catch (\Exception $e) {
            throw new ImportException('File storage failed: ' . $e->getMessage());
        }
    }

    /**
     * Process CSV and generate import commands
     *
     * @param int $type
     * @param ImportSession $session
     * @return void
     */
    public function processImportCSV(int $type, ImportSession $session)
    {
        $config = config("import.{$type}");
        if (empty($config)) {
            throw new ImportException('Import type configuration not found');
        }

        $filePath = storage_path('app/' . $session->file_path);
        $commands = $this->generateCommandsFromCsv($filePath, $config, $session->encoding, $type);

        // Store commands in session
        $session->setCommands($commands);
        $session->updateStatus(ImportSession::STATUS_VALIDATED);
        $session->save();
    }

    /**
     * Generate import commands from CSV data using advanced mapping with helper classes
     *
     * @param string $filePath
     * @param array $config
     * @param string $encoding
     * @param int $type
     * @return array
     */
    protected function generateCommandsFromCsv(string $filePath, array $config, string $encoding, int $type)
    {
        $commands = [];

        // Use EncodingHelper to get proper file pointer with UTF-8 conversion
        $csvData = EncodingHelper::getFilePointerUtf8($filePath, $encoding);

        // Read header row - already converted to UTF-8 by EncodingHelper
        $headers = FileHelper::fgetcsv($csvData);

        // Validate headers against expected Japanese headers using CsvHelper
        $expectedHeaders = CsvHelper::getCsvHeaders($type);
        $this->validateCsvHeaders($headers, $expectedHeaders);

        // Create field name to position mapping
        $fieldMapping = [];
        foreach ($config['validate'] as $field) {
            $fieldMapping[$field['name']] = $field['position'] - 1;
        }

        $rowIndex = 1;
        while (($row = FileHelper::fgetcsv($csvData)) !== false) {
            // Data is already in UTF-8 thanks to EncodingHelper
            $command = $this->createAdvancedCommandFromRow($row, $config, $fieldMapping, $rowIndex);
            if ($command) {
                $commands[] = $command->toArray();
            }

            $rowIndex++;
        }

        fclose($csvData);
        return $commands;
    }

    /**
     * Validate CSV headers against expected headers
     *
     * @param array $actualHeaders
     * @param array $expectedHeaders
     * @throws ImportException
     */
    protected function validateCsvHeaders(array $actualHeaders, array $expectedHeaders)
    {
        if (count($actualHeaders) !== count($expectedHeaders)) {
            throw new ImportException(
                "CSV header count mismatch. Expected " . count($expectedHeaders) .
                " columns, got " . count($actualHeaders)
            );
        }

        foreach ($expectedHeaders as $index => $expectedHeader) {
            $actualHeader = trim($actualHeaders[$index] ?? '');
            if ($actualHeader !== $expectedHeader) {
                throw new ImportException(
                    "CSV header validation failed at position " . ($index + 1) .
                    ". Expected '{$expectedHeader}', got '{$actualHeader}'"
                );
            }
        }
    }

    /**
     * Create advanced command from CSV row using sophisticated mapping
     *
     * @param array $row
     * @param array $config
     * @param array $fieldMapping
     * @param int $rowIndex
     * @return Command|null
     */
    protected function createAdvancedCommandFromRow(array $row, array $config, array $fieldMapping, int $rowIndex)
    {
        try {
            // Create CSV data context for expression evaluation
            $csvContext = [];
            foreach ($fieldMapping as $fieldName => $position) {
                $csvContext[$fieldName] = isset($row[$position]) ? trim($row[$position]) : '';
            }

            $commandData = $this->buildCommandFromMapping($config['mapping'], $csvContext);
            $commandData['rawData'] = $row;
            $commandData['rowNumber'] = $rowIndex;

            return new Command($commandData);
        } catch (ImportException $e) {
            // Create ERROR command instead of returning null
            \Log::error("Validation failed for row {$rowIndex}: " . $e->getMessage());

            return new Command([
                'type' => 'error',
                'table' => $config['mapping']['rootCommand']['table'] ?? 'unknown',
                'data' => [
                    'error' => $e->getMessage(),
                    'row_number' => $rowIndex,
                    'raw_data' => $row
                ],
                'rawData' => $row,
                'rowNumber' => $rowIndex
            ]);
        } catch (\Exception $e) {
            // Create ERROR command for unexpected errors
            \Log::error("Unexpected error creating command for row {$rowIndex}: " . $e->getMessage());

            return new Command([
                'type' => 'error',
                'table' => $config['mapping']['rootCommand']['table'] ?? 'unknown',
                'data' => [
                    'error' => 'Unexpected error: ' . $e->getMessage(),
                    'row_number' => $rowIndex,
                    'raw_data' => $row
                ],
                'rawData' => $row,
                'rowNumber' => $rowIndex
            ]);
        }
    }

    /**
     * Build command data from mapping configuration
     *
     * @param array $mapping
     * @param array $csvContext
     * @return array
     */
    protected function buildCommandFromMapping(array $mapping, array $csvContext)
    {
        $commandData = [];

        // Process before commands
        if (!empty($mapping['before'])) {
            $commandData['before'] = [];
            foreach ($mapping['before'] as $name => $beforeConfig) {
                $beforeCommand = [
                    'type' => 'nothing_changed', // Set type to find existing records
                    'table' => $beforeConfig['table'],
                    'name' => $name,
                    'queries' => $this->processExpressions($beforeConfig['queries'], $csvContext),
                ];
                $commandData['before'][] = $beforeCommand;
            }
        }

        // Process root command
        if (!empty($mapping['rootCommand'])) {
            $rootCommand = $mapping['rootCommand'];
            $commandData['table'] = $rootCommand['table'];
            $commandData['name'] = $rootCommand['name'] ?? null;

            if (!empty($rootCommand['queries'])) {
                $commandData['queries'] = $this->processExpressions($rootCommand['queries'], $csvContext);
            }

            if (!empty($rootCommand['data'])) {
                $commandData['data'] = $this->processExpressions($rootCommand['data'], $csvContext);
            }

            // Determine command type based on existing records
            $commandData['type'] = $this->determineCommandType(
                $rootCommand['table'],
                $commandData['queries'] ?? [],
                $commandData['data'] ?? [],
                $rootCommand['type'] ?? null
            );
        }

        return $commandData;
    }

    /**
     * Determine command type based on existing records
     *
     * @param string $table
     * @param array $queries
     * @param array $data
     * @param string|null $explicitType
     * @return string
     */
    protected function determineCommandType(string $table, array $queries, array $data, ?string $explicitType = null)
    {
        // If explicit type is provided, use it
        if ($explicitType) {
            return $explicitType;
        }

        // If no queries provided, default to create
        if (empty($queries)) {
            return 'create';
        }

        // Get model class for the table from config
        $modelMap = config('import.models', []);

        if (!isset($modelMap[$table])) {
            return 'create'; // Default to create if model not found
        }

        $modelClass = $modelMap[$table];

        try {
            // Validate foreign key references before determining command type
            $this->validateForeignKeyReferences($table, $data);

            // Build query to check if record exists
            $query = $modelClass::query();
            foreach ($queries as $field => $value) {
                // Skip binding arrays for now - they need to be resolved first
                if (is_array($value)) {
                    return 'create'; // Default to create for complex queries
                }
                $query->where($field, $value);
            }

            $existingRecord = $query->first();

            if (!$existingRecord) {
                return 'create'; // Record doesn't exist, create new
            }

            // Record exists, check if data has changed
            $hasChanges = false;
            foreach ($data as $field => $value) {
                // Skip binding arrays for now
                if (is_array($value)) {
                    continue;
                }

                if ($existingRecord->$field != $value) {
                    $hasChanges = true;
                    break;
                }
            }

            return $hasChanges ? 'update' : 'nothing_changed';

        } catch (\Exception $e) {
            // If there's a validation error, throw it to be caught at higher level
            throw new ImportException($e->getMessage());
        }
    }

    /**
     * Process expressions like csv('field') and ref('instance.property')
     *
     * @param array $expressions
     * @param array $csvContext
     * @return array
     */
    protected function processExpressions(array $expressions, array $csvContext)
    {
        $processed = [];

        foreach ($expressions as $key => $expression) {
            if (is_string($expression)) {
                // Handle csv('field') expressions
                if (preg_match("/csv\('([^']+)'\)/", $expression, $matches)) {
                    $fieldName = $matches[1];
                    $value = $csvContext[$fieldName] ?? '';

                    // Validate required fields are not empty
                    if (empty(trim($value)) && $this->isRequiredField($key)) {
                        throw new ImportException("Required field '{$key}' is empty or missing in CSV data");
                    }

                    $processed[$key] = $value;
                }
                // Handle ref('instance.property') expressions - convert to binding format
                elseif (preg_match("/ref\('([^.]+)\.([^']+)'\)/", $expression, $matches)) {
                    $instanceName = $matches[1];
                    $property = $matches[2];
                    $processed[$key] = [
                        'query' => '{1}',
                        'bindings' => [
                            '{1}' => "\${$instanceName}.{$property}"
                        ]
                    ];
                }
                else {
                    $processed[$key] = $expression;
                }
            } else {
                $processed[$key] = $expression;
            }
        }

        return $processed;
    }

    /**
     * Check if a field is required based on common field names
     *
     * @param string $fieldName
     * @return bool
     */
    protected function isRequiredField(string $fieldName): bool
    {
        $requiredFields = [
            'name', 'code', 'student_code', 'class_code', 'full_name',
            'email', 'faculty_id', 'course_id', 'student_id', 'class_id'
        ];

        return in_array($fieldName, $requiredFields);
    }

    /**
     * Validate foreign key references exist
     *
     * @param string $table
     * @param array $data
     * @throws ImportException
     */
    protected function validateForeignKeyReferences(string $table, array $data)
    {
        $foreignKeyMappings = [
            'courses' => [
                'faculty_id' => ['table' => 'faculties', 'field' => 'name', 'model' => \App\Models\Faculty::class]
            ],
            'classes' => [
                'course_id' => ['table' => 'courses', 'field' => 'code', 'model' => \App\Models\Course::class]
            ],
            'enrollments' => [
                'student_id' => ['table' => 'students', 'field' => 'student_code', 'model' => \App\Models\Student::class],
                'class_id' => ['table' => 'classes', 'field' => 'class_code', 'model' => \App\Models\ClassModel::class]
            ]
        ];

        if (!isset($foreignKeyMappings[$table])) {
            return; // No foreign keys to validate for this table
        }

        foreach ($foreignKeyMappings[$table] as $foreignKey => $mapping) {
            if (!isset($data[$foreignKey])) {
                continue; // Foreign key not present in data
            }

            $value = $data[$foreignKey];

            // Skip binding arrays - they will be resolved later
            if (is_array($value)) {
                continue;
            }

            // Skip empty values
            if (empty(trim($value))) {
                throw new ImportException("Foreign key '{$foreignKey}' cannot be empty");
            }

            // Check if referenced record exists
            $model = $mapping['model'];
            $exists = $model::where($mapping['field'], $value)->exists();

            if (!$exists) {
                throw new ImportException("Referenced {$mapping['table']} with {$mapping['field']} '{$value}' does not exist");
            }
        }
    }

    /**
     * Process before commands configuration
     *
     * @param array $beforeConfig
     * @param array $row
     * @return array
     */
    protected function processBeforeCommands(array $beforeConfig, array $row)
    {
        $beforeCommands = [];

        foreach ($beforeConfig as $beforeCommand) {
            $commandData = [
                'type' => $beforeCommand['type'] ?? 'create',
                'table' => $beforeCommand['table'],
                'name' => $beforeCommand['name'] ?? null,
                'data' => [],
            ];

            // Map fields for before command
            if (!empty($beforeCommand['fields'])) {
                foreach ($beforeCommand['fields'] as $field => $csvIndex) {
                    if (isset($row[$csvIndex - 1])) {
                        $commandData['data'][$field] = trim($row[$csvIndex - 1]);
                    }
                }
            }

            $beforeCommands[] = $commandData;
        }

        return $beforeCommands;
    }

    /**
     * Count total rows in CSV file
     *
     * @param string $filePath
     * @return int
     */
    protected function countCsvRows(string $filePath)
    {
        $count = 0;
        $handle = fopen($filePath, 'r');

        // Skip header
        FileHelper::fgetcsv($handle);

        while (FileHelper::fgetcsv($handle) !== false) {
            $count++;
        }

        fclose($handle);
        return $count;
    }

    /**
     * Get import session by ID
     *
     * @param int $id
     * @return ImportSession
     */
    public function getSession(int $id)
    {
        return ImportSession::findOrFail($id);
    }

    /**
     * Update session status
     *
     * @param ImportSession $session
     * @param string $status
     * @return bool
     */
    public function updateSessionStatus(ImportSession $session, string $status)
    {
        return $session->updateStatus($status);
    }
}
