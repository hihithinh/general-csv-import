<?php

namespace App\Enums\Import;

class EImportCommandType
{
    const CREATE = 'create';
    const UPDATE = 'update';
    const DELETE = 'delete';
    const NOTHING_CHANGED = 'nothing_changed';
    const ERROR = 'error';

    /**
     * Get all available command types
     *
     * @return array
     */
    public static function all()
    {
        return [
            self::CREATE,
            self::UPDATE,
            self::DELETE,
            self::NOTHING_CHANGED,
            self::ERROR,
        ];
    }

    /**
     * Check if a command type is valid
     *
     * @param string $type
     * @return bool
     */
    public static function isValid(string $type)
    {
        return in_array($type, self::all());
    }

    /**
     * Check if a command type matches a specific type
     *
     * @param string $type
     * @param string $expectedType
     * @return bool
     */
    public static function is(string $type, string $expectedType)
    {
        return $type === $expectedType;
    }

    /**
     * Get command types that cause changes
     *
     * @return array
     */
    public static function getChangingTypes()
    {
        return [
            self::CREATE,
            self::UPDATE,
            self::DELETE,
        ];
    }

    /**
     * Check if command type causes changes
     *
     * @param string $type
     * @return bool
     */
    public static function causesChanges(string $type)
    {
        return in_array($type, self::getChangingTypes());
    }
}
