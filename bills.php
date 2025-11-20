<?php
require_once 'auth_check.php';
require_once 'config.php';


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_bill'])) {
        $room_id = $_POST['room_id'];
        $month_year = $_POST['month_year'];
        $usage_kwh = $_POST['usage_kwh'];
        $price_per_kwh = $_POST['price_per_kwh'];
        $total_amount = $usage_kwh * $price_per_kwh;
        $paid = isset($_POST['paid']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO electricity_bills (room_id, month_year, usage_kwh, price_per_kwh, total_amount, paid) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$room_id, $month_year, $usage_kwh, $price_per_kwh, $total_amount, $paid]);
        header("Location: bills.php");
        exit();
    } elseif (isset($_POST['edit_bill'])) {
        $id = $_POST['id'];
        $room_id = $_POST['room_id'];
        $month_year = $_POST['month_year'];
        $usage_kwh = $_POST['usage_kwh'];
        $price_per_kwh = $_POST['price_per_kwh'];
        $total_amount = $usage_kwh * $price_per_kwh;
        $paid = isset($_POST['paid']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE electricity_bills SET room_id = ?, month_year = ?, usage_kwh = ?, price_per_kwh = ?, total_amount = ?, paid = ? WHERE id = ?");
        $stmt->execute([$room_id, $month_year, $usage_kwh, $price_per_kwh, $total_amount, $paid, $id]);
        header("Location: bills.php");
        exit();
    } elseif (isset($_POST['mark_paid'])) {
        $id = $_POST['id'];
        
        $stmt = $pdo->prepare("UPDATE electricity_bills SET paid = 1 WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: bills.php");
        exit();
    }
} elseif (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $stmt = $pdo->prepare("DELETE FROM electricity_bills WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: bills.php");
    exit();
}

// فیلتر کردن بیل‌ها
$filter_conditions = [];
$params = [];

if (isset($_GET['month_year']) && !empty($_GET['month_year'])) {
    $filter_conditions[] = "eb.month_year = ?";
    $params[] = $_GET['month_year'];
}

if (isset($_GET['block_id']) && !empty($_GET['block_id'])) {
    $filter_conditions[] = "r.block_id = ?";
    $params[] = $_GET['block_id'];
}

if (isset($_GET['paid_status']) && $_GET['paid_status'] !== '') {
    $filter_conditions[] = "eb.paid = ?";
    $params[] = $_GET['paid_status'];
}

$query = "
    SELECT eb.*, r.room_number, b.block_name 
    FROM electricity_bills eb 
    JOIN rooms r ON eb.room_id = r.id 
    JOIN blocks b ON r.block_id = b.id
";

if (!empty($filter_conditions)) {
    $query .= " WHERE " . implode(" AND ", $filter_conditions);
}

