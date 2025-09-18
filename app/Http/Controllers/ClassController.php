<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    /**
     * Display a listing of the classes.
     */
    public function index()
    {
        $classes = ClassModel::with(['course.faculty', 'enrollments'])->get();
        return view('classes.index', compact('classes'));
    }
}
