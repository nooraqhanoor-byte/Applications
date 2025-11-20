<?php
require_once 'auth_check.php';
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// تاریخ فعلی
$current_month = date('Y-m');
$current_year = date('Y');

// فیلترها
$filter_month = $_GET['month'] ?? $current_month;
$filter_year = $_GET['year'] ?? $current_year;
$filter_block = $_GET['block_id'] ?? '';

// محاسبه مجموع درآمدها
$total_income_query = "
    SELECT 
        COALESCE(SUM(eb.total_amount), 0) as total_electricity,
        COALESCE(SUM(rr.monthly_rent), 0) as total_rent,
        COALESCE(SUM(rr.deposit_amount), 0) as total_deposits,
        COUNT(DISTINCT eb.id) as electricity_bills_count,
        COUNT(DISTINCT rr.id) as active_rentals_count
    FROM room_rentals rr
    LEFT JOIN electricity_bills eb ON rr.room_id = eb.room_id 
        AND eb.month_year LIKE ?
    WHERE (rr.end_date IS NULL OR rr.end_date >= CURDATE())
        AND rr.status = 'active'
";

$params = ["$filter_month%"];

if (!empty($filter_block)) {
    $total_income_query .= " AND EXISTS (
        SELECT 1 FROM rooms r 
        WHERE r.id = rr.room_id AND r.block_id = ?
    )";
    $params[] = $filter_block;
}

$stmt = $pdo->prepare($total_income_query);
$stmt->execute($params);
$totals = $stmt->fetch(PDO::FETCH_ASSOC);

// محاسبه پرداخت‌های انجام شده و مانده
$payment_details_query = "
    SELECT 
        COALESCE(SUM(CASE WHEN eb.paid = 1 THEN eb.total_amount ELSE 0 END), 0) as paid_electricity,
        COALESCE(SUM(CASE WHEN eb.paid = 0 THEN eb.total_amount ELSE 0 END), 0) as unpaid_electricity,
        COALESCE(SUM(CASE WHEN rr.payment_status = 'paid' THEN rr.monthly_rent ELSE 0 END), 0) as paid_rent,
        COALESCE(SUM(CASE WHEN rr.payment_status IN ('pending', 'overdue') THEN rr.monthly_rent ELSE 0 END), 0) as unpaid_rent
    FROM room_rentals rr
    LEFT JOIN electricity_bills eb ON rr.room_id = eb.room_id 
        AND eb.month_year LIKE ?
    WHERE (rr.end_date IS NULL OR rr.end_date >= CURDATE())
        AND rr.status = 'active'
";

$payment_params = ["$filter_month%"];

if (!empty($filter_block)) {
    $payment_details_query .= " AND EXISTS (
        SELECT 1 FROM rooms r 
        WHERE r.id = rr.room_id AND r.block_id = ?
    )";
    $payment_params[] = $filter_block;
}

$stmt = $pdo->prepare($payment_details_query);
$stmt->execute($payment_params);
$payments = $stmt->fetch(PDO::FETCH_ASSOC);

// دریافت جزئیات هر اتاق
$room_details_query = "
    SELECT 
        r.id as room_id,
        r.room_number,
        b.block_name,
        t.full_name as tenant_name,
        rr.monthly_rent,
        rr.payment_status as rent_payment_status,
        rr.deposit_amount,
        eb.usage_kwh,
        eb.price_per_kwh,
        eb.total_amount as electricity_amount,
        eb.paid as electricity_paid,
        eb.month_year
    FROM room_rentals rr
    JOIN rooms r ON rr.room_id = r.id
    JOIN blocks b ON r.block_id = b.id
    JOIN tenants t ON rr.tenant_id = t.id
    LEFT JOIN electricity_bills eb ON rr.room_id = eb.room_id 
        AND eb.month_year LIKE ?
    WHERE (rr.end_date IS NULL OR rr.end_date >= CURDATE())
        AND rr.status = 'active'
";

$room_params = ["$filter_month%"];

if (!empty($filter_block)) {
    $room_details_query .= " AND r.block_id = ?";
    $room_params[] = $filter_block;
}

$room_details_query .= " ORDER BY b.block_name, r.room_number";

