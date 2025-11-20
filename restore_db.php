<?php
// Set session settings BEFORE starting session
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Check if user is admin
if (!isset($_SESSION['admin_id'])) {
    die("دسترسی غیر مجاز");
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['backup_file'])) {
    try {
        $backup_file = $_FILES['backup_file'];
        
        // Check for upload errors
        if ($backup_file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("خطا در آپلود فایل: " . $backup_file['error']);
        }
        
        // Check file type
        $file_type = strtolower(pathinfo($backup_file['name'], PATHINFO_EXTENSION));
        if ($file_type !== 'sql') {
            throw new Exception("فایل باید با پسوند .sql باشد");
        }
        
        // Check file size (max 10MB)
        if ($backup_file['size'] > 10 * 1024 * 1024) {
            throw new Exception("حجم فایل نباید بیشتر از ۱۰ مگابایت باشد");
        }
        
        // Read the SQL file
        $sql_content = file_get_contents($backup_file['tmp_name']);
        if (!$sql_content) {
            throw new Exception("خطا در خواندن فایل");
        }
        
        // Disable foreign key checks temporarily
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Split SQL content into individual queries
        $queries = [];
        $current_query = '';
        
        // Split by semicolon, but be careful about semicolons in strings
        $lines = explode("\n", $sql_content);
        $in_string = false;
        $string_char = '';
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Skip comments and empty lines
            if (empty($line) || strpos($line, '--') === 0 || strpos($line, '/*') === 0) {
                continue;
            }
            
            // Check for string boundaries
            for ($i = 0; $i < strlen($line); $i++) {
                $char = $line[$i];
                
                if (($char === "'" || $char === '"') && ($i === 0 || $line[$i-1] !== "\\")) {
                    if (!$in_string) {
                        $in_string = true;
                        $string_char = $char;
                    } else if ($char === $string_char) {
                        $in_string = false;
                    }
                }
                
                $current_query .= $char;
            }
            
            // If we're not in a string and see a semicolon, end the query
            if (!$in_string && substr($current_query, -1) === ';') {
                $queries[] = $current_query;
                $current_query = '';
            } else {
                $current_query .= "\n";
            }
        }
        
        // Execute all queries
        $success_count = 0;
        $error_count = 0;
        
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                try {
                    $pdo->exec($query);
                    $success_count++;
                } catch (PDOException $e) {
                    $error_count++;
                    error_log("Query failed: " . $query . " - Error: " . $e->getMessage());
                }
            }
        }
        
        // Re-enable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        if ($error_count === 0) {
            $message = "بازیابی با موفقیت انجام شد! " . $success_count . " دستور اجرا شد.";
            $message_type = 'success';
        } else {
            $message = "بازیابی با خطا مواجه شد. " . $success_count . " دستور موفق، " . $error_count . " دستور ناموفق.";
            $message_type = 'warning';
        }
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = 'error';
        
        // Make sure to re-enable foreign key checks in case of error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بازیابی دیتابیس</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        
         body {
            background: linear-gradient(135deg, #050d1eff 0%, #1e293b 100%);
            font-family: 'Vazir', Tahoma, sans-serif;
            direction: rtl;
            text-align: right;
            min-height: 100vh;
            color: #e2e8f0;
        }
    </style>
</head>
<body class=" min-h-screen">
    <?php include 'header.php'; ?>

    <!-- Main Content Container -->
    <div class="container mx-auto  py-8 mr-12">
        <div class="flex justify-center items-center min-h-[20vh]">
            <div class="max-w-2xl w-full">
                <div class="bg-white rounded-xl shadow-lg p-8 border-r-4 border-blue-500">
                    
                    <!-- Title - Centered -->
                    <div class="text-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800 mb-4">
                            <i class="fas fa-database ml-2"></i>
                            بازیابی دیتابیس از فایل پشتیبان
                        </h2>
                        <div class="w-24 h-1 bg-blue-500 mx-auto"></div>
                    </div>

                    <?php if ($message): ?>
                        <div class="mb-6 p-4 rounded-lg text-center <?php 
                            echo $message_type === 'success' ? 'bg-green-100 text-green-800 border border-green-300' : 
                                 ($message_type === 'warning' ? 'bg-yellow-100 text-yellow-800 border border-yellow-300' : 
                                 'bg-red-100 text-red-800 border border-red-300');
                        ?>">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Warning Box - Centered -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-8 text-center">
                        <div class="flex flex-col items-center">
                            <i class="fas fa-exclamation-triangle text-yellow-500 text-2xl mb-3"></i>
                            <div>
                                <h3 class="font-bold text-yellow-800 text-lg mb-2">هشدار مهم!</h3>
                                <p class="text-yellow-700">
                                    بازیابی دیتابیس تمام داده‌های فعلی را حذف کرده و با داده‌های فایل پشتیبان جایگزین می‌کند.
                                    <br><strong>این عمل غیرقابل بازگشت است!</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Form - Centered -->
                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <div class="text-center">
                            <label class="block text-gray-700 font-medium mb-3 text-lg" for="backup_file">
                                انتخاب فایل پشتیبان (SQL)
                            </label>
                            <div class="flex justify-center">
                                <input 
                                    type="file" 
                                    name="backup_file" 
                                    id="backup_file"
                                    accept=".sql"
                                    required
                                    class="w-full max-w-md px-4 py-3 border-2 border-dashed border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition duration-300"
                                >
                            </div>
                            <p class="text-gray-500 text-sm mt-2">فایل باید با پسوند .sql باشد</p>
                        </div>

                        <!-- Buttons - Centered -->
                        <div class="flex justify-center gap-4 pt-4">
                            <button 
                                type="submit"
                                onclick="return confirm('آیا مطمئن هستید؟ این عمل تمام داده‌های فعلی را حذف خواهد کرد!')"
                                class="bg-red-600 hover:bg-red-700 text-white font-medium py-3 px-8 rounded-lg shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1"
                            >
                                <i class="fas fa-database ml-2"></i>
                                بازیابی دیتابیس
                            </button>
                            
                            <a 
                                href="backup_db.php"
                                class="bg-green-600 hover:bg-green-700 text-white font-medium py-3 px-8 rounded-lg shadow-md hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 text-center"
                            >
                                <i class="fas fa-download ml-2"></i>
                                دانلود پشتیبان فعلی
                            </a>
                        </div>
                    </form>

                    <!-- Guide - Centered -->
                    <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6 text-center">
                        <h3 class="font-bold text-blue-800 mb-4 text-lg">راهنمای بازیابی:</h3>
                        <ul class="text-blue-700 text-sm space-y-2">
                            <li class="flex items-center justify-center">
                                <i class="fas fa-check-circle ml-2 text-green-500"></i>
                                ابتدا از دیتابیس فعلی پشتیبان بگیرید
                            </li>
                            <li class="flex items-center justify-center">
                                <i class="fas fa-check-circle ml-2 text-green-500"></i>
                                فقط فایل‌های SQL تولید شده توسط سیستم را استفاده کنید
                            </li>
                            <li class="flex items-center justify-center">
                                <i class="fas fa-check-circle ml-2 text-green-500"></i>
                                این عمل ممکن است چند دقیقه طول بکشد
                            </li>
                            <li class="flex items-center justify-center">
                                <i class="fas fa-check-circle ml-2 text-green-500"></i>
                                پس از بازیابی، از صحت داده‌ها اطمینان حاصل کنید
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // File size validation
        document.getElementById('backup_file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const fileSize = file.size / 1024 / 1024; // MB
                if (fileSize > 10) {
                    alert('حجم فایل نباید بیشتر از ۱۰ مگابایت باشد');
                    e.target.value = '';
                }
                
                const fileExtension = file.name.split('.').pop().toLowerCase();
                if (fileExtension !== 'sql') {
                    alert('فایل باید با پسوند .sql باشد');
                    e.target.value = '';
                }
            }
        });
    </script>
</body>
</html>