# Advanced Laravel CSV Import System

## 📋 Tổng Quan

Hệ thống Advanced CSV Import là một giải pháp import CSV mạnh mẽ cho Laravel với khả năng xử lý dependencies phức tạp, validation toàn diện, và transaction safety. Hệ thống hỗ trợ staged workflow với 3 bước: Upload & Validate → Execute Import → Show Results.

## 🚀 Tính Năng Chính

- ✅ **Dependency Resolution**: Xử lý quan hệ phức tạp giữa các bảng
- ✅ **Instance Binding**: Reference system (`$instance.property`)
- ✅ **Comprehensive Validation**: Early error detection với detailed messages
- ✅ **Transaction Safety**: All-or-nothing import với rollback
- ✅ **Staged Workflow**: 3-step process với session tracking
- ✅ **Error Handling**: Robust error recovery và retry functionality
- ✅ **Japanese Header Support**: Multilingual CSV headers

## 📦 Cài Đặt Vào Dự Án Của Bạn

### Bước 1: Copy Files Cần Thiết

Copy các file sau vào dự án Laravel của bạn:

```bash
# Core Import Models
app/Models/Import/
├── Attribute.php
├── Binding.php
├── Command.php
├── ImportSession.php
└── InstanceBag.php

# Import Services
app/Services/
├── ImportService.php
└── ImportSessionService.php

# Configuration
config/import.php

# Migration
database/migrations/2025_09_16_051154_create_import_sessions_table.php
```

### Bước 2: Run Migration

```bash
php artisan migrate
```

### Bước 3: Cấu Hình Import Types

Sửa file `config/import.php` để phù hợp với yêu cầu dự án của bạn.

## 🔧 Cấu Trúc Configuration (config/import.php)

### 1. Model Mapping

```php
'models' => [
    'table_name' => \App\Models\YourModel::class,
    // Ví dụ:
    'users' => \App\Models\User::class,
    'posts' => \App\Models\Post::class,
],
```

**Mục đích**: Map tên bảng với Eloquent model class để hệ thống có thể tự động resolve model.

### 2. Import Type Configuration

Mỗi import type được định nghĩa bằng một key số nguyên:

```php
1 => [
    'name' => 'Import Name',
    'validate' => [...],
    'mapping' => [...],
],
```

### 3. Validation Configuration

#### 3.1 Cấu Trúc Validation

```php
'validate' => [
    [
        'name' => 'csv_column_name',
        'text' => 'Display Name (Japanese/English)',
        'rules' => ['required', 'string', 'unique:table,column'],
        'position' => 1,
        'uniqueWith' => ['other_column'], // Optional
    ],
],
```

#### 3.2 Các Key Trong Validate

| Key | Bắt Buộc | Mô Tả | Ví Dụ |
|-----|----------|-------|--------|
| `name` | ✅ | Tên column trong CSV | `'student_code'` |
| `text` | ✅ | Tên hiển thị (có thể là tiếng Nhật) | `'学生番号'` |
| `rules` | ✅ | Laravel validation rules | `['required', 'email']` |
| `position` | ✅ | Thứ tự column trong CSV (1-based) | `1` |
| `uniqueWith` | ❌ | Unique constraint với columns khác | `['class_code']` |

#### 3.3 Validation Rules Phổ Biến

```php
// Required field
'rules' => ['required', 'string']

// Unique constraint
'rules' => ['required', 'string', 'unique:users,email']

// Foreign key exists
'rules' => ['required', 'string', 'exists:users,id']

// Email validation
'rules' => ['required', 'email']

// Numeric with range
'rules' => ['nullable', 'numeric', 'min:0', 'max:10']
```

### 4. Mapping Configuration

#### 4.1 Cấu Trúc Mapping

```php
'mapping' => [
    'before' => [...],      // Optional: Dependencies
    'rootCommand' => [...], // Required: Main command
    'after' => [...],       // Optional: Post-processing
],
```

#### 4.2 Before Commands (Dependencies)

```php
'before' => [
    'variable_name' => [
        'table' => 'table_name',
        'queries' => [
            'column' => "csv('csv_column')",
        ],
    ],
],
```

**Ví dụ**: Tìm user trước khi tạo post
```php
'before' => [
    'user' => [
        'table' => 'users',
        'queries' => ['email' => "csv('user_email')"],
    ],
],
```

để khi tạo post thì fill user_id vào (xem 4.3)

#### 4.3 Root Command (Main Operation)

```php
'rootCommand' => [
    'table' => 'target_table',
    'name' => 'variable_name',
    'queries' => [...],  // For UPDATE/DELETE
    'data' => [...],     // Data to insert/update
],
```

