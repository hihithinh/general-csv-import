<?php

namespace App\Services;

use App\Models\Import\Command;
use App\Models\Import\ImportSession;
use App\Enums\Import\EImportCommandType;
use App\Exceptions\Import\ImportException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportService
{
    /**
     * Execute import commands for a session
     *
     * @param ImportSession $session
     * @return array
     */
    public function executeImportSession(ImportSession $session)
    {
        if (!$session->isStatus(ImportSession::STATUS_REVIEWED)) {
            throw new ImportException('Import session must be reviewed before execution');
        }

        $session->markAsStarted();

        // Use database transaction to ensure all-or-nothing behavior
        return DB::transaction(function () use ($session) {
            try {
                $commands = $session->getCommands();
                $statistics = [
                    'created' => 0,
                    'updated' => 0,
                    'deleted' => 0,
                    'nothing_changed' => 0,
                    'total_processed' => 0,
                ];
                $errors = [];

                foreach ($commands as $command) {
                    $commandType = $command->getType();

                    // Check if command has error type - if so, fail immediately
                    if ($commandType !== null && EImportCommandType::is($commandType, EImportCommandType::ERROR)) {
                        $errorMessage = $command->getData()['error'] ?? 'Unknown error in command';
                        throw new ImportException("Import failed at row {$command->getRowNumber()}: {$errorMessage}");
                    }

                    $result = $this->executeImportCommand($command);

                    // Track statistics by command type
                    if ($result > 0) {
                        switch ($commandType) {
                            case EImportCommandType::CREATE:
                                $statistics['created']++;
                                break;
                            case EImportCommandType::UPDATE:
                                $statistics['updated']++;
                                break;
                            case EImportCommandType::DELETE:
                                $statistics['deleted']++;
                                break;
                            case EImportCommandType::NOTHING_CHANGED:
                                $statistics['nothing_changed']++;
                                break;
                        }
                    }
                    $statistics['total_processed']++;

                    // Update progress
                    $session->processed_rows++;
                    if ($session->processed_rows % 10 == 0) {
                        $session->save();
                    }
                }

                // If we reach here, all commands executed successfully
                $session->markAsCompleted();

                return [
                    'success' => true,
                    'statistics' => $statistics,
                    'errors' => [],
                ];

            } catch (\Exception $e) {
                // Any exception will cause transaction rollback
                $errorDetails = [
                    'general_error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ];

                $session->markAsFailed($errorDetails);

                Log::error('Import session failed', [
                    'session_id' => $session->id,
                    'error' => $e->getMessage(),
                ]);

                throw $e; // Re-throw to trigger transaction rollback
            }
        });
    }

    /**
     * Execute a single import command
     *
     * @param Command $command
     * @return int
     */
    public function executeImportCommand(Command $command)
    {
            $commandType = $command->getType();

            if ($commandType !== null && EImportCommandType::is($commandType, EImportCommandType::ERROR)) {
                return 0;
            }

            $hasAnyChanges = $commandType !== null && in_array($commandType, [
                EImportCommandType::CREATE,
                EImportCommandType::UPDATE,
                EImportCommandType::DELETE,
            ]);

            // Execute before commands
            foreach ($command->getBeforeCommands() as $beforeCommand) {
                $hasAnyChanges |= $this->executeImportCommand($beforeCommand);
            }

            // Get repository for the table
            $repository = $this->getRepositoryFromTableName($command->getTable());

            $commandType = $command->getType();
            switch ($commandType) {
                case EImportCommandType::CREATE:
                    $instanceData = $command->getParsedData();
                    $instance = $repository->create($instanceData);
                    if ($command->hasInstanceName()) {
                        $command->addInstance($command->getInstanceName(), $instance);
                    }
                    break;

                case EImportCommandType::UPDATE:
                    $queries = $command->getParsedQueries();
                    $instanceData = $command->getParsedData();
                    $instances = $repository->where($queries)->get();

                    foreach ($instances as $instance) {
                        $instance->update($instanceData);
                    }

                    if ($command->hasInstanceName()) {
                        $command->addInstance($command->getInstanceName(), $instances->first());
                    }
                    break;

                case EImportCommandType::DELETE:
                    $queries = $command->getParsedQueries();
                    $instances = $repository->where($queries)->get();

                    foreach ($instances as $instance) {
                        $instance->delete();
                    }

                    if ($command->hasInstanceName()) {
                        $command->addInstance($command->getInstanceName(), $instances->first());
                    }
                    break;

                case EImportCommandType::NOTHING_CHANGED:
                    if ($command->hasInstanceName()) {
                        $queries = $command->getParsedQueries();
                        $instances = $repository->where($queries)->get();
                        $command->addInstance($command->getInstanceName(), $instances->first());
                    }
                    break;
            }

            // Execute after commands
            foreach ($command->getAfterCommands() as $afterCommand) {
                $hasAnyChanges |= $this->executeImportCommand($afterCommand);
            }

            return $hasAnyChanges ? 1 : 0;
    }

    /**
     * Get repository/model class from table name
     *
     * @param string $tableName
     * @return mixed
     */
    protected function getRepositoryFromTableName(string $tableName)
    {
        $modelMap = config('import.models');

        if (!isset($modelMap[$tableName])) {
            throw new ImportException("No model found for table: {$tableName}, please check config/import.php");
        }

        return new $modelMap[$tableName];
    }

    /**
     * Generate script plan from commands
     *
     * @param array $commands
     * @return array
     */
    public function generateScriptPlan(array $commands)
    {
        $plan = [
            'total_commands' => count($commands),
            'operations' => [
                'create' => 0,
                'update' => 0,
                'delete' => 0,
                'nothing_changed' => 0,
            ],
            'affected_tables' => [],
            'dependencies' => [],
        ];

        foreach ($commands as $commandData) {
            $command = new Command($commandData);

            // Count operations
            $type = $command->getType();
            if ($type !== null && isset($plan['operations'][$type])) {
                $plan['operations'][$type]++;
            }

            // Track affected tables
            $table = $command->getTable();
            if (!in_array($table, $plan['affected_tables'])) {
                $plan['affected_tables'][] = $table;
            }

            // Track dependencies
            if (!empty($command->getBeforeCommands())) {
                $plan['dependencies'][] = [
                    'command' => $command->getTable(),
                    'depends_on' => array_map(function($cmd) {
                        return $cmd->getTable();
                    }, $command->getBeforeCommands()),
                ];
            }
        }

        return $plan;
    }
}
