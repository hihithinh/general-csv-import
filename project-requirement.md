# Advanced Laravel CSV Import System - Course Management

## 📋 Tổng Quan Dự Án

Đây là một hệ thống quản lý khóa học với chức năng import CSV nâng cao, được xây dựng trên Laravel framework. Hệ thống minh họa kiến trúc import dữ liệu phức tạp với khả năng xử lý dependencies, validation, và transaction rollback.

### 🎯 Mục Tiêu
- Xây dựng hệ thống import CSV với workflow 3 bước đơn giản
- Xử lý dependencies phức tạp giữa các bảng dữ liệu
- Validation toàn diện với error handling
- Transaction-based import với all-or-nothing behavior
- UI/UX thân thiện với người dùng

### 🏗️ Kiến Trúc Hệ Thống
- **Frontend**: Bootstrap 5 + JavaScript (AJAX)
- **Backend**: Laravel 11+ với advanced import services
- **Database**: MySQL/PostgreSQL với foreign key constraints
- **Import Engine**: Custom staged import workflow

## 🚀 Tính Năng Chính

### ✅ Đã Hoàn Thành
- ✅ Database schema với 5 bảng và relationships
- ✅ Eloquent models với đầy đủ relationships
- ✅ Advanced import architecture với staged workflow
- ✅ 3-step import UI: Upload & Validate → Review & Execute → Results
- ✅ Comprehensive validation và error handling
- ✅ Transaction-based import với rollback
- ✅ Import history và resume functionality
- ✅ Dashboard với statistics và progress tracking
- ✅ Test data files (happy cases + error cases)
- ✅ Back navigation và clickable stage indicators
- ✅ Japanese header support với English data

## 📊 Yêu Cầu Kỹ Thuật

### 1. Database Schema ✅
Hệ thống sử dụng 5 bảng chính với relationships phức tạp:

#### **`faculties`** - Bảng Khoa
```sql
- id (primary key)
- name (string, unique) 
- timestamps
```

#### **`courses`** - Bảng Môn Học
```sql
- id (primary key)
- faculty_id (foreign key → faculties.id)
- code (string, unique, e.g., "CS101")
- name (string)
- timestamps
```

#### **`classes`** - Bảng Lớp Học
```sql
- id (primary key)
- course_id (foreign key → courses.id)
- class_code (string, unique, e.g., "CS101-T2S")
- semester (string, e.g., "Spring 2025")
- timestamps
```

#### **`students`** - Bảng Sinh Viên
```sql
- id (primary key)
- student_code (string, unique, e.g., "B20CN123")
- full_name (string)
- email (string, unique)
- timestamps
```

#### **`enrollments`** - Bảng Đăng Ký Học
```sql
- id (primary key)
- student_id (foreign key → students.id)
- class_id (foreign key → classes.id)
- grade (decimal, nullable, 0-10 scale)
- timestamps
- unique constraint (student_id, class_id)
```

#### **`import_sessions`** - Bảng Quản Lý Import
```sql
- id (primary key)
- file_name (string)
- file_path (string)
- import_type (integer)
- status (enum: uploaded, validated, scripted, reviewed, completed, failed)
- commands_data (json)
- validation_results (json)
- import_results (json)
- import_errors (json)
- timestamps
```

### 2. Eloquent Models ✅
Tất cả models đã được tạo với đầy đủ relationships:

#### **Faculty Model**
```php
- hasMany(Course::class)
- hasManyThrough(ClassModel::class, Course::class)
- classes() relationship
```

#### **Course Model**
```php
- belongsTo(Faculty::class)
- hasMany(ClassModel::class, 'course_id')
- enrollments() relationship
```

#### **ClassModel**
```php
- belongsTo(Course::class, 'course_id')
- hasMany(Enrollment::class, 'class_id')
- students() belongsToMany relationship
- enrollments() relationship
```

