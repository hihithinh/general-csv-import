<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /**
     * Display a listing of the students.
     */
    public function index()
    {
        $students = Student::with('enrollments')->get();
        
        // Calculate statistics
        $totalStudents = $students->count();
        $enrolledStudents = $students->filter(function($student) {
            return $student->enrollments->count() > 0;
        })->count();
        
        $averageGrade = $students->filter(function($student) {
            return $student->enrollments->count() > 0;
        })->flatMap(function($student) {
            return $student->enrollments->pluck('grade');
        })->filter()->avg();
        
        return view('students.index', compact('students', 'totalStudents', 'enrolledStudents', 'averageGrade'));
    }
}
