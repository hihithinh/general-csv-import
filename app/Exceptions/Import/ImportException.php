<?php

namespace App\Exceptions\Import;

use Exception;

class ImportException extends Exception
{
    protected array $context = [];

    /**
     * Set exception context
     *
     * @param array $context
     * @return $this
     */
    public function setContext(array $context)
    {
        $this->context = $context;
        return $this;
    }

    /**
     * Get exception context
     *
     * @return array
     */
    public function context()
    {
        return $this->context;
    }

    /**
     * Add context data
     *
     * @param string $key
     * @param mixed $value
     * @return $this
     */
    public function addContext(string $key, $value)
    {
        $this->context[$key] = $value;
        return $this;
    }

    /**
     * Create a new import exception with context
     *
     * @param string $message
     * @param array $context
     * @return static
     */
    public static function withContext(string $message, array $context = [])
    {
        return (new static($message))->setContext($context);
    }
}