#### **Student Model**
```php
- hasMany(Enrollment::class, 'student_id')
- belongsToMany(ClassModel::class, 'enrollments')
- classes() relationship
- enrollments() relationship
```

#### **Enrollment Model**
```php
- belongsTo(Student::class, 'student_id')
- belongsTo(ClassModel::class, 'class_id')
```

#### **ImportSession Model**
```php
- Status constants và helper methods
- JSON casting cho data fields
- Status management methods
```

### 3. Advanced Import Architecture ✅

#### **Core Import Components**

##### **Import Models**
- **`Attribute`**: Dynamic data mapping với binding system
- **`Binding`**: Instance variable mapping ($instance.property)
- **`Command`**: Import command execution với dependencies
- **`InstanceBag`**: Command instances và variable storage management
- **`ImportSession`**: Session tracking qua các stages

##### **Import Services**
- **`ImportSessionService`**: CSV upload, validation, command generation
- **`AdvancedImportService`**: Staged workflow execution với transactions
- **`CsvHelper`**: CSV parsing và encoding detection
- **`ValidatorHelper`**: Advanced validation logic
- **`EncodingHelper`**: File encoding detection và conversion

##### **Import Enums & Exceptions**
- **`EImportCommandType`**: CREATE, UPDATE, DELETE, NOTHING_CHANGED, ERROR
- **`ImportException`**: Context-aware error handling

#### **3-Step Import Workflow**
1. **Upload & Validate & Generate Script**: File upload + CSV validation + command generation
2. **Execute Import**: Transaction-based execution với rollback
3. **Show Results**: Detailed statistics và error reporting

### 4. Test Data Files ✅
Hệ thống có comprehensive test data trong `test-data/` directory:

#### **Happy Case Files** (Valid Data)
- `faculties_happy.csv` - Valid faculty data
- `students_happy.csv` - Valid student data  
- `courses_happy.csv` - Valid courses với faculty references
- `classes_happy.csv` - Valid classes với course references
- `enrollments_happy.csv` - Valid enrollments với student/class references

#### **Error Case Files** (Invalid Data)
- `faculties_error.csv` - Empty faculty names
- `students_error.csv` - Missing codes, invalid emails
- `courses_error.csv` - Non-existent faculty references
- `classes_error.csv` - Non-existent course references  
- `enrollments_error.csv` - Invalid student/class references

#### **CSV Header Format** (Japanese Headers + English Data)
```csv
学部名                    # faculty_name
Computer Science Faculty
Economics Faculty
Foreign Languages Faculty
```

### 5. Web Interface ✅
Hệ thống có giao diện web hoàn chỉnh với Bootstrap 5:

#### **Controllers**
- **`FacultyController`**: Display faculties với course count
- **`CourseController`**: Display courses với class count  
- **`ClassController`**: Display classes với enrollment count
- **`StudentController`**: Display students với enrollment statistics
- **`ImportController`**: Advanced import workflow management
- **`DashboardController`**: System overview và statistics

#### **Views & Layout**
- **Layout System**: `app.blade.php` với sidebar navigation
- **Dashboard**: System statistics, recent imports, progress tracking
- **Data Views**: Responsive tables với search và pagination
- **Import Interface**: 3-step workflow với AJAX
- **Import History**: Session tracking với resume/retry functionality

#### **Routes**
```php
// Data viewing routes
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/faculties', [FacultyController::class, 'index'])->name('faculties.index');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
Route::get('/students', [StudentController::class, 'index'])->name('students.index');

// Import workflow routes
Route::get('/import', [ImportController::class, 'index'])->name('import.index');
Route::post('/import/upload', [ImportController::class, 'uploadCsv'])->name('import.upload');
Route::post('/import/generate-script', [ImportController::class, 'generateScriptPlan'])->name('import.generate-script');
Route::post('/import/execute', [ImportController::class, 'executeImport'])->name('import.execute');
Route::get('/import/history', [ImportController::class, 'history'])->name('import.history');
Route::post('/import/resume', [ImportController::class, 'resumeImport'])->name('import.resume');
```

