<?php

namespace App\Models\Import;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ImportSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'file_path',
        'file_name',
        'encoding',
        'status',
        'total_rows',
        'processed_rows',
        'commands_data',
        'validation_errors',
        'import_errors',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'commands_data' => 'array',
        'validation_errors' => 'array',
        'import_errors' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    const STATUS_UPLOADED = 'uploaded';
    const STATUS_VALIDATED = 'validated';
    const STATUS_SCRIPTED = 'scripted';
    const STATUS_REVIEWED = 'reviewed';
    const STATUS_IMPORTING = 'importing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * Get the commands for this import session
     *
     * @return array
     */
    public function getCommands()
    {
        request()->get('images.1.type'); // request()->all()['images'][1]['type']
        if (empty($this->commands_data)) {
            return [];
        }

        return array_map(function ($commandData) {
            return new Command($commandData);
        }, $this->commands_data);
    }

    /**
     * Set commands for this import session
     *
     * @param array $commands
     */
    public function setCommands(array $commands)
    {
        $this->commands_data = array_map(function ($command) {
            if ($command instanceof Command) {
                return $command->toArray();
            }
            return $command;
        }, $commands);
    }

    /**
     * Check if import session is in a specific status
     *
     * @param string $status
     * @return bool
     */
    public function isStatus(string $status)
    {
        return $this->status === $status;
    }

    /**
     * Update import session status
     *
     * @param string $status
     * @return bool
     */
    public function updateStatus(string $status)
    {
        $this->status = $status;
        return $this->save();
    }

    /**
     * Mark import as started
     */
    public function markAsStarted()
    {
        $this->started_at = now();
        $this->status = self::STATUS_IMPORTING;
        $this->save();
    }

    /**
     * Mark import as completed
     */
    public function markAsCompleted()
    {
        $this->completed_at = now();
        $this->status = self::STATUS_COMPLETED;
        $this->save();
    }

    /**
     * Mark import as failed
     *
     * @param array $errors
     */
    public function markAsFailed(array $errors = [])
    {
        $this->import_errors = $errors;
        $this->status = self::STATUS_FAILED;
        $this->save();
    }

    /**
     * Get progress percentage
     *
     * @return float
     */
    public function getProgressPercentage()
    {
        if ($this->total_rows == 0) {
            return 0;
        }

        return round(($this->processed_rows / $this->total_rows) * 100, 2);
    }
}
