<?php

return [
    /**
     * Model mapping for table names to Eloquent model classes
     */
    'models' => [
        'faculties' => \App\Models\Faculty::class,
        'courses' => \App\Models\Course::class,
        'classes' => \App\Models\ClassModel::class,
        'students' => \App\Models\Student::class,
        'enrollments' => \App\Models\Enrollment::class,
    ],
    /**
     * Cấu hình cho việc import Khoa.
     * Đây là dữ liệu gốc, không có phụ thuộc.
     */
    1 => [
        'name' => 'Faculties',
        'validate' => [
            [
                'name' => 'faculty_name',
                'text' => '学部名',
                'rules' => ['required', 'string', 'unique:faculties,name'],
                'position' => 1,
            ],
        ],
        'mapping' => [
            'rootCommand' => [
                'table' => 'faculties',
                'name'  => 'faculty',
                'queries' => [
                    'name' => "csv('faculty_name')",
                ],
                'data' => [
                    'name' => "csv('faculty_name')",
                ],
            ],
        ],
    ],

    /**
     * Cấu hình cho việc import Sinh viên.
     * Đây cũng là dữ liệu gốc, không có phụ thuộc.
     */
    2 => [
        'name' => 'Students',
        'validate' => [
            ['name' => 'student_code', 'text' => '学生番号', 'rules' => ['required', 'string', 'unique:students,student_code'], 'position' => 1],
            ['name' => 'full_name', 'text' => '氏名', 'rules' => ['required', 'string'], 'position' => 2],
            ['name' => 'email', 'text' => 'メールアドレス', 'rules' => ['required', 'email', 'unique:students,email'], 'position' => 3],
        ],
        'mapping' => [
            'rootCommand' => [
                'table' => 'students',
                'name'  => 'student',
                'queries' => [
                    'student_code' => "csv('student_code')",
                ],
                'data' => [
                    'student_code' => "csv('student_code')",
                    'full_name'    => "csv('full_name')",
                    'email'        => "csv('email')",
                ],
            ],
        ],
    ],

    /**
     * Cấu hình cho việc import Môn học.
     * Phụ thuộc vào Khoa (faculties).
     */
    3 => [
        'name' => 'Courses',
        'validate' => [
            ['name' => 'course_code', 'text' => '科目コード', 'rules' => ['required', 'string', 'unique:courses,code'], 'position' => 1],
            ['name' => 'course_name', 'text' => '科目名', 'rules' => ['required', 'string'], 'position' => 2],
            ['name' => 'faculty_name', 'text' => '学部名', 'rules' => ['required', 'string', 'exists:faculties,name'], 'position' => 3],
        ],
        'mapping' => [
            'before' => [
                'faculty' => [
                    'table' => 'faculties',
                    'queries' => ['name' => "csv('faculty_name')"],
                ],
            ],
            'rootCommand' => [
                'table' => 'courses',
                'name'  => 'course',
                'queries' => [
                    'code' => "csv('course_code')",
                ],
                'data' => [
                    'code'       => "csv('course_code')",
                    'name'       => "csv('course_name')",
                    'faculty_id' => "ref('faculty.id')",
                ],
            ],
        ],
    ],

    /**
     * Cấu hình cho việc import Lớp học.
     * Phụ thuộc vào Môn học (courses).
     */
    4 => [
        'name' => 'Classes',
        'validate' => [
            ['name' => 'class_code', 'text' => 'クラスコード', 'rules' => ['required', 'string', 'unique:classes,class_code'], 'position' => 1],
            ['name' => 'semester', 'text' => '学期', 'rules' => ['required', 'string'], 'position' => 2],
            ['name' => 'course_code', 'text' => '科目コード', 'rules' => ['required', 'string', 'exists:courses,code'], 'position' => 3],
            ['name' => 'faculty_name', 'text' => '学部名', 'rules' => ['required', 'string'], 'position' => 4],
            ['name' => 'course_name', 'text' => '科目名', 'rules' => ['required', 'string'], 'position' => 5],
        ],
        'mapping' => [
            'before' => [
                'faculty' => [
                    'table' => 'faculties',
                    'queries' => ['name' => "csv('faculty_name')"],
                ],
                'course' => [
                    'table' => 'courses',
                    'queries' => ['code' => "csv('course_code')"],
                ],
            ],
            'rootCommand' => [
                'table' => 'classes',
                'name'  => 'class',
                'queries' => [
                    'class_code' => "csv('class_code')",
                ],
                'data' => [
                    'class_code' => "csv('class_code')",
                    'semester'   => "csv('semester')",
                    'course_id'  => "ref('course.id')",
                ],
            ],
        ],
    ],

    /**
     * Cấu hình cho việc import Đăng ký môn học.
     * Phụ thuộc vào Sinh viên (students) và Lớp học (classes).
     * Đây là ví dụ phức tạp và mạnh mẽ nhất.
     */
    5 => [
        'name' => 'Enrollments',
        'validate' => [
            ['name' => 'student_code', 'text' => '学生番号', 'rules' => ['required', 'string', 'exists:students,student_code'], 'position' => 1, 'uniqueWith' => ['class_code']],
            ['name' => 'class_code', 'text' => 'クラスコード', 'rules' => ['required', 'string', 'exists:classes,class_code'], 'position' => 2],
            ['name' => 'grade', 'text' => '成績', 'rules' => ['nullable', 'numeric', 'min:0', 'max:10'], 'position' => 3],
            ['name' => 'full_name', 'text' => '氏名', 'rules' => ['required', 'string'], 'position' => 4],
            ['name' => 'email', 'text' => 'メールアドレス', 'rules' => ['required', 'email'], 'position' => 5],
            ['name' => 'course_code', 'text' => '科目コード', 'rules' => ['required', 'string'], 'position' => 6],
            ['name' => 'course_name', 'text' => '科目名', 'rules' => ['required', 'string'], 'position' => 7],
            ['name' => 'faculty_name', 'text' => '学部名', 'rules' => ['required', 'string'], 'position' => 8],
            ['name' => 'semester', 'text' => '学期', 'rules' => ['required', 'string'], 'position' => 9],
        ],
        'mapping' => [
            'before' => [
                'student' => [
                    'table' => 'students',
                    'queries' => ['student_code' => "csv('student_code')"],
                ],
                'faculty' => [
                    'table' => 'faculties',
                    'queries' => ['name' => "csv('faculty_name')"],
                ],
                'course' => [
                    'table' => 'courses',
                    'queries' => ['code' => "csv('course_code')"],
                ],
                'class' => [
                    'table' => 'classes',
                    'queries' => ['class_code' => "csv('class_code')"],
                ],
            ],
            'rootCommand' => [
                'table' => 'enrollments',
                'name'  => 'enrollment',
                'queries' => [
                    'student_id' => "ref('student.id')",
                    'class_id'   => "ref('class.id')",
                ],
                'data' => [
                    'student_id' => "ref('student.id')",
                    'class_id'   => "ref('class.id')",
                    'grade'      => "csv('grade')",
                ],
            ],
        ],
    ],
];