### 6. Import Configuration System ✅
Hệ thống sử dụng declarative configuration trong `config/import.php`:

#### **Model Mapping**
```php
'models' => [
    'faculties' => \App\Models\Faculty::class,
    'courses' => \App\Models\Course::class,
    'classes' => \App\Models\ClassModel::class,
    'students' => \App\Models\Student::class,
    'enrollments' => \App\Models\Enrollment::class,
],
```

#### **Import Type 1: Faculties** (No Dependencies)
```php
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
            'queries' => ['name' => "csv('faculty_name')"],
            'data' => ['name' => "csv('faculty_name')"],
        ],
    ],
],
```

#### **Import Type 2: Students** (No Dependencies)
```php
2 => [
    'name' => 'Students',
    'validate' => [
        ['name' => 'student_code', 'text' => '学生番号', 'rules' => ['required', 'string', 'unique:students,student_code'], 'position' => 1],
        ['name' => 'full_name', 'text' => '氏名', 'rules' => ['required', 'string'], 'position' => 2],
        ['name' => 'email', 'text' => 'メール', 'rules' => ['required', 'email', 'unique:students,email'], 'position' => 3],
    ],
    'mapping' => [
        'rootCommand' => [
            'table' => 'students',
            'name' => 'student',
            'queries' => ['student_code' => "csv('student_code')"],
            'data' => [
                'student_code' => "csv('student_code')",
                'full_name' => "csv('full_name')",
                'email' => "csv('email')",
            ],
        ],
    ],
],
```

#### **Import Type 3: Courses** (Depends on Faculties)
```php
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
            'name' => 'course',
            'queries' => ['code' => "csv('course_code')"],
            'data' => [
                'code' => "csv('course_code')",
                'name' => "csv('course_name')",
                'faculty_id' => "ref('faculty.id')",
            ],
        ],
    ],
],
```

#### **Import Type 4: Classes** (Depends on Courses)
```php
4 => [
    'name' => 'Classes',
    'validate' => [
        ['name' => 'class_code', 'text' => 'クラスコード', 'rules' => ['required', 'string', 'unique:classes,class_code'], 'position' => 1],
        ['name' => 'semester', 'text' => '学期', 'rules' => ['required', 'string'], 'position' => 2],
        ['name' => 'course_code', 'text' => '科目コード', 'rules' => ['required', 'string', 'exists:courses,code'], 'position' => 3],
    ],
    'mapping' => [
        'before' => [
            'course' => [
                'table' => 'courses',
                'queries' => ['code' => "csv('course_code')"],
            ],
        ],
        'rootCommand' => [
            'table' => 'classes',
            'name' => 'class',
            'queries' => ['class_code' => "csv('class_code')"],
            'data' => [
                'class_code' => "csv('class_code')",
                'semester' => "csv('semester')",
                'course_id' => "ref('course.id')",
            ],
        ],
    ],
],
```

#### **Import Type 5: Enrollments** (Depends on Students & Classes)
```php
5 => [
    'name' => 'Enrollments',
    'validate' => [
        ['name' => 'student_code', 'text' => '学生番号', 'rules' => ['required', 'string', 'exists:students,student_code'], 'position' => 1],
        ['name' => 'class_code', 'text' => 'クラスコード', 'rules' => ['required', 'string', 'exists:classes,class_code'], 'position' => 2],
        ['name' => 'grade', 'text' => '成績', 'rules' => ['nullable', 'numeric', 'min:0', 'max:10'], 'position' => 3],
    ],
    'mapping' => [
        'before' => [
            'student' => [
                'table' => 'students',
                'queries' => ['student_code' => "csv('student_code')"],
            ],
            'class' => [
                'table' => 'classes',
                'queries' => ['class_code' => "csv('class_code')"],
            ],
        ],
        'rootCommand' => [
            'table' => 'enrollments',
            'name' => 'enrollment',
            'queries' => [
                'student_id' => "ref('student.id')",
                'class_id' => "ref('class.id')",
            ],
            'data' => [
                'student_id' => "ref('student.id')",
                'class_id' => "ref('class.id')",
                'grade' => "csv('grade')",
            ],
        ],
    ],
],
```

