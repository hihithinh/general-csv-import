<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Faculty extends Model
{
    protected $fillable = [
        'name',
    ];

    /**
     * Get the courses for the faculty.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * Get all classes through courses for this faculty.
     */
    public function classes(): HasManyThrough
    {
        return $this->hasManyThrough(ClassModel::class, Course::class);
    }
}
