<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    protected $fillable = [
        'faculty_id',
        'code',
        'name',
    ];

    /**
     * Get the faculty that owns the course.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Get the classes for the course.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(ClassModel::class);
    }

    /**
     * Get all enrollments through classes for this course.
     */
    public function enrollments(): HasManyThrough
    {
        return $this->hasManyThrough(Enrollment::class, ClassModel::class);
    }
}