$query .= " ORDER BY eb.month_year DESC, b.block_name, r.room_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// دریافت اطلاعات اتاق‌ها و بلاک‌ها
$rooms = $pdo->query("SELECT r.id, r.room_number, b.block_name FROM rooms r JOIN blocks b ON r.block_id = b.id")->fetchAll(PDO::FETCH_ASSOC);
$blocks = $pdo->query("SELECT * FROM blocks")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت بیل های برق - سیستم بلاک حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root {
            --primary: #1e40af;
            --primary-dark: #1e3a8a;
            --secondary: #f59e0b;
            --secondary-dark: #d97706;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1f2937;
            --light: #f8fafc;
        }
        
        body {
            background: linear-gradient(135deg, #0c162bff 0%, #1e293b 100%);
            font-family: 'Vazir', Tahoma, sans-serif;
            direction: rtl;
            text-align: right;
            min-height: 100vh;
            color: #e2e8f0;
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(30, 64, 175, 0.3);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, var(--secondary-dark) 0%, var(--secondary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #059669 0%, var(--success) 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626 0%, var(--danger) 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.3);
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 64, 175, 0.7) 0%, rgba(37, 99, 235, 0.7) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .badge-success { 
            background: rgba(16, 185, 129, 0.2); 
            color: #10b981; 
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .badge-warning { 
            background: rgba(245, 158, 11, 0.2); 
            color: #f59e0b; 
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .badge-danger { 
            background: rgba(239, 68, 68, 0.2); 
            color: #ef4444; 
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .table-row {
            transition: all 0.2s ease;
        }
        
        .table-row:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .modal-content {
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
            }
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        input, select, textarea {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #e2e8f0;
        }
        
        input:focus, select:focus, textarea:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        
        .form-label {
            color: #cbd5e1;
        }
        
        .table-header {
            background: rgba(70, 219, 16, 0.7);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="px-4 lg:px-8 py-6 fade-in bg-white pr-10 pt-4">

    <?php include 'header.php'; ?>
    
    <div class="max-w-7xl mx-auto">
        <!-- هدر صفحه -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mr-10 mb-8">
            <div class="mb-4 md:mb-0">
                <h1 class="text-3xl font-bold text-white flex items-center">
                    <i class="fas fa-bolt text-yellow-400 ml-3"></i>
                    مدیریت بیل های برق
                </h1>
                <p class="text-gray-400 mt-2">مدیریت و پیگیری بیل‌های برق ساکنین</p>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-3">
                <button class="btn-primary text-white font-medium py-3 px-6 rounded-xl transition-all duration-300 flex items-center justify-center pulse"
                        onclick="openModal('addModal')">
                    <i class="fas fa-plus ml-2"></i> اضافه کردن بیل جدید
                </button>
                
                <div class="glass-effect rounded-xl p-3 flex items-center">
                    <i class="fas fa-file-invoice-dollar text-blue-400 ml-2"></i>
                    <span class="text-sm">مجموع: <span class="font-bold text-white"><?php echo count($bills); ?></span> بیل پیدا شد</span>
                </div>
            </div>
        </div>

        <!-- فیلترها -->
        <div class="glass-effect rounded-2xl shadow-xl p-6 mb-8 card-hover">
            <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                <i class="fas fa-filter text-blue-400 ml-2"></i> فیلتر کردن بیل ها
            </h3>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="month_year" class="block text-sm font-medium form-label mb-2">
                        <i class="fas fa-calendar-alt text-blue-400 ml-1"></i> سال-ماه
                    </label>
                    <input type="month" id="month_year" name="month_year" 
                           value="<?php echo htmlspecialchars($_GET['month_year'] ?? ''); ?>"
                           class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                </div>
                
                <div>
                    <label for="block_id" class="block text-sm font-medium form-label mb-2">
                        <i class="fas fa-building text-blue-400 ml-1"></i> بلاک
                    </label>
                    <select id="block_id" name="block_id" 
                            class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                        <option value="">تمام بلاک ها</option>
                        <?php foreach ($blocks as $block): ?>
                        <option value="<?php echo $block['id']; ?>" <?php echo (isset($_GET['block_id']) && $_GET['block_id'] == $block['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($block['block_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="paid_status" class="block text-sm font-medium form-label mb-2">
                        <i class="fas fa-money-bill-wave text-blue-400 ml-1"></i> حالت پرداخت
                    </label>
                    <select id="paid_status" name="paid_status" 
                            class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                        <option value="">تمام</option>
                        <option value="1" <?php echo (isset($_GET['paid_status']) && $_GET['paid_status'] == '1') ? 'selected' : ''; ?>>پرداخت شده</option>
                        <option value="0" <?php echo (isset($_GET['paid_status']) && $_GET['paid_status'] == '0') ? 'selected' : ''; ?>>پرداخت نشده</option>
                    </select>
                </div>
                
                <div class="flex flex-col justify-end space-y-2">
                    <button type="submit" class="btn-primary text-white font-medium py-2 px-4 rounded-lg transition-all duration-300 flex items-center justify-center">
                        <i class="fas fa-search ml-2"></i> اعمال فیلتر
                    </button>
                    <?php if (isset($_GET['month_year']) || isset($_GET['block_id']) || isset($_GET['paid_status'])): ?>
                    <a href="bills.php" class="glass-effect hover:bg-gray-800 text-white font-medium py-2 px-4 rounded-lg transition-all duration-300 flex items-center justify-center">
                        <i class="fas fa-sync-alt ml-2"></i> بارگذاری مجدد
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- آمار کلی -->
        <?php
        $total_bills = 0;
        $total_paid = 0;
        $total_unpaid = 0;
        
        foreach ($bills as $bill) {
            $total_bills += $bill['total_amount'];
            if ($bill['paid']) {
                $total_paid += $bill['total_amount'];
            } else {
                $total_unpaid += $bill['total_amount'];
            }
        }
        ?>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8  ">
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
               text-white rounded-2xl shadow-lg p-6 card-hover ">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100">مجموع بیل ها</p>
                        <p class="text-3xl font-bold"><?php echo number_format($total_bills, 2); ?> افغانی</p>
                    </div>
                    <i class="fas fa-file-invoice-dollar text-4xl opacity-80"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
              text-white rounded-2xl shadow-lg p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100">پرداخت شده</p>
                        <p class="text-3xl font-bold"><?php echo number_format($total_paid, 2); ?> افغانی</p>
                    </div>
                    <i class="fas fa-check-circle text-4xl opacity-80"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
                  text-white rounded-2xl shadow-lg p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100">پرداخت نشده</p>
                        <p class="text-3xl font-bold"><?php echo number_format($total_unpaid, 2); ?> افغانی</p>
                    </div>
                    <i class="fas fa-times-circle text-4xl opacity-80"></i>
                </div>
            </div>
        </div>

        <!-- جدول بیل‌ها -->
        <div class="glass-effect rounded-2xl shadow-xl overflow-hidden card-hover">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="table-header text-white">
                        <tr>
                            <th class="px-4 py-3 text-right font-semibold">ID</th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-building ml-1"></i> بلاک
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-door-open ml-1"></i> اتاق
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-calendar-alt ml-1"></i> سال-ماه
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-bolt ml-1"></i> استفاده (kWh)
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-dollar-sign ml-1"></i> قیمت فی کیلوات
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">
                                <i class="fas fa-money-bill-wave ml-1"></i> مجموع
                            </th>
                            <th class="px-4 py-3 text-right font-semibold">حالت</th>
                            <th class="px-4 py-3 text-right font-semibold">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php if (empty($bills)): ?>
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-400">
                                    <i class="fas fa-file-invoice-dollar text-4xl mb-2 block"></i>
                                    هیچ بیل پیدا نشد
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bills as $bill): ?>
                            <tr class="table-row">
                                <td class="px-4 py-3 text-sm font-medium text-white"><?php echo $bill['id']; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-300"><?php echo htmlspecialchars($bill['block_name']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-300"><?php echo htmlspecialchars($bill['room_number']); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-300">
                                    <?php echo date('F Y', strtotime($bill['month_year'] . '-01')); ?>
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-white">
                                    <?php echo number_format($bill['usage_kwh'], 2); ?>
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-white">
                                    <?php echo number_format($bill['price_per_kwh'], 2); ?> افغانی
                                </td>
                                <td class="px-4 py-3 text-sm font-bold text-white">
                                    <?php echo number_format($bill['total_amount'], 2); ?> افغانی
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $bill['paid'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php if ($bill['paid']): ?>
                                            <i class="fas fa-check-circle ml-1"></i> پرداخت شده
                                        <?php else: ?>
                                            <i class="fas fa-times-circle ml-1"></i> پرداخت نشده
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button class="btn-secondary text-white px-3 py-2 rounded-lg text-sm transition-all duration-300 flex items-center edit-bill-btn"
                                                data-id="<?php echo $bill['id']; ?>"
                                                data-room-id="<?php echo $bill['room_id']; ?>"
                                                data-month-year="<?php echo $bill['month_year']; ?>"
                                                data-usage-kwh="<?php echo $bill['usage_kwh']; ?>"
                                                data-price-per-kwh="<?php echo $bill['price_per_kwh']; ?>"
                                                data-paid="<?php echo $bill['paid']; ?>">
                                            <i class="fas fa-edit ml-1"></i> ویرایش
                                        </button>
                                        
                                        <button class="btn-danger text-white px-3 py-2 rounded-lg text-sm transition-all duration-300 flex items-center delete-btn"
                                                data-id="<?php echo $bill['id']; ?>">
                                            <i class="fas fa-trash-alt ml-1"></i> حذف
                                        </button>
                                        
                                        <?php if (!$bill['paid']): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="id" value="<?php echo $bill['id']; ?>">
                                                <button type="submit" name="mark_paid" class="btn-success text-white px-3 py-2 rounded-lg text-sm transition-all duration-300 flex items-center">
                                                    <i class="fas fa-check ml-1"></i> پرداخت شد
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <button onclick="printBill(<?php echo $bill['id']; ?>)" 
                                                class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded-lg text-sm transition-all duration-300 transform hover:-translate-y-1 flex items-center">
                                            <i class="fas fa-print ml-1"></i> پرنت
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- مودال اضافه کردن بیل -->
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-gray-800 rounded-2xl shadow-2xl w-full max-w-2xl">
            <div class="bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-plus ml-2"></i> اضافه کردن بیل جدید
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl transition-colors duration-300" onclick="closeModal('addModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="room_id" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-door-open ml-1"></i> اتاق
                        </label>
                        <select id="room_id" name="room_id" required
                                class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                            <option value="">انتخاب اتاق</option>
                            <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['block_name']); ?> - <?php echo htmlspecialchars($room['room_number']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="month_year" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-calendar-alt ml-1"></i> سال-ماه
                        </label>
                        <input type="month" id="month_year" name="month_year" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                    </div>
                    
                    <div>
                        <label for="usage_kwh" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-bolt ml-1"></i> استفاده شده (kWh)
                        </label>
                        <input type="number" id="usage_kwh" name="usage_kwh" step="0.01" min="0" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                    </div>
                    
                    <div>
                        <label for="price_per_kwh" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-dollar-sign ml-1"></i> قیمت فی کیلوات (افغانی)
                        </label>
                        <input type="number" id="price_per_kwh" name="price_per_kwh" step="0.01" min="0" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300">
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="flex items-center">
                            <input type="checkbox" id="paid" name="paid" 
                                   class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                            <label for="paid" class="mr-2 text-sm font-medium form-label">
                                <i class="fas fa-money-bill-wave ml-1"></i> پرداخت شده؟
                            </label>
                        </div>
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="bg-gray-700 rounded-lg p-3">
                            <p class="text-sm font-medium text-gray-300">مجموع قابل پرداخت:</p>
                            <p id="total_amount_preview" class="text-xl font-bold text-white">0.00 افغانی</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-2 border border-gray-600 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors duration-300"
                            onclick="closeModal('addModal')">انصراف</button>
                    <button type="submit" name="add_bill" class="btn-primary text-white px-6 py-2 rounded-lg transition-colors duration-300 flex items-center">
                        <span id="add_btn_text">ذخیره بیل</span>
                        <span id="add_btn_loading" class="loading ml-2 hidden"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- مودال ویرایش بیل -->
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-gray-800 rounded-2xl shadow-2xl w-full max-w-2xl">
            <div class="bg-gradient-to-r from-yellow-500 to-yellow-400 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-edit ml-2"></i> ویرایش بیل برق
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl transition-colors duration-300" onclick="closeModal('editModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" id="edit_id" name="id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="edit_room_id" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-door-open ml-1"></i> اتاق
                        </label>
                        <select id="edit_room_id" name="room_id" required
                                class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-300">
                            <option value="">انتخاب اتاق</option>
                            <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>">
                                <?php echo htmlspecialchars($room['block_name']); ?> - <?php echo htmlspecialchars($room['room_number']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="edit_month_year" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-calendar-alt ml-1"></i> سال-ماه
                        </label>
                        <input type="month" id="edit_month_year" name="month_year" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-300">
                    </div>
                    
                    <div>
                        <label for="edit_usage_kwh" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-bolt ml-1"></i> استفاده شده (kWh)
                        </label>
                        <input type="number" id="edit_usage_kwh" name="usage_kwh" step="0.01" min="0" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-300">
                    </div>
                    
                    <div>
                        <label for="edit_price_per_kwh" class="block text-sm font-medium form-label mb-2">
                            <i class="fas fa-dollar-sign ml-1"></i> قیمت فی کیلوات (افغانی)
                        </label>
                        <input type="number" id="edit_price_per_kwh" name="price_per_kwh" step="0.01" min="0" required
                               class="w-full px-3 py-2 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-300">
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="flex items-center">
                            <input type="checkbox" id="edit_paid" name="paid" 
                                   class="w-4 h-4 text-yellow-600 bg-gray-700 border-gray-600 rounded focus:ring-yellow-500">
                            <label for="edit_paid" class="mr-2 text-sm font-medium form-label">
                                <i class="fas fa-money-bill-wave ml-1"></i> پرداخت شده؟
                            </label>
                        </div>
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="bg-gray-700 rounded-lg p-3">
                            <p class="text-sm font-medium text-gray-300">مجموع قابل پرداخت:</p>
                            <p id="edit_total_amount_preview" class="text-xl font-bold text-white">0.00 افغانی</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-2 border border-gray-600 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors duration-300"
                            onclick="closeModal('editModal')">انصراف</button>
                    <button type="submit" name="edit_bill" class="btn-secondary text-white px-6 py-2 rounded-lg transition-colors duration-300 flex items-center">
                        <span id="edit_btn_text">بروزرسانی بیل</span>
                        <span id="edit_btn_loading" class="loading ml-2 hidden"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // توابع مدیریت مودال‌ها
        function openModal(modalId) {
            $('#' + modalId).removeClass('hidden');
            $('body').addClass('overflow-hidden');
        }
        
        function closeModal(modalId) {
            $('#' + modalId).addClass('hidden');
            $('body').removeClass('overflow-hidden');
        }
        
        // مدیریت رویدادهای صفحه
        $(document).ready(function() {
            // ویرایش بیل
            $('.edit-bill-btn').on('click', function() {
                const billData = {
                    id: $(this).data('id'),
                    room_id: $(this).data('room-id'),
                    month_year: $(this).data('month-year'),
                    usage_kwh: $(this).data('usage-kwh'),
                    price_per_kwh: $(this).data('price-per-kwh'),
                    paid: $(this).data('paid')
                };
                
                $('#edit_id').val(billData.id);
                $('#edit_room_id').val(billData.room_id);
                $('#edit_month_year').val(billData.month_year);
                $('#edit_usage_kwh').val(billData.usage_kwh);
                $('#edit_price_per_kwh').val(billData.price_per_kwh);
                $('#edit_paid').prop('checked', billData.paid == 1);
                
                // محاسبه مجموع
                calculateEditTotal();
                
                openModal('editModal');
            });
            
            // حذف بیل
            $('.delete-btn').on('click', function() {
                const billId = $(this).data('id');
                if (confirm('آیا از حذف این بیل مطمئن هستید؟')) {
                    window.location.href = 'bills.php?delete=' + billId;
                }
            });
            
            // بستن مودال با کلیک خارج از آن
            $(document).on('click', function(e) {
                if ($(e.target).is('#addModal')) {
                    closeModal('addModal');
                }
                if ($(e.target).is('#editModal')) {
                    closeModal('editModal');
                }
            });
            
            // محاسبه خودکار مجموع
            $('#usage_kwh, #price_per_kwh').on('input', function() {
                calculateTotal();
            });
            
            $('#edit_usage_kwh, #edit_price_per_kwh').on('input', function() {
                calculateEditTotal();
            });
            
            // نمایش انیمیشن لودینگ هنگام ارسال فرم
            $('form').on('submit', function() {
                const form = $(this);
                if (form[0].checkValidity()) {
                    if (form.find('button[name="add_bill"]').length) {
                        $('#add_btn_text').addClass('hidden');
                        $('#add_btn_loading').removeClass('hidden');
                    } else if (form.find('button[name="edit_bill"]').length) {
                        $('#edit_btn_text').addClass('hidden');
                        $('#edit_btn_loading').removeClass('hidden');
                    }
                }
            });
        });
        
        // محاسبه مجموع در مودال اضافه کردن
        function calculateTotal() {
            const usage = parseFloat($('#usage_kwh').val()) || 0;
            const price = parseFloat($('#price_per_kwh').val()) || 0;
            const total = usage * price;
            $('#total_amount_preview').text(total.toFixed(2) + ' افغانی');
        }
        
        // محاسبه مجموع در مودال ویرایش
        function calculateEditTotal() {
            const usage = parseFloat($('#edit_usage_kwh').val()) || 0;
            const price = parseFloat($('#edit_price_per_kwh').val()) || 0;
            const total = usage * price;
            $('#edit_total_amount_preview').text(total.toFixed(2) + ' افغانی');
        }
        
        // تابع پرینت بیل
        function printBill(billId) {
            window.open('print_bill.php?id=' + billId, '_blank');
        }
    </script>
    
</body>
</html>