$stmt = $pdo->prepare($room_details_query);
$stmt->execute($room_params);
$room_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// دریافت لیست بلاک‌ها برای فیلتر
$blocks = $pdo->query("SELECT * FROM blocks ORDER BY block_name")->fetchAll(PDO::FETCH_ASSOC);

// محاسبه مجموع کل
$total_income = $totals['total_electricity'] + $totals['total_rent'];
$total_paid = $payments['paid_electricity'] + $payments['paid_rent'];
$total_unpaid = $payments['unpaid_electricity'] + $payments['unpaid_rent'];
$net_balance = $total_paid;

// آمار سریع
$quick_stats = [
    'total_rooms' => count($room_details),
    'active_tenants' => count(array_unique(array_column($room_details, 'tenant_name'))),
    'total_electricity_usage' => array_sum(array_column($room_details, 'usage_kwh')),
    'average_rent' => $totals['active_rentals_count'] > 0 ? $totals['total_rent'] / $totals['active_rentals_count'] : 0
];
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت حساب‌ها - سیستم بلاک حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .glass-effect {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-card {
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .table-row {
            transition: all 0.2s ease;
        }
        
        .table-row:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* استایل‌های مخصوص پرینت */
        @media print {
            body {
                background: white !important;
                color: black !important;
                font-size: 12pt;
                direction: rtl;
            }
            
            .no-print {
                display: none !important;
            }
            
            .glass-effect {
                background: white !important;
                border: 1px solid #000 !important;
                box-shadow: none !important;
                backdrop-filter: none !important;
                margin-bottom: 10px;
                break-inside: avoid;
            }
            
            .bg-gradient-to-br, .bg-gradient-to-r, .bg-gradient-to-t {
                background: white !important;
            }
            
            .text-white {
                color: black !important;
            }
            
            .text-gray-300, .text-gray-400 {
                color: #666 !important;
            }
            
            .stat-card {
                border: 1px solid #000;
                margin-bottom: 10px;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            
            .btn-print, .fa-filter, .fa-search, .fa-times, .fa-file-invoice-dollar,
            .fa-door-open, .fa-users, .fa-bolt, .fa-chart-line,
            .fa-money-bill-wave, .fa-check-circle, .fa-clock, .fa-wallet,
            .fa-list, .fa-chart-pie, .fa-chart-bar, .fa-print {
                display: none !important;
            }
            
            .shadow-2xl, .shadow-xl {
                box-shadow: none !important;
            }
            
            .px-4, .py-6, .p-6, .p-4, .px-6, .py-4 {
                padding: 8px !important;
            }
            
            .mb-8, .mb-4, .mt-4, .mb-2, .mt-2, .mb-1 {
                margin-bottom: 5px !important;
                margin-top: 5px !important;
            }
            
            .text-3xl, .text-4xl {
                font-size: 16pt !important;
            }
            
            .text-xl {
                font-size: 14pt !important;
            }
            
            .text-lg {
                font-size: 12pt !important;
            }
            
            .text-sm {
                font-size: 10pt !important;
            }
            
            .rounded-2xl, .rounded-xl {
                border-radius: 0 !important;
            }
            
            .grid {
                display: block !important;
            }
            
            .grid-cols-1, .grid-cols-2, .grid-cols-4 {
                display: block !important;
            }
            
            .gap-6, .gap-4, .gap-3 {
                gap: 0 !important;
            }
            
            .flex {
                display: block !important;
            }
            
            .overflow-x-auto {
                overflow: visible !important;
            }
            
            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 10pt;
            }
            
            th, td {
                border: 1px solid #000;
                padding: 4px;
                text-align: right;
            }
            
            th {
                background: #f0f0f0 !important;
                font-weight: bold;
                color: black !important;
            }
            
            .bg-green-500, .bg-red-500, .bg-yellow-500 {
                background: #ddd !important;
                color: black !important;
                border: 1px solid #000;
                padding: 2px 6px;
            }
            
            .progress-bar {
                background: #ddd !important;
                border: 1px solid #000;
            }
            
            .progress-fill {
                background: #999 !important;
            }
            
            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
                page-break-before: always;
            }
            
            .print-summary {
                display: block !important;
                margin: 10px 0;
                page-break-inside: avoid;
                border: 1px solid #000;
                padding: 10px;
            }
            
            .print-only {
                display: block !important;
            }
            
            .bg-blue-500, .bg-gradient-to-r {
                background: transparent !important;
            }
            
            .bg-clip-text {
                background: none !important;
                color: black !important;
            }
            
            .text-transparent {
                color: black !important;
            }
        }

        .print-only {
            display: none;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen text-white fade-in">
    <?php include 'header.php'; ?>
    
    <div class="flex-1 px-4 lg:px-8 py-6">
        <div class="max-w-7xl mx-auto">
            
            <!-- هدر صفحه -->
            <div class="mb-8 fade-in">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mr-10 mt-0 text-center">
                    <div class="">
                        <h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent p-2 mb-4">
                            💰 مدیریت حساب‌ها و درآمدها
                        </h1>
                        <p class="text-gray-300 text-lg">بررسی کامل درآمدهای ماهانه از کرایه و برق</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-sm text-gray-400"><?php echo date('F Y', strtotime($filter_month . '-01')); ?></span>
                        <!-- دکمه پرینت -->
                        <button onclick="window.print()" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-3 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center justify-center btn-print no-print">
                            <i class="fas fa-print ml-2"></i>
                            پرینت گزارش
                        </button>
                    </div>
                </div>
            </div>

            <!-- هدر مخصوص پرینت -->
            <div class="print-header print-only">
                <h1 style="font-size: 20pt; font-weight: bold; margin-bottom: 10px;">گزارش مدیریت حساب‌ها - سیستم بلاک حاجی نوروز</h1>
                <p style="font-size: 12pt; margin: 5px 0;">تاریخ گزارش: <?php echo date('F Y', strtotime($filter_month . '-01')); ?></p>
                <p style="font-size: 12pt; margin: 5px 0;">تاریخ استخراج: <?php echo date('Y-m-d H:i'); ?></p>
                <?php if (!empty($filter_block)): 
                    $block_name = '';
                    foreach ($blocks as $block) {
                        if ($block['id'] == $filter_block) {
                            $block_name = $block['block_name'];
                            break;
                        }
                    }
                ?>
                <p style="font-size: 12pt; margin: 5px 0;">بلاک: <?php echo htmlspecialchars($block_name); ?></p>
                <?php endif; ?>
            </div>

            <!-- فیلترها -->
            <div class="glass-effect rounded-2xl shadow-2xl p-6 mb-8 fade-in no-print">
                <div class="flex items-center mb-4">
                    <i class="fas fa-filter text-blue-400 ml-2"></i>
                    <h3 class="text-xl font-bold text-white">فیلتر اطلاعات</h3>
                </div>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">ماه و سال</label>
                        <input type="month" name="month" value="<?php echo $filter_month; ?>" 
                               class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">سال</label>
                        <select name="year" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <?php for($y = 2023; $y <= 2030; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php echo $filter_year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">بلاک</label>
                        <select name="block_id" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <option value="">همه بلاک‌ها</option>
                            <?php foreach ($blocks as $block): ?>
                            <option value="<?php echo $block['id']; ?>" <?php echo $filter_block == $block['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($block['block_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex items-end space-x-3 space-x-reverse">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-bold py-3 px-4 rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center justify-center">
                            <i class="fas fa-search ml-2"></i>
                            اعمال فیلتر
                        </button>
                        <?php if (isset($_GET['month']) || isset($_GET['year']) || isset($_GET['block_id'])): ?>
                        <a href="accounts.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-xl transition-all duration-300 flex items-center justify-center">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- خلاصه گزارش برای پرینت -->
            <div class="print-summary print-only">
                <h3 style="font-size: 14pt; font-weight: bold; margin-bottom: 10px; text-align: center;">خلاصه گزارش مالی</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <p><strong>کل درآمد:</strong> <?php echo number_format($total_income); ?> افغانی</p>
                        <p><strong>پرداخت شده:</strong> <?php echo number_format($total_paid); ?> افغانی</p>
                        <p><strong>مانده:</strong> <?php echo number_format($total_unpaid); ?> افغانی</p>
                    </div>
                    <div>
                        <p><strong>تعداد اتاق‌ها:</strong> <?php echo $quick_stats['total_rooms']; ?></p>
                        <p><strong>تعداد کرایه‌نشینان:</strong> <?php echo $quick_stats['active_tenants']; ?></p>
                        <p><strong>مصرف برق کل:</strong> <?php echo number_format($quick_stats['total_electricity_usage']); ?> kWh</p>
                    </div>
                </div>
            </div>

            <!-- آمار کلی -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm">کل درآمد ماهانه</p>
                            <p class="text-3xl font-bold"><?php echo number_format($total_income); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-money-bill-wave text-3xl opacity-80 no-print"></i>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-sm mb-1">
                            <span>کرایه: <?php echo number_format($totals['total_rent']); ?></span>
                            <span>برق: <?php echo number_format($totals['total_electricity']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm">پرداخت شده</p>
                            <p class="text-3xl font-bold"><?php echo number_format($total_paid); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-check-circle text-3xl opacity-80 no-print"></i>
                    </div>
                    <div class="mt-4">
                        <div class="progress-bar">
                            <div class="progress-fill bg-green-500" style="width: <?php echo $total_income > 0 ? ($total_paid / $total_income * 100) : 0; ?>%"></div>
                        </div>
                        <div class="flex justify-between text-xs mt-1">
                            <span><?php echo $total_income > 0 ? round($total_paid / $total_income * 100, 1) : 0; ?>%</span>
                            <span>پرداخت شده</span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-red-100 text-sm">مانده قابل دریافت</p>
                            <p class="text-3xl font-bold"><?php echo number_format($total_unpaid); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-clock text-3xl opacity-80 no-print"></i>
                    </div>
                    <div class="mt-4">
                        <div class="flex justify-between text-sm">
                            <span>کرایه: <?php echo number_format($payments['unpaid_rent']); ?></span>
                            <span>برق: <?php echo number_format($payments['unpaid_electricity']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl stat-card">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-yellow-100 text-sm">موجودی نقدی</p>
                            <p class="text-3xl font-bold"><?php echo number_format($net_balance); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-wallet text-3xl opacity-80 no-print"></i>
                    </div>
                    <div class="mt-4">
                        <div class="text-sm text-yellow-200">
                            شامل پرداخت‌های تأیید شده
                        </div>
                    </div>
                </div>
            </div>

            <!-- آمار سریع -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8 no-print">
                <div class="glass-effect rounded-xl p-4 text-center">
                    <i class="fas fa-door-open text-blue-400 text-2xl mb-2"></i>
                    <p class="text-sm text-gray-300">اتاق‌های فعال</p>
                    <p class="text-xl font-bold text-white"><?php echo $quick_stats['total_rooms']; ?></p>
                </div>
                
                <div class="glass-effect rounded-xl p-4 text-center">
                    <i class="fas fa-users text-green-400 text-2xl mb-2"></i>
                    <p class="text-sm text-gray-300">کرایه‌نشینان فعال</p>
                    <p class="text-xl font-bold text-white"><?php echo $quick_stats['active_tenants']; ?></p>
                </div>
                
                <div class="glass-effect rounded-xl p-4 text-center">
                    <i class="fas fa-bolt text-yellow-400 text-2xl mb-2"></i>
                    <p class="text-sm text-gray-300">مصرف برق کل</p>
                    <p class="text-xl font-bold text-white"><?php echo number_format($quick_stats['total_electricity_usage']); ?> kWh</p>
                </div>
                
                <div class="glass-effect rounded-xl p-4 text-center">
                    <i class="fas fa-chart-line text-purple-400 text-2xl mb-2"></i>
                    <p class="text-sm text-gray-300">میانگین کرایه</p>
                    <p class="text-xl font-bold text-white"><?php echo number_format($quick_stats['average_rent']); ?> افغانی</p>
                </div>
            </div>

            <!-- جزئیات اتاق‌ها -->
            <div class="glass-effect rounded-2xl shadow-2xl overflow-hidden fade-in">
                <div class="px-6 py-4 bg-gradient-to-r from-gray-900 to-gray-800 border-b border-gray-700 no-print">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <h4 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-list ml-2 text-blue-500"></i>
                            جزئیات حساب‌های اتاق‌ها
                            <span class="mr-2 text-sm text-gray-300">(<?php echo count($room_details); ?> اتاق)</span>
                        </h4>
                        <div class="flex items-center space-x-2 space-x-reverse mt-2 lg:mt-0">
                            <span class="text-sm text-gray-300">مجموع درآمد:</span>
                            <span class="bg-green-500 text-white px-3 py-1 rounded-full text-sm font-bold"><?php echo number_format($total_income); ?> افغانی</span>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-700">
                            <tr>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">اتاق</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">کرایه‌نشین</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">کرایه ماهانه</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">وضعیت کرایه</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">مصرف برق</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">پول برق</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">وضعیت برق</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">جمع کل</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">پرداخت شده</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">مانده</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($room_details)): ?>
                                <tr>
                                    <td colspan="10" class="px-6 py-12 text-center text-gray-400">
                                        <div class="flex flex-col items-center">
                                            <i class="fas fa-file-invoice-dollar text-5xl mb-4 text-gray-600"></i>
                                            <p class="text-xl mb-2">هیچ اطلاعاتی یافت نشد</p>
                                            <p class="text-gray-500">برای ماه انتخاب شده اطلاعاتی موجود نیست</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $room_totals = [
                                    'total_rent' => 0,
                                    'total_electricity' => 0,
                                    'total_paid' => 0,
                                    'total_unpaid' => 0
                                ];
                                ?>
                                <?php foreach ($room_details as $room): ?>
                                <?php 
                                $electricity_amount = $room['electricity_amount'] ?? 0;
                                $room_total = $room['monthly_rent'] + $electricity_amount;
                                
                                // محاسبه پرداخت شده و مانده
                                $rent_paid = $room['rent_payment_status'] === 'paid' ? $room['monthly_rent'] : 0;
                                $electricity_paid = $room['electricity_paid'] ? $electricity_amount : 0;
                                $total_paid_room = $rent_paid + $electricity_paid;
                                $total_unpaid_room = $room_total - $total_paid_room;
                                
                                // جمع‌های کلی
                                $room_totals['total_rent'] += $room['monthly_rent'];
                                $room_totals['total_electricity'] += $electricity_amount;
                                $room_totals['total_paid'] += $total_paid_room;
                                $room_totals['total_unpaid'] += $total_unpaid_room;
                                ?>
                                <tr class="table-row">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div>
                                                <div class="font-semibold text-white"><?php echo htmlspecialchars($room['room_number']); ?></div>
                                                <div class="text-sm text-gray-400"><?php echo htmlspecialchars($room['block_name']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-white"><?php echo htmlspecialchars($room['tenant_name']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-white"><?php echo number_format($room['monthly_rent']); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold <?php echo $room['rent_payment_status'] === 'paid' ? 'bg-green-500 text-white' : ($room['rent_payment_status'] === 'overdue' ? 'bg-red-500 text-white' : 'bg-yellow-500 text-white'); ?>">
                                            <i class="fas <?php echo $room['rent_payment_status'] === 'paid' ? 'fa-check' : ($room['rent_payment_status'] === 'overdue' ? 'fa-exclamation' : 'fa-clock'); ?> ml-1 no-print"></i>
                                            <?php echo $room['rent_payment_status'] === 'paid' ? 'پرداخت شده' : ($room['rent_payment_status'] === 'overdue' ? 'معوقه' : 'در انتظار'); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-white"><?php echo number_format($room['usage_kwh'] ?? 0); ?></span>
                                            <span class="text-sm text-gray-400 block">kWh</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-white"><?php echo number_format($electricity_amount); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold <?php echo $room['electricity_paid'] ? 'bg-green-500 text-white' : 'bg-yellow-500 text-white'; ?>">
                                            <i class="fas <?php echo $room['electricity_paid'] ? 'fa-check' : 'fa-clock'; ?> ml-1 no-print"></i>
                                            <?php echo $room['electricity_paid'] ? 'پرداخت شده' : 'در انتظار'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-white"><?php echo number_format($room_total); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-green-400"><?php echo number_format($total_paid_room); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-red-400"><?php echo number_format($total_unpaid_room); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <!-- ردیف جمع کل -->
                                <tr class="bg-gray-700 font-bold">
                                    <td colspan="2" class="px-6 py-4 text-right text-white">
                                        جمع کل:
                                    </td>
                                    <td class="px-6 py-4 text-left text-white">
                                        <?php echo number_format($room_totals['total_rent']); ?> افغانی
                                    </td>
                                    <td class="px-6 py-4"></td>
                                    <td class="px-6 py-4"></td>
                                    <td class="px-6 py-4 text-left text-white">
                                        <?php echo number_format($room_totals['total_electricity']); ?> افغانی
                                    </td>
                                    <td class="px-6 py-4"></td>
                                    <td class="px-6 py-4 text-left text-white">
                                        <?php echo number_format($room_totals['total_rent'] + $room_totals['total_electricity']); ?> افغانی
                                    </td>
                                    <td class="px-6 py-4 text-left text-green-400">
                                        <?php echo number_format($room_totals['total_paid']); ?> افغانی
                                    </td>
                                    <td class="px-6 py-4 text-left text-red-400">
                                        <?php echo number_format($room_totals['total_unpaid']); ?> افغانی
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- خلاصه نهایی -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
                <div class="glass-effect rounded-2xl p-6">
                    <h4 class="text-xl font-bold text-white mb-4 flex items-center no-print">
                        <i class="fas fa-chart-pie text-blue-400 ml-2"></i>
                        توزیع درآمدها
                    </h4>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-gray-300">کرایه اتاق‌ها</span>
                                <span class="text-white font-bold"><?php echo number_format($totals['total_rent']); ?> افغانی</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill bg-blue-500" style="width: <?php echo $total_income > 0 ? ($totals['total_rent'] / $total_income * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-gray-300">بهای برق</span>
                                <span class="text-white font-bold"><?php echo number_format($totals['total_electricity']); ?> افغانی</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill bg-yellow-500" style="width: <?php echo $total_income > 0 ? ($totals['total_electricity'] / $total_income * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="glass-effect rounded-2xl p-6">
                    <h4 class="text-xl font-bold text-white mb-4 flex items-center no-print">
                        <i class="fas fa-chart-bar text-green-400 ml-2"></i>
                        وضعیت پرداخت‌ها
                    </h4>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-gray-300">پرداخت شده</span>
                                <span class="text-green-400 font-bold"><?php echo number_format($total_paid); ?> افغانی</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill bg-green-500" style="width: <?php echo $total_income > 0 ? ($total_paid / $total_income * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-gray-300">در انتظار پرداخت</span>
                                <span class="text-red-400 font-bold"><?php echo number_format($total_unpaid); ?> افغانی</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill bg-red-500" style="width: <?php echo $total_income > 0 ? ($total_unpaid / $total_income * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // انیمیشن برای progress bars
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });

        // بهینه‌سازی برای پرینت
        function beforePrint() {
            // اضافه کردن اطلاعات اضافی قبل از پرینت
            document.querySelectorAll('.print-only').forEach(el => {
                el.style.display = 'block';
            });
        }

        function afterPrint() {
            // بازگرداندن به حالت عادی بعد از پرینت
            document.querySelectorAll('.print-only').forEach(el => {
                el.style.display = 'none';
            });
        }

        // رویدادهای پرینت
        if (window.matchMedia) {
            const mediaQueryList = window.matchMedia('print');
            mediaQueryList.addListener(mql => {
                if (mql.matches) {
                    beforePrint();
                } else {
                    afterPrint();
                }
            });
        }

        window.onbeforeprint = beforePrint;
        window.onafterprint = afterPrint;

        // نمایش هشدار قبل از پرینت
        document.querySelector('.btn-print').addEventListener('click', function() {
            setTimeout(() => {
                alert('برای بهترین نتیجه در پرینت، لطفاً از گزینه "Background graphics" در تنظیمات پرینت اطمینان حاصل کنید.');
            }, 100);
        });
    </script>
</body>
</html>