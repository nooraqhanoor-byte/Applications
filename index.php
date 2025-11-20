<?php
require_once 'auth_check.php'; 
require_once 'config.php'; 
include_once("jdf.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Set timezone to Afghanistan
date_default_timezone_set('Asia/Kabul');

$stmt = $pdo->query("SELECT * FROM blocks");
$blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// نام ماه‌های افغانی
$afghan_months = [
    '1' => 'حمل', '01' => 'حمل',
    '2' => 'ثور', '02' => 'ثور', 
    '3' => 'جوزا', '03' => 'جوزا',
    '4' => 'سرطان', '04' => 'سرطان',
    '5' => 'اسد', '05' => 'اسد',
    '6' => 'سنبله', '06' => 'سنبله',
    '7' => 'میزان', '07' => 'میزان',
    '8' => 'عقرب', '08' => 'عقرب', 
    '9' => 'قوس', '09' => 'قوس',
    '10' => 'جدی',
    '11' => 'دلو',
    '12' => 'حوت'
];

// روزهای هفته به فارسی
$persian_weekdays = [
    'Saturday' => 'شنبه',
    'Sunday' => 'یکشنبه', 
    'Monday' => 'دوشنبه',
    'Tuesday' => 'سه‌شنبه',
    'Wednesday' => 'چهارشنبه',
    'Thursday' => 'پنج‌شنبه',
    'Friday' => 'جمعه'
];

// گرفتن تاریخ و زمان فعلی با تایم‌زون افغانستان
$current_time = date('H:i:s');
$current_gregorian_date = date('Y-m-d');
$current_english_weekday = date('l');

// تبدیل به تاریخ افغانی
try {
    // تبدیل تاریخ میلادی به هجری شمسی
    list($g_year, $g_month, $g_day) = explode('-', $current_gregorian_date);
    $afghan_date = gregorian_to_jalali($g_year, $g_month, $g_day);
    
    $af_year = $afghan_date[0];
    $af_month_num = $afghan_date[1];
    $af_day = $afghan_date[2];
    
    // پیدا کردن نام ماه
    $afghan_month_name = $afghan_months[$af_month_num] ?? $afghan_months[sprintf("%02d", $af_month_num)] ?? 'حمل';
    
    // پیدا کردن نام روز
    $today_persian_weekday = $persian_weekdays[$current_english_weekday] ?? 'شنبه';
    
    // فرمت‌بندی تاریخ افغانی
    $full_afghan_date = $af_day . ' ' . $afghan_month_name . ' ' . $af_year;
    
} catch (Exception $e) {
    // در صورت خطا، از تاریخ پیش‌فرض استفاده می‌کنیم
    $full_afghan_date = '۱ حمل ۱۴۰۴';
    $today_persian_weekday = 'دوشنبه';
    $current_time = '--:--:--';
}

// تابع تبدیل اعداد انگلیسی به فارسی
function enToFa($number) {
    $english = array('0','1','2','3','4','5','6','7','8','9');
    $persian = array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹');
    return str_replace($english, $persian, $number);
}

// تبدیل اعداد به فارسی
$persian_time = enToFa($current_time);
$persian_afghan_date = enToFa($full_afghan_date);

// Get current timestamp for JavaScript
$server_timestamp = time();
$server_timezone_offset = date('Z'); // Server timezone offset in seconds
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت بلاک‌های کرایی حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        .date-time-card {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            border: 1px solid #475569;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        
        .time-display {
            font-family: 'Tahoma', 'Arial', sans-serif;
            letter-spacing: 2px;
            text-shadow: 0 2px 10px rgba(251, 191, 36, 0.5);
        }
        
        .date-display {
            font-family: 'Tahoma', 'Arial', sans-serif;
            text-shadow: 0 2px 8px rgba(59, 130, 246, 0.4);
        }
        
        .weekday-display {
            font-family: 'Tahoma', 'Arial', sans-serif;
            text-shadow: 0 2px 8px rgba(34, 197, 94, 0.4);
        }
        
        .pulse-glow {
            animation: pulse-glow 2s ease-in-out infinite alternate;
        }
        
        @keyframes pulse-glow {
            from {
                box-shadow: 0 0 5px rgba(251, 191, 36, 0.5);
            }
            to {
                box-shadow: 0 0 20px rgba(251, 191, 36, 0.8);
            }
        }
    </style>
</head>

<body class="bg-gradient-to-br from-gray-100 to-gray-200 font-sans pr-80">
    
    <!-- Enhanced Sidebar -->
    <header class="fixed right-0 top-0 h-full w-80 bg-gradient-to-b from-slate-800 via-slate-900 to-slate-800 text-white shadow-2xl flex flex-col backdrop-blur-sm">
    
        <!-- Header Section -->
        <div class="p-6 border-b border-slate-700 bg-slate-800/50">
            <div class="flex items-center justify-center mb-4">
                <div class="w-16 h-16 bg-gradient-to-r from-orange-500 to-amber-500 rounded-2xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-building text-2xl text-white"></i>
                </div>
            </div>
            <h1 class="text-xl font-bold text-center leading-relaxed text-white">
                سیستم مدیریت <br> بلاک‌های کرایی
            </h1>
            <p class="text-center text-amber-300 text-sm mt-2 font-medium">حاجی نوروز</p>
            
            <!-- Enhanced Clock and Afghan Date Display -->
            <div class="date-time-card mt-6 rounded-2xl p-4 backdrop-blur-sm">
                <!-- زمان دیجیتال -->
                <div class="text-center mb-4">
                    <div class="time-display text-2xl font-bold text-amber-400 mb-2">
                        <i class="fas fa-clock ml-2 text-amber-300"></i>
                        <span id="persian-time"><?php echo $persian_time; ?></span>
                    </div>
                    <div class="text-xs text-slate-300">
                        <span id="english-time"><?php echo $current_time; ?></span>
                    </div>
                </div>
                
                <!-- تاریخ افغانی -->
                <div class="text-center mb-3">
                    <div class="date-display text-lg text-blue-300 font-medium mb-1">
                        <i class="fas fa-calendar-alt ml-2 text-blue-200"></i>
                        <span id="persian-date"><?php echo $persian_afghan_date; ?></span>
                    </div>
                    <div class="text-xs text-slate-300">
                        <span id="english-date"><?php echo $current_gregorian_date; ?></span>
                    </div>
                </div>
                
                <!-- روز هفته -->
                <div class="text-center">
                    <div class="weekday-display text-base text-green-300 font-medium">
                        <i class="fas fa-calendar-day ml-2 text-green-200"></i>
                        <span id="persian-weekday"><?php echo $today_persian_weekday; ?></span>
                    </div>
                    <div class="text-xs text-slate-300 mt-1">
                        <span id="english-weekday"><?php echo $current_english_weekday; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 overflow-y-auto py-4">
            <ul class="flex flex-col gap-3 px-4 text-base font-medium">
                <li>
                    <a href="index.php" class="flex items-center px-4 py-3 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 transition-all hover:bg-amber-500/30 hover:scale-105 shadow-lg">
                        <i class="fas fa-tachometer-alt ml-3"></i>
                        صفحهٔ مدیریت
                    </a>
                </li>
                <li>
                    <a href="blocks.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-cubes ml-3"></i>
                        بلاک‌ها
                    </a>
                </li>
                <li>
                    <a href="rooms.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-door-open ml-3"></i>
                        اتاق‌ها
                    </a>
                </li>
                <li>
                    <a href="tenants.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-users ml-3"></i>
                        کرایه‌نشین‌ها
                    </a>
                </li>
                <li>
                    <a href="room_rentals.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-file-invoice-dollar ml-3"></i>
                        معلومات حساب
                    </a>
                </li>
                <li>
                    <a href="bills.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-receipt ml-3"></i>
                        بل‌ها
                    </a>
                </li>
                <li>
                    <a href="restore_db.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-undo ml-3"></i>
                        بازیابی
                    </a>
                </li>
                <li>
                    <a href="team.php" class="flex items-center px-4 py-3 rounded-xl hover:bg-slate-700/50 transition-all hover:scale-105 border border-transparent hover:border-slate-600">
                        <i class="fas fa-users-cog ml-3"></i>
                        تیم ما
                    </a>
                </li>
                <li class="mt-4">
                    <a href="backup_db.php" class="flex items-center px-4 py-3 rounded-xl bg-emerald-600/20 text-emerald-300 border border-emerald-500/30 transition-all hover:bg-emerald-500/30 hover:scale-105 shadow-lg">
                        <i class="fas fa-database ml-3"></i>
                        دانلود نسخه پشتیبان
                    </a>
                </li>
                <li class="mt-auto pt-4">
                    <a href="logout.php" class="flex items-center px-4 py-3 rounded-xl bg-red-600/20 text-red-300 border border-red-500/30 transition-all hover:bg-red-500/30 hover:scale-105 shadow-lg">
                        <i class="fas fa-sign-out-alt ml-3"></i>
                        بیرون‌شدن (<?php echo $_SESSION['admin_name'] ?? ''; ?>)
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold text-slate-800 mb-2">صفحهٔ مدیریت سیستم</h2>
            <p class="text-slate-600">به پنل مدیریت بلاک‌های کرایی حاجی نوروز خوش آمدید</p>
        </div>
        
        <!-- Statistics Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-6">
            
            <!-- Blocks Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-orange-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">بلاک‌ها</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-amber-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-cubes text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">تعداد کل بلاک‌ها: <span class="font-semibold text-slate-900 text-lg"><?php echo count($blocks); ?></span></p>
                </div>
                <a href="blocks.php" class="mt-6 w-full bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مدیریت بلاک‌ها
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            
            <?php
            // مدیریت خطا برای query های دیتابیس
            try {
                $stmt = $pdo->query("SELECT COUNT(*) as total_rooms FROM rooms");
                $total_rooms = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $stmt = $pdo->query("SELECT COUNT(*) as rented_rooms FROM rooms WHERE is_rented = 1");
                $rented_rooms = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $available_rooms = ($total_rooms['total_rooms'] ?? 0) - ($rented_rooms['rented_rooms'] ?? 0);
            } catch (Exception $e) {
                $total_rooms = ['total_rooms' => 0];
                $rented_rooms = ['rented_rooms' => 0];
                $available_rooms = 0;
            }
            ?>
            
            <!-- Rooms Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-blue-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">اتاق‌ها</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-door-open text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">تعداد کل اتاق‌ها: <span class="font-semibold text-slate-900 text-lg"><?php echo $total_rooms['total_rooms'] ?? 0; ?></span></p>
                    <div class="flex justify-between text-sm">
                        <span class="text-green-600 font-medium">✅ کرایه‌داده‌شده: <?php echo $rented_rooms['rented_rooms'] ?? 0; ?></span>
                        <span class="text-blue-600 font-medium">🔄 خالی: <?php echo $available_rooms; ?></span>
                    </div>
                </div>
                <a href="rooms.php" class="mt-6 w-full bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مدیریت اتاق‌ها
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            
            <?php
            try {
                $stmt = $pdo->query("SELECT COUNT(*) as total_tenants FROM tenants");
                $total_tenants = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $total_tenants = ['total_tenants' => 0];
            }
            ?>
            
            <!-- Tenants Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-green-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">کرایه‌نشین‌ها</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-users text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">تعداد کل کرایه‌نشین‌ها: <span class="font-semibold text-slate-900 text-lg"><?php echo $total_tenants['total_tenants'] ?? 0; ?></span></p>
                </div>
                <a href="tenants.php" class="mt-6 w-full bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مدیریت کرایه‌نشین‌ها
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            
            <?php
            try {
                $stmt = $pdo->query("SELECT SUM(total_amount) as total_bills FROM electricity_bills");
                $total_bills = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $stmt = $pdo->query("SELECT SUM(total_amount) as paid_bills FROM electricity_bills WHERE paid = 1");
                $paid_bills = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $unpaid_bills = ($total_bills['total_bills'] ?? 0) - ($paid_bills['paid_bills'] ?? 0);
            } catch (Exception $e) {
                $total_bills = ['total_bills' => 0];
                $paid_bills = ['paid_bills' => 0];
                $unpaid_bills = 0;
            }
            ?>
            
            <!-- Bills Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-purple-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">بل‌های برق</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-violet-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-receipt text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">مجموع بل‌ها: <span class="font-semibold text-slate-900 text-lg"><?php echo number_format($total_bills['total_bills'] ?? 0, 2); ?> افغانی</span></p>
                    <div class="flex justify-between text-sm">
                        <span class="text-green-600 font-medium">✅ پرداخت‌شده: <?php echo number_format($paid_bills['paid_bills'] ?? 0, 2); ?> افغانی</span>
                        <span class="text-red-600 font-medium">❌ پرداخت‌نشده: <?php echo number_format($unpaid_bills, 2); ?> افغانی</span>
                    </div>
                </div>
                <a href="bills.php" class="mt-6 w-full bg-gradient-to-r from-purple-600 to-violet-600 hover:from-purple-700 hover:to-violet-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مدیریت بل‌ها
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>

            <!-- Account Info Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-teal-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">معلومات حساب</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-teal-500 to-cyan-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-file-invoice-dollar text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">وضعیت مالی کلی سیستم و گزارش‌های مالی</p>
                </div>
                <a href="room_rentals.php" class="mt-6 w-full bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مشاهده حساب‌ها
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>

            <!-- Restore Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-indigo-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">بازیابی اطلاعات</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-blue-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-undo text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">بازیابی دیتابیس از فایل پشتیبان</p>
                </div>
                <a href="restore_db.php" class="mt-6 w-full bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    بازیابی دیتابیس
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>

            <!-- Team Card -->
            <div class="group bg-white rounded-2xl shadow-xl p-6 border-l-4 border-pink-500 hover:shadow-2xl transition-all duration-300 hover:-translate-y-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-slate-800">تیم ما</h3>
                    <div class="w-12 h-12 bg-gradient-to-r from-pink-500 to-rose-500 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-users-cog text-white text-lg"></i>
                    </div>
                </div>
                <div class="space-y-2">
                    <p class="text-slate-700">آشنایی با اعضای تیم توسعه سیستم</p>
                </div>
                <a href="team.php" class="mt-6 w-full bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white font-medium py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center gap-2">
                    مشاهده تیم
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- JavaScript for Real-time Clock -->
    <script>
        // Afghanistan timezone offset (UTC+4:30) in minutes
        const AFGHANISTAN_OFFSET = 4.5 * 60; // 4 hours 30 minutes in minutes
        
        function getAfghanistanTime() {
            const now = new Date();
            const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
            const afghanTime = new Date(utc + (3600000 * 4.5)); // Afghanistan is UTC+4:30
            
            return afghanTime;
        }
        
        function updateClock() {
            const afghanTime = getAfghanistanTime();
            
            // Digital Time in 24-hour format
            const hours = String(afghanTime.getHours()).padStart(2, '0');
            const minutes = String(afghanTime.getMinutes()).padStart(2, '0');
            const seconds = String(afghanTime.getSeconds()).padStart(2, '0');
            const timeString = `${hours}:${minutes}:${seconds}`;
            
            // 12-hour format for English display
            let englishHours = afghanTime.getHours();
            const ampm = englishHours >= 12 ? 'PM' : 'AM';
            englishHours = englishHours % 12;
            englishHours = englishHours ? englishHours : 12; // the hour '0' should be '12'
            const englishTimeString = `${englishHours}:${minutes}:${seconds} ${ampm}`;
            
            // Convert to Persian numbers
            function toPersianNumbers(num) {
                const persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                return num.toString().replace(/\d/g, x => persianDigits[x]);
            }
            
            const persianTimeString = toPersianNumbers(timeString);
            
            // English Date
            const englishDate = afghanTime.toLocaleDateString('en-US', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            });
            
            const englishWeekday = afghanTime.toLocaleDateString('en-US', {
                weekday: 'long'
            });
            
            // Update DOM elements
            document.getElementById('persian-time').textContent = persianTimeString;
            document.getElementById('english-time').textContent = englishTimeString;
            document.getElementById('english-date').textContent = englishDate;
            document.getElementById('english-weekday').textContent = englishWeekday;
        }

        // Update clock immediately and then every second
        updateClock();
        setInterval(updateClock, 1000);
    </script>
</body>
</html>