**Ví dụ**: Tạo post mới
```php
'rootCommand' => [
    'table' => 'posts',
    'name' => 'post',
    'queries' => ['slug' => "csv('post_slug')"], // For finding existing
    'data' => [
        'title' => "csv('post_title')",
        'content' => "csv('post_content')",
        'user_id' => "ref('user.id')", // Reference to before command
    ],
],
```

### 5. Expression System

#### 5.1 CSV Function

```php
"csv('column_name')"
```
- Lấy giá trị từ CSV column
- **Ví dụ**: `"csv('email')"` → lấy giá trị từ cột email

#### 5.2 Reference Function

```php
"ref('variable.property')"
```
- Reference đến instance từ before commands
- **Ví dụ**: `"ref('user.id')"` → lấy ID của user đã tìm được

#### 5.3 Các Expression Phức Tạp

```php
// Multiple references
'user_id' => "ref('user.id')",
'category_id' => "ref('category.id')",

// CSV with default value
'status' => "csv('status') ?: 'active'",

// Conditional logic (advanced)
'published_at' => "csv('is_published') === 'yes' ? now() : null",
```

## 📝 Ví Dụ Cấu Hình Hoàn Chỉnh

### Ví Dụ 1: Import Đơn Giản (Users)

```php
1 => [
    'name' => 'Users',
    'validate' => [
        ['name' => 'email', 'text' => 'Email', 'rules' => ['required', 'email', 'unique:users,email'], 'position' => 1],
        ['name' => 'name', 'text' => 'Full Name', 'rules' => ['required', 'string'], 'position' => 2],
        ['name' => 'password', 'text' => 'Password', 'rules' => ['required', 'string', 'min:8'], 'position' => 3],
    ],
    'mapping' => [
        'rootCommand' => [
            'table' => 'users',
            'name' => 'user',
            'queries' => ['email' => "csv('email')"],
            'data' => [
                'email' => "csv('email')",
                'name' => "csv('name')",
                'password' => "bcrypt(csv('password'))",
            ],
        ],
    ],
],
```

**CSV Format**:
```csv
Email,Full Name,Password
john@example.com,John Doe,password123
jane@example.com,Jane Smith,securepass
```

### Ví Dụ 2: Import Với Dependencies (Posts)

```php
2 => [
    'name' => 'Posts',
    'validate' => [
        ['name' => 'title', 'text' => 'Post Title', 'rules' => ['required', 'string'], 'position' => 1],
        ['name' => 'content', 'text' => 'Content', 'rules' => ['required', 'string'], 'position' => 2],
        ['name' => 'user_email', 'text' => 'Author Email', 'rules' => ['required', 'email', 'exists:users,email'], 'position' => 3],
        ['name' => 'category_name', 'text' => 'Category', 'rules' => ['required', 'string', 'exists:categories,name'], 'position' => 4],
    ],
    'mapping' => [
        'before' => [
            'user' => [
                'table' => 'users',
                'queries' => ['email' => "csv('user_email')"],
            ],
            'category' => [
                'table' => 'categories',
                'queries' => ['name' => "csv('category_name')"],
            ],
        ],
        'rootCommand' => [
            'table' => 'posts',
            'name' => 'post',
            'queries' => ['slug' => "str_slug(csv('title'))"],
            'data' => [
                'title' => "csv('title')",
                'content' => "csv('content')",
                'slug' => "str_slug(csv('title'))",
                'user_id' => "ref('user.id')",
                'category_id' => "ref('category.id')",
                'published_at' => 'now()',
            ],
        ],
    ],
],
```

**CSV Format**:
```csv
Post Title,Content,Author Email,Category
My First Post,This is the content...,john@example.com,Technology
Laravel Tips,Advanced Laravel tips...,jane@example.com,Programming
```

### Ví Dụ 3: Import Phức Tạp (Order Items)

```php
3 => [
    'name' => 'Order Items',
    'validate' => [
        ['name' => 'order_number', 'text' => 'Order Number', 'rules' => ['required', 'string', 'exists:orders,order_number'], 'position' => 1],
        ['name' => 'product_sku', 'text' => 'Product SKU', 'rules' => ['required', 'string', 'exists:products,sku'], 'position' => 2],
        ['name' => 'quantity', 'text' => 'Quantity', 'rules' => ['required', 'integer', 'min:1'], 'position' => 3],
        ['name' => 'price', 'text' => 'Unit Price', 'rules' => ['required', 'numeric', 'min:0'], 'position' => 4],
    ],
    'mapping' => [
        'before' => [
            'order' => [
                'table' => 'orders',
                'queries' => ['order_number' => "csv('order_number')"],
            ],
            'product' => [
                'table' => 'products',
                'queries' => ['sku' => "csv('product_sku')"],
            ],
        ],
        'rootCommand' => [
            'table' => 'order_items',
            'name' => 'order_item',
            'queries' => [
                'order_id' => "ref('order.id')",
                'product_id' => "ref('product.id')",
            ],
            'data' => [
                'order_id' => "ref('order.id')",
                'product_id' => "ref('product.id')",
                'quantity' => "csv('quantity')",
                'price' => "csv('price')",
                'total' => "csv('quantity') * csv('price')",
            ],
        ],
    ],
],
```

