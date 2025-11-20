<?php
require_once 'auth_check.php';
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_rental'])) {
        $room_id = $_POST['room_id'];
        $tenant_id = $_POST['tenant_id'];
        $start_date = $_POST['start_date'];
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $monthly_rent = $_POST['monthly_rent'];
        $deposit_amount = $_POST['deposit_amount'] ?? 0;
        $payment_status = $_POST['payment_status'] ?? 'pending';
        
        $pdo->beginTransaction();
        
        try {
            // اضافه کردن قرارداد اجاره جدید
            $stmt = $pdo->prepare("INSERT INTO room_rentals (room_id, tenant_id, start_date, end_date, monthly_rent, deposit_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$room_id, $tenant_id, $start_date, $end_date, $monthly_rent, $deposit_amount, $payment_status]);
            
            // بروزرسانی وضعیت اتاق به "اجاره داده شده"
            $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 1, rent_price = ? WHERE id = ?");
            $stmt->execute([$monthly_rent, $room_id]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "✅ قرارداد اجاره با موفقیت ثبت شد!";
            header("Location: room_rentals.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "❌ خطا در ثبت قرارداد اجاره: " . $e->getMessage();
            header("Location: room_rentals.php");
            exit();
        }
    } elseif (isset($_POST['edit_rental'])) {
        $id = $_POST['id'];
        $room_id = $_POST['room_id'];
        $tenant_id = $_POST['tenant_id'];
        $start_date = $_POST['start_date'];
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $monthly_rent = $_POST['monthly_rent'];
        $deposit_amount = $_POST['deposit_amount'] ?? 0;
        $payment_status = $_POST['payment_status'] ?? 'pending';
        
        $pdo->beginTransaction();
        
        try {
            // بروزرسانی قرارداد اجاره
            $stmt = $pdo->prepare("UPDATE room_rentals SET room_id = ?, tenant_id = ?, start_date = ?, end_date = ?, monthly_rent = ?, deposit_amount = ?, payment_status = ? WHERE id = ?");
            $stmt->execute([$room_id, $tenant_id, $start_date, $end_date, $monthly_rent, $deposit_amount, $payment_status, $id]);
            
            // بروزرسانی مبلغ اجاره در جدول اتاق‌ها
            $stmt = $pdo->prepare("UPDATE rooms SET rent_price = ? WHERE id = ?");
            $stmt->execute([$monthly_rent, $room_id]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "✅ قرارداد اجاره با موفقیت بروزرسانی شد!";
            header("Location: room_rentals.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "❌ خطا در بروزرسانی قرارداد اجاره: " . $e->getMessage();
            header("Location: room_rentals.php");
            exit();
        }
    } elseif (isset($_POST['end_rental'])) {
        $rental_id = $_POST['rental_id'];
        $room_id = $_POST['room_id'];
        $end_date = date('Y-m-d');
        
        $pdo->beginTransaction();
        
        try {
            // پایان دادن به قرارداد اجاره
            $stmt = $pdo->prepare("UPDATE room_rentals SET end_date = ?, status = 'ended' WHERE id = ?");
            $stmt->execute([$end_date, $rental_id]);
            
            // بروزرسانی وضعیت اتاق به "خالی"
            $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 0 WHERE id = ?");
            $stmt->execute([$room_id]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "✅ قرارداد اجاره با موفقیت پایان یافت!";
            header("Location: room_rentals.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "❌ خطا در پایان قرارداد اجاره: " . $e->getMessage();
            header("Location: room_rentals.php");
            exit();
        }
    } elseif (isset($_POST['update_payment_status'])) {
        $rental_id = $_POST['rental_id'];
        $payment_status = $_POST['payment_status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE room_rentals SET payment_status = ? WHERE id = ?");
            $stmt->execute([$payment_status, $rental_id]);
            
            $_SESSION['success_message'] = "✅ وضعیت پرداخت با موفقیت بروزرسانی شد!";
            header("Location: room_rentals.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "❌ خطا در بروزرسانی وضعیت پرداخت: " . $e->getMessage();
            header("Location: room_rentals.php");
            exit();
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    try {
        // ابتدا وضعیت اتاق را به خالی تغییر می‌دهیم
        $stmt = $pdo->prepare("SELECT room_id FROM room_rentals WHERE id = ?");
        $stmt->execute([$id]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($rental) {
            $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 0 WHERE id = ?");
            $stmt->execute([$rental['room_id']]);
        }
        
        $stmt = $pdo->prepare("DELETE FROM room_rentals WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "✅ قرارداد اجاره با موفقیت حذف شد!";
        header("Location: room_rentals.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "❌ خطا در حذف قرارداد اجاره: " . $e->getMessage();
        header("Location: room_rentals.php");
        exit();
    }
}

// فیلترها
$filter_conditions = ["1=1"];
$params = [];

if (isset($_GET['room_id']) && !empty($_GET['room_id'])) {
    $filter_conditions[] = "rr.room_id = ?";
    $params[] = $_GET['room_id'];
}

if (isset($_GET['tenant_id']) && !empty($_GET['tenant_id'])) {
    $filter_conditions[] = "rr.tenant_id = ?";
    $params[] = $_GET['tenant_id'];
}

if (isset($_GET['status']) && $_GET['status'] !== '') {
    if ($_GET['status'] == 'active') {
        $filter_conditions[] = "(rr.end_date IS NULL OR rr.end_date >= CURDATE())";
    } elseif ($_GET['status'] == 'expired') {
        $filter_conditions[] = "rr.end_date < CURDATE()";
    } elseif ($_GET['status'] == 'ended') {
        $filter_conditions[] = "rr.status = 'ended'";
    }
}

if (isset($_GET['payment_status']) && $_GET['payment_status'] !== '') {
    $filter_conditions[] = "rr.payment_status = ?";
    $params[] = $_GET['payment_status'];
}

// کوئری اصلی برای دریافت اطلاعات قراردادهای اجاره
$query = "
    SELECT 
        rr.*,
        r.room_number,
        r.rent_price,
        b.block_name,
        t.full_name as tenant_name,
        t.phone as tenant_phone,
        t.id_card_number,
        CASE 
            WHEN rr.end_date IS NULL THEN 'active'
            WHEN rr.end_date >= CURDATE() THEN 'active'
            WHEN rr.status = 'ended' THEN 'ended'
            ELSE 'expired'
        END as rental_status
    FROM room_rentals rr
    JOIN rooms r ON rr.room_id = r.id
    JOIN blocks b ON r.block_id = b.id
    JOIN tenants t ON rr.tenant_id = t.id
    WHERE " . implode(" AND ", $filter_conditions) . "
    ORDER BY rr.start_date DESC, b.block_name, r.room_number
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// دریافت لیست اتاق‌های خالی و کرایه نشین برای فیلترها و فرم‌ها
$rooms = $pdo->query("SELECT r.id, r.room_number, b.block_name FROM rooms r JOIN blocks b ON r.block_id = b.id WHERE r.is_rented = 0 ORDER BY b.block_name, r.room_number")->fetchAll(PDO::FETCH_ASSOC);
$all_rooms = $pdo->query("SELECT r.id, r.room_number, b.block_name, r.is_rented FROM rooms r JOIN blocks b ON r.block_id = b.id ORDER BY b.block_name, r.room_number")->fetchAll(PDO::FETCH_ASSOC);
$tenants = $pdo->query("SELECT * FROM tenants ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// آمار و اطلاعات
$total_rentals = count($rentals);
$active_rentals = 0;
$expired_rentals = 0;
$ended_rentals = 0;
$total_monthly_income = 0;
$total_deposits = 0;

foreach ($rentals as $rental) {
    if ($rental['rental_status'] === 'active') {
        $active_rentals++;
        $total_monthly_income += $rental['monthly_rent'];
    } elseif ($rental['rental_status'] === 'expired') {
        $expired_rentals++;
    } elseif ($rental['rental_status'] === 'ended') {
        $ended_rentals++;
    }
    $total_deposits += $rental['deposit_amount'];
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت قراردادهای اجاره - سیستم بلاک حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        /* .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            backdrop-filter: blur(10px);
        } */
        /* .stat-card:nth-child(2) { */
            /* background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .stat-card:nth-child(3) {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .stat-card:nth-child(4) {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .stat-card:nth-child(5) {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        .hover-lift:hover {
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        } */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen text-white">
    <?php include 'header.php'; ?>
    
    <div class="flex-1 px-4 lg:px-8 py-6">
        <div class="max-w-7xl mx-auto">
            




            <div class="mb-8 fade-in">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mr-10 mt-0 text-center">
                    <div class="">
                        <h1 class="text-3xl lg:text-4xl font-bold bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent p-2 mb-4">
                            🏠 مدیریت قراردادهای اجاره
                        </h1>
                        <p class="text-gray-300 text-lg t-0">مدیریت حرفه‌ای تمام قراردادهای اجاره اتاق‌ها</p>
                    </div>
                    <button class="mt-4 lg:mt-0 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-3 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl flex items-center group"
                            onclick="openAddModal()">
                        <i class="fas fa-plus-circle ml-2 group-hover:rotate-90 transition-transform right-10"></i>
                        قرارداد جدید
                    </button>
                </div>
            </div>

         
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl hover-lift">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class=" bg-gradeint-to-r from-red-500 to-red-500 text-sm">کل قراردادها</p>
                            <p class="text-3xl font-bold"><?php echo number_format($total_rentals); ?></p>
                        </div>
                        <i class="fas fa-file-contract text-3xl opacity-80"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl hover-lift">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-pink-100 text-sm">قراردادهای فعال</p>
                            <p class="text-3xl font-bold"><?php echo number_format($active_rentals); ?></p>
                        </div>
                        <i class="fas fa-check-circle text-3xl opacity-80"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl hover-lift">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-cyan-100 text-sm">درآمد ماهانه</p>
                            <p class="text-2xl font-bold"><?php echo number_format($total_monthly_income); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-money-bill-wave text-3xl opacity-80"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl hover-lift">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm">ضمانت‌ها</p>
                            <p class="text-2xl font-bold"><?php echo number_format($total_deposits); ?></p>
                            <p class="text-xs opacity-80">افغانی</p>
                        </div>
                        <i class="fas fa-shield-alt text-3xl opacity-80"></i>
                    </div>
                </div>
                
                <div class="bg-gradient-to-t from-orange-600 to-gray-800 text-white rounded-2xl p-6 shadow-2xl hover-lift">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-yellow-100 text-sm">اتاق‌های خالی</p>
                            <p class="text-3xl font-bold"><?php echo number_format(count($rooms)); ?></p>
                        </div>
                        <i class="fas fa-home text-3xl opacity-80"></i>
                    </div>
                </div>
            </div>

            <!-- فیلترها -->
            <div class="bg-gray-800 rounded-2xl shadow-2xl p-6 mb-8 fade-in">
                <div class="flex items-center mb-4">
                    <i class="fas fa-filter text-blue-400 ml-2"></i>
                    <h3 class="text-xl font-bold text-white">فیلتر پیشرفته</h3>
                </div>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">اتاق</label>
                        <select name="room_id" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <option value="">همه اتاق‌ها</option>
                            <?php foreach ($all_rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>" <?php echo (isset($_GET['room_id']) && $_GET['room_id'] == $room['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($room['block_name'] . ' - ' . $room['room_number']); ?>
                                <?php echo $room['is_rented'] ? ' (اجاره داده شده)' : ' (خالی)'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">کرایه نشین</label>
                        <select name="tenant_id" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <option value="">همه کرایه نشین ها</option>
                            <?php foreach ($tenants as $tenant): ?>
                            <option value="<?php echo $tenant['id']; ?>" <?php echo (isset($_GET['tenant_id']) && $_GET['tenant_id'] == $tenant['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tenant['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">وضعیت قرارداد</label>
                        <select name="status" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <option value="">همه وضعیت‌ها</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>فعال</option>
                            <option value="expired" <?php echo (isset($_GET['status']) && $_GET['status'] == 'expired') ? 'selected' : ''; ?>>منقضی شده</option>
                            <option value="ended" <?php echo (isset($_GET['status']) && $_GET['status'] == 'ended') ? 'selected' : ''; ?>>پایان یافته</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">وضعیت پرداخت</label>
                        <select name="payment_status" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                            <option value="">همه وضعیت‌ها</option>
                            <option value="paid" <?php echo (isset($_GET['payment_status']) && $_GET['payment_status'] == 'paid') ? 'selected' : ''; ?>>پرداخت شده</option>
                            <option value="pending" <?php echo (isset($_GET['payment_status']) && $_GET['payment_status'] == 'pending') ? 'selected' : ''; ?>>در انتظار پرداخت</option>
                            <option value="overdue" <?php echo (isset($_GET['payment_status']) && $_GET['payment_status'] == 'overdue') ? 'selected' : ''; ?>>معوقه</option>
                        </select>
                    </div>
                    
                    <div class="flex items-end space-x-3 space-x-reverse">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-bold py-3 px-4 rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center justify-center">
                            <i class="fas fa-search ml-2"></i>
                            اعمال فیلتر
                        </button>
                        <?php if (isset($_GET['room_id']) || isset($_GET['tenant_id']) || isset($_GET['status']) || isset($_GET['payment_status'])): ?>
                        <a href="room_rentals.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-xl transition-all duration-300 flex items-center justify-center">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- جدول قراردادها -->
            <div class="bg-gray-800 rounded-2xl shadow-2xl overflow-hidden fade-in">
                <div class="px-6 py-4 bg-gradient-to-r from-gray-900 to-gray-800 border-b border-gray-700">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <h4 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-list ml-2 text-red-500 "></i>
                            لیست قراردادهای اجاره
                            <span class="mr-2 text-sm text-gray-300">(<?php echo number_format($total_rentals); ?> مورد)</span>
                        </h4>
                        <div class="flex items-center space-x-2 space-x-reverse mt-2 lg:mt-0">
                            <span class="text-sm text-gray-300">اتاق‌های خالی:</span>
                            <span class="bg-green-500 text-white px-3 py-1 rounded-full text-sm font-bold"><?php echo number_format(count($rooms)); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-700">
                            <tr>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">آیدی</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">اتاق</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">کرایه نشین</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">دوره اجاره</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">مبلغ کرایه</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">ضمانت</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">وضعیت</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">پرداخت</th>
                                <th class="px-6 py-4 text-right font-bold text-gray-200">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($rentals)): ?>
                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center text-gray-400">
                                        <div class="flex flex-col items-center">
                                            <i class="fas fa-file-contract text-5xl mb-4 text-gray-600"></i>
                                            <p class="text-xl mb-2">هیچ قراردادی یافت نشد</p>
                                            <p class="text-gray-500">برای شروع اولین قرارداد را ایجاد کنید</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rentals as $index => $rental): ?>
                                <?php 
                                $status_class = '';
                                $status_icon = '';
                                $payment_class = '';
                                $payment_icon = '';
                                
                                // وضعیت قرارداد
                                switch($rental['rental_status']) {
                                    case 'active':
                                        $status_class = 'bg-green-500 text-white';
                                        $status_icon = 'fa-check-circle';
                                        break;
                                    case 'expired':
                                        $status_class = 'bg-red-500 text-white';
                                        $status_icon = 'fa-exclamation-triangle';
                                        break;
                                    case 'ended':
                                        $status_class = 'bg-gray-500 text-white';
                                        $status_icon = 'fa-times-circle';
                                        break;
                                }
                                
                                // وضعیت پرداخت
                                switch($rental['payment_status']) {
                                    case 'paid':
                                        $payment_class = 'bg-green-500 text-white';
                                        $payment_icon = 'fa-check';
                                        break;
                                    case 'pending':
                                        $payment_class = 'bg-yellow-500 text-white';
                                        $payment_icon = 'fa-clock';
                                        break;
                                    case 'overdue':
                                        $payment_class = 'bg-red-500 text-white';
                                        $payment_icon = 'fa-exclamation';
                                        break;
                                }
                                ?>
                                <tr class="hover:bg-gray-750 transition-colors duration-200 group">
                                    <td class="px-6 py-4">
                                        <span class="text-gray-300 font-mono">#<?php echo $rental['id']; ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class=" rounded-lg flex items-center justify-center ">
                                               
                                            </div>
                                            <div>
                                                <div class="font-semibold text-white"><?php echo htmlspecialchars($rental['room_number']); ?></div>
                                                <div class="text-sm text-gray-400"><?php echo htmlspecialchars($rental['block_name']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-white"><?php echo htmlspecialchars($rental['tenant_name']); ?></div>
                                        <div class="text-sm text-gray-400"><?php echo htmlspecialchars($rental['id_card_number']); ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-white">
                                            <div class="flex items-center text-sm">
                                                <i class="fas fa-play text-green-400 ml-1"></i>
                                                <?php echo date('Y/m/d', strtotime($rental['start_date'])); ?>
                                            </div>
                                            <div class="flex items-center text-sm mt-1">
                                                <i class="fas fa-flag-checkered text-red-400 ml-1"></i>
                                                <?php echo $rental['end_date'] ? date('Y/m/d', strtotime($rental['end_date'])) : 'نامشخص'; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-white"><?php echo number_format($rental['monthly_rent']); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-left">
                                            <span class="text-lg font-bold text-yellow-400"><?php echo number_format($rental['deposit_amount']); ?></span>
                                            <span class="text-sm text-gray-400 block">افغانی</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold <?php echo $status_class; ?>">
                                            <i class="fas <?php echo $status_icon; ?> ml-1"></i>
                                            <?php 
                                            echo $rental['rental_status'] === 'active' ? 'فعال' : 
                                                 ($rental['rental_status'] === 'expired' ? 'منقضی شده' : 'پایان یافته');
                                            ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold <?php echo $payment_class; ?>">
                                            <i class="fas <?php echo $payment_icon; ?> ml-1"></i>
                                            <?php 
                                            echo $rental['payment_status'] === 'paid' ? 'پرداخت شده' : 
                                                 ($rental['payment_status'] === 'pending' ? 'در انتظار' : 'معوقه');
                                            ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2 space-x-reverse opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button onclick="openEditModal(<?php echo $rental['id']; ?>, <?php echo $rental['room_id']; ?>, <?php echo $rental['tenant_id']; ?>, '<?php echo $rental['start_date']; ?>', '<?php echo $rental['end_date']; ?>', <?php echo $rental['monthly_rent']; ?>, <?php echo $rental['deposit_amount']; ?>, '<?php echo $rental['payment_status']; ?>')"
                                                    class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded-lg transition-all duration-300 transform hover:scale-110 tooltip"
                                                    data-tooltip="ویرایش">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <?php if ($rental['rental_status'] === 'active'): ?>
                                                <button onclick="openEndModal(<?php echo $rental['id']; ?>, <?php echo $rental['room_id']; ?>, '<?php echo htmlspecialchars($rental['tenant_name']); ?>')"
                                                        class="bg-red-600 hover:bg-red-700 text-white p-2 rounded-lg transition-all duration-300 transform hover:scale-110 tooltip"
                                                        data-tooltip="پایان قرارداد">
                                                    <i class="fas fa-sign-out-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button onclick="openPaymentModal(<?php echo $rental['id']; ?>, '<?php echo $rental['payment_status']; ?>')"
                                                    class="bg-green-600 hover:bg-green-700 text-white p-2 rounded-lg transition-all duration-300 transform hover:scale-110 tooltip"
                                                    data-tooltip="تغییر وضعیت پرداخت">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </button>
                                            
                                            <button onclick="confirmDelete(<?php echo $rental['id']; ?>, '<?php echo htmlspecialchars($rental['tenant_name']); ?>')"
                                                    class="bg-gray-600 hover:bg-gray-700 text-white p-2 rounded-lg transition-all duration-300 transform hover:scale-110 tooltip"
                                                    data-tooltip="حذف">
                                                <i class="fas fa-trash"></i>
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
    </div>

    <!-- مودال‌ها -->
    <?php include 'rental_modals.php'; ?>

    <script>
        // توابع مربوط به مودال‌ها
        function openAddModal() {
            document.getElementById('addRentalModal').classList.remove('hidden');
        }

        function openEditModal(id, roomId, tenantId, startDate, endDate, monthlyRent, depositAmount, paymentStatus) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_room_id').value = roomId;
            document.getElementById('edit_tenant_id').value = tenantId;
            document.getElementById('edit_start_date').value = startDate;
            document.getElementById('edit_end_date').value = endDate || '';
            document.getElementById('edit_monthly_rent').value = monthlyRent;
            document.getElementById('edit_deposit_amount').value = depositAmount;
            document.getElementById('edit_payment_status').value = paymentStatus;
            
            document.getElementById('editRentalModal').classList.remove('hidden');
        }

        function openEndModal(rentalId, roomId, tenantName) {
            document.getElementById('end_rental_id').value = rentalId;
            document.getElementById('end_room_id').value = roomId;
            document.getElementById('end_tenant_name').textContent = tenantName;
            
            document.getElementById('endRentalModal').classList.remove('hidden');
        }

        function openPaymentModal(rentalId, currentStatus) {
            document.getElementById('payment_rental_id').value = rentalId;
            document.getElementById('payment_status').value = currentStatus;
            
            document.getElementById('paymentModal').classList.remove('hidden');
        }

        function confirmDelete(id, tenantName) {
            if (confirm(`آیا از حذف قرارداد اجاره با کرایه نشین "${tenantName}" مطمئن هستید؟`)) {
                window.location.href = `room_rentals.php?delete=${id}`;
            }
        }

        // بستن مودال‌ها با کلیک روی پس‌زمینه
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.classList.add('hidden');
            }
        });

        // بستن مودال با کلید ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.modal-overlay').forEach(modal => {
                    modal.classList.add('hidden');
                });
            }
        });

        // ابزارک‌های راهنما
        document.addEventListener('DOMContentLoaded', function() {
            const tooltips = document.querySelectorAll('.tooltip');
            tooltips.forEach(tooltip => {
                tooltip.addEventListener('mouseenter', function() {
                    const tooltipText = this.getAttribute('data-tooltip');
                    const tooltipElement = document.createElement('div');
                    tooltipElement.className = 'fixed z-50 bg-gray-900 text-white px-3 py-2 rounded-lg text-sm shadow-2xl';
                    tooltipElement.textContent = tooltipText;
                    tooltipElement.id = 'current-tooltip';
                    document.body.appendChild(tooltipElement);
                    
                    const rect = this.getBoundingClientRect();
                    tooltipElement.style.left = rect.left + 'px';
                    tooltipElement.style.top = (rect.top - 40) + 'px';
                });
                
                tooltip.addEventListener('mouseleave', function() {
                    const tooltipElement = document.getElementById('current-tooltip');
                    if (tooltipElement) {
                        tooltipElement.remove();
                    }
                });
            });
        });
    </script>
</body>
</html>