## 🔧 Validation & Error Handling ✅

### **Comprehensive Validation Rules**
- **Required Fields**: Cannot be empty or null
- **Foreign Key References**: Must exist in referenced tables  
- **Data Format**: Email format, numeric ranges, etc.
- **Business Logic**: Custom validation per import type
- **Unique Constraints**: Prevent duplicate records

### **Error Handling Features**
- **Early Detection**: Errors caught during script generation
- **ERROR Commands**: Invalid rows marked as ERROR type
- **All-or-Nothing**: Transaction rollback on any error
- **Detailed Messages**: Clear error descriptions with row numbers
- **UI Feedback**: Red highlighting for error commands

### **Error Message Examples**
```
- "Required field 'name' is empty or missing in CSV data"
- "Referenced faculties with name 'Non-Existent Faculty' does not exist"
- "Foreign key 'faculty_id' cannot be empty"
- "Import failed at row 3: Referenced courses with code 'NON-EXIST' does not exist"
```

## 🎨 User Interface Features ✅

### **3-Step Import Workflow**
1. **Upload & Validate & Generate Script**
   - File upload với drag & drop
   - CSV type selection
   - Automatic validation
   - Script generation với preview

2. **Review & Execute Import**
   - Command preview với detailed information
   - Error highlighting với warning icons
   - Import summary statistics
   - Execute button (disabled if errors exist)

3. **Import Results**
   - Detailed statistics (created, updated, unchanged, errors)
   - Execution time tracking
   - Success/failure status
   - Error details if failed

### **Navigation Features**
- **Back Navigation**: Return to previous steps
- **Clickable Stage Indicators**: Jump to completed steps
- **Resume Functionality**: Continue incomplete imports
- **Import History**: View all previous sessions

### **Dashboard Features**
- **System Statistics**: Total records per table
- **Recent Imports**: Latest import sessions với progress
- **Quick Actions**: Direct links to import và data views

## 📋 Testing Instructions ✅

### **Happy Case Testing**
Import files in dependency order:
1. `faculties_happy.csv` (no dependencies)
2. `students_happy.csv` (no dependencies)  
3. `courses_happy.csv` (depends on faculties)
4. `classes_happy.csv` (depends on courses)
5. `enrollments_happy.csv` (depends on students & classes)

### **Error Case Testing**
Import any error file to test validation:
- System detects errors during script generation
- Commands marked as ERROR type với red highlighting
- Import execution fails với rollback
- Clear error messages displayed

## 🚀 Deployment & Setup

### **Requirements**
- Laravel 11+
- PHP 8.1+
- MySQL/PostgreSQL
- Composer
- Node.js & NPM

### **Installation Steps**
```bash
# Clone repository
git clone <repository-url>
cd csv-import

# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate
php artisan db:seed

# Build assets
npm run build

# Start server
php artisan serve
```

## 📚 Architecture Highlights

### **Key Design Patterns**
- **Staged Import Workflow**: Multi-step process với session tracking
- **Dependency Resolution**: Before/after command relationships
- **Instance Binding**: Reference system ($instance.property)
- **Declarative Configuration**: Config-based import definitions
- **Transaction Safety**: All-or-nothing import behavior

### **Advanced Features**
- **Japanese Header Support**: Multilingual CSV headers
- **Encoding Detection**: Automatic file encoding handling
- **Progress Tracking**: Real-time import progress
- **Error Recovery**: Resume failed imports
- **Audit Trail**: Complete import history

---

*Document được cập nhật dựa trên source code hiện tại - phiên bản hoàn thiện với đầy đủ tính năng advanced import system.*