## 🎯 Best Practices

### 1. Validation Strategy

```php
// Always validate foreign keys
'rules' => ['required', 'string', 'exists:users,id']

// Use unique constraints appropriately
'rules' => ['required', 'string', 'unique:posts,slug']

// Combine with uniqueWith for composite unique
'uniqueWith' => ['user_id'] // unique(email, user_id)
```

### 2. Dependency Management

```php
// Order dependencies correctly
'before' => [
    'user' => [...],     // First
    'category' => [...], // Second
    'tag' => [...],      // Third
],
```

### 3. Error Handling

```php
// Always validate required relationships
'rules' => ['required', 'string', 'exists:parent_table,id']

// Use nullable for optional fields
'rules' => ['nullable', 'string']
```

### 4. Performance Optimization

```php
// Use indexed columns for queries
'queries' => ['email' => "csv('email')"], // email should be indexed

// Avoid complex expressions in queries
'queries' => ['id' => "csv('user_id')"], // Direct ID lookup
```

## 🔍 Debugging & Troubleshooting

### 1. Common Issues

**Issue**: Foreign key not found
```php
// Problem
'rules' => ['required', 'string', 'exists:users,email']

// Solution: Check if referenced record exists
// Add proper validation and error messages
```

**Issue**: Circular dependencies
```php
// Problem: A depends on B, B depends on A
// Solution: Restructure dependencies or use separate imports
```

### 2. Debug Configuration

```php
// Add debug information to validation
'validate' => [
    [
        'name' => 'debug_field',
        'text' => 'Debug Field',
        'rules' => ['required', 'string'],
        'position' => 1,
        // Add debug flag for development
        'debug' => true,
    ],
],
```

## 📚 Advanced Features

### 1. Custom Validation Rules

```php
// In AppServiceProvider
Validator::extend('custom_rule', function ($attribute, $value, $parameters, $validator) {
    // Custom validation logic
    return true;
});

// In config
'rules' => ['required', 'string', 'custom_rule:param1,param2']
```

### 2. Dynamic Expressions

```php
// Use PHP expressions in data mapping
'data' => [
    'created_at' => 'now()',
    'updated_at' => 'now()',
    'status' => "csv('is_active') ? 'active' : 'inactive'",
],
```

### 3. Conditional Logic

```php
// Conditional data based on CSV values
'data' => [
    'type' => "csv('category') === 'premium' ? 'vip' : 'regular'",
    'expires_at' => "csv('is_permanent') ? null : now()->addYear()",
],
```

## 🚀 Integration Examples

### Controller Integration

```php
use App\Services\ImportSessionService;

class ImportController extends Controller
{
    public function upload(Request $request)
    {
        $service = new ImportSessionService();
        
        $session = $service->uploadCsv(
            $request->file('csv_file'),
            $request->input('import_type')
        );
        
        return response()->json(['session_id' => $session->id]);
    }
    
    public function execute(Request $request)
    {
        $service = new ImportSessionService();
        
        $result = $service->executeImport($request->input('session_id'));
        
        return response()->json($result);
    }
}
```

### Route Integration

```php
Route::post('/import/upload', [ImportController::class, 'upload']);
Route::post('/import/execute', [ImportController::class, 'execute']);
Route::get('/import/history', [ImportController::class, 'history']);
```

## 📋 Testing

### Test Data Structure

```php
// Create test CSV files
// test-data/users_happy.csv (valid data)
// test-data/users_error.csv (invalid data)
```

### Unit Tests

```php
public function test_import_configuration()
{
    $config = config('import.1'); // Test import type 1
    
    $this->assertArrayHasKey('name', $config);
    $this->assertArrayHasKey('validate', $config);
    $this->assertArrayHasKey('mapping', $config);
}
```

---

## 📞 Support

Để được hỗ trợ kỹ thuật:

1. **Documentation**: Đọc kỹ file `project-requirement.md`
2. **Examples**: Tham khảo các ví dụ trong `test-data/`
3. **Configuration**: Kiểm tra `config/import.php` mẫu
4. **Debug**: Sử dụng Laravel logs để debug issues

---

*Advanced Laravel CSV Import System - Powerful, Flexible, Production-Ready* 🚀
