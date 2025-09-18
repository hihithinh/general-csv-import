<?php

namespace App\Models\Import;

use ArrayAccess;
use Illuminate\Support\Arr;
use JsonSerializable;

class InstanceBag implements ArrayAccess, JsonSerializable
{
    protected array $instances = [];
    
    protected array $nameList = [];

    public function __construct(array $instances = [])
    {
        $this->instances = $instances;
    }

    /**
     * Register instance names from command array to validate binding later
     *
     * @param array $commandArray
     */
    public function registerInstanceNameFromCommandArray(array $commandArray)
    {
        // Register current command instance name
        if (!empty(Arr::get($commandArray, 'name'))) {
            $this->nameList[] = Arr::get($commandArray, 'name');
        }

        // Register before commands instance names
        foreach ((array) Arr::get($commandArray, 'before') as $beforeCommand) {
            $this->registerInstanceNameFromCommandArray($beforeCommand);
        }

        // Register after commands instance names
        foreach ((array) Arr::get($commandArray, 'after') as $afterCommand) {
            $this->registerInstanceNameFromCommandArray($afterCommand);
        }
    }

    /**
     * Get registered instance name list
     *
     * @return array
     */
    public function getNameList()
    {
        return array_unique($this->nameList);
    }

    /**
     * Whether an offset exists
     *
     * @param mixed $offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        return isset($this->instances[$offset]);
    }

    /**
     * Offset to retrieve
     *
     * @param mixed $offset
     * @return mixed
     */
    public function offsetGet($offset): mixed
    {
        return $this->instances[$offset] ?? null;
    }

    /**
     * Assign a value to the specified offset
     *
     * @param mixed $offset
     * @param mixed $value
     */
    public function offsetSet($offset, $value): void
    {
        if (is_null($offset)) {
            $this->instances[] = $value;
        } else {
            $this->instances[$offset] = $value;
        }
    }

    /**
     * Unset an offset
     *
     * @param mixed $offset
     */
    public function offsetUnset($offset): void
    {
        unset($this->instances[$offset]);
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        return $this->instances;
    }

    /**
     * Get all instances
     *
     * @return array
     */
    public function all()
    {
        return $this->instances;
    }

    /**
     * Get instance by dot notation
     *
     * @param string $key
     * @return mixed
     */
    public function get(string $key)
    {
        return Arr::get($this->instances, $key);
    }
}
