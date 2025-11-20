<?php
require_once 'auth_check.php';
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_room'])) {
        $block_id = $_POST['block_id'];
        $room_number = $_POST['room_number'];
        $rent_price = $_POST['rent_price'];
        $is_rented = isset($_POST['is_rented']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO rooms (block_id, room_number, rent_price, is_rented) VALUES (?, ?, ?, ?)");
        $stmt->execute([$block_id, $room_number, $rent_price, $is_rented]);
        
        $_SESSION['success_message'] = "اتاق با موفقیت اضافه شد!";
        header("Location: rooms.php");
        exit();
    } elseif (isset($_POST['edit_room'])) {
        $id = $_POST['id'];
        $block_id = $_POST['block_id'];
        $room_number = $_POST['room_number'];
        $rent_price = $_POST['rent_price'];
        $is_rented = isset($_POST['is_rented']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE rooms SET block_id = ?, room_number = ?, rent_price = ?, is_rented = ? WHERE id = ?");
        $stmt->execute([$block_id, $room_number, $rent_price, $is_rented, $id]);
        
        $_SESSION['success_message'] = "اتاق با موفقیت بروزرسانی شد!";
        header("Location: rooms.php");
        exit();
    } elseif (isset($_POST['rent_room'])) {
        $room_id = $_POST['room_id'];
        $tenant_id = $_POST['tenant_id'];
        $start_date = $_POST['start_date'];
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        
        $pdo->beginTransaction();
        
        try {
            $stmt = $pdo->prepare("INSERT INTO room_rentals (room_id, tenant_id, start_date, end_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$room_id, $tenant_id, $start_date, $end_date]);
            
            $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 1 WHERE id = ?");
            $stmt->execute([$room_id]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "اتاق با موفقیت اجاره داده شد!";
            header("Location: rooms.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "خطا در اجاره اتاق: " . $e->getMessage();
            header("Location: rooms.php");
            exit();
        }
    } elseif (isset($_POST['end_rental'])) {
        $rental_id = $_POST['rental_id'];
        $room_id = $_POST['room_id'];
        $end_date = date('Y-m-d');
        
        $pdo->beginTransaction();
        
        try {
            $stmt = $pdo->prepare("UPDATE room_rentals SET end_date = ? WHERE id = ?");
            $stmt->execute([$end_date, $rental_id]);
            
            $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 0 WHERE id = ?");
            $stmt->execute([$room_id]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "اجاره با موفقیت پایان یافت!";
            header("Location: rooms.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "خطا در پایان اجاره: " . $e->getMessage();
            header("Location: rooms.php");
            exit();
        }
    }
} elseif (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    try {
        // بررسی وجود قراردادهای فعال برای این اتاق
        $check_active_rental = $pdo->prepare("
            SELECT COUNT(*) 
            FROM room_rentals 
            WHERE room_id = ? AND (end_date IS NULL OR end_date >= CURDATE())
        ");
        $check_active_rental->execute([$id]);
        $has_active_rental = $check_active_rental->fetchColumn();
        
        if ($has_active_rental > 0) {
            $_SESSION['error_message'] = "این اتاق دارای قرارداد فعال است! ابتدا قرارداد را پایان دهید سپس اتاق را حذف کنید.";
            header("Location: rooms.php");
            exit();
        }
        
        $pdo->beginTransaction();
        
        // حذف تاریخچه قراردادهای قدیمی
        $delete_rentals = $pdo->prepare("DELETE FROM room_rentals WHERE room_id = ?");
        $delete_rentals->execute([$id]);
        
        // حذف بیل‌های برق مربوطه
        $delete_bills = $pdo->prepare("DELETE FROM electricity_bills WHERE room_id = ?");
        $delete_bills->execute([$id]);
        
        // حذف اتاق
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        
        $_SESSION['success_message'] = "اتاق و تمام اطلاعات مربوطه با موفقیت حذف شد!";
        header("Location: rooms.php");
        exit();
        
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "خطا در حذف اتاق: " . $e->getMessage();
        header("Location: rooms.php");
        exit();
    }
}

$filter_conditions = [];
$params = [];

if (isset($_GET['block_id']) && !empty($_GET['block_id'])) {
    $filter_conditions[] = "r.block_id = ?";
    $params[] = $_GET['block_id'];
}

if (isset($_GET['status']) && $_GET['status'] !== '') {
    $filter_conditions[] = "r.is_rented = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $filter_conditions[] = "(r.room_number LIKE ? OR t.full_name LIKE ? OR b.block_name LIKE ?)";
    $search_term = '%' . $_GET['search'] . '%';
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query = "
    SELECT r.*, b.block_name, t.full_name as tenant_name, 
           rr.id as rental_id, rr.start_date, rr.end_date
    FROM rooms r 
    LEFT JOIN blocks b ON r.block_id = b.id 
    LEFT JOIN room_rentals rr ON r.id = rr.room_id AND (rr.end_date IS NULL OR rr.end_date >= CURDATE())
    LEFT JOIN tenants t ON rr.tenant_id = t.id
";

if (!empty($filter_conditions)) {
    $query .= " WHERE " . implode(" AND ", $filter_conditions);
}

$query .= " ORDER BY b.block_name, r.room_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

$blocks = $pdo->query("SELECT * FROM blocks ORDER BY block_name")->fetchAll(PDO::FETCH_ASSOC);
$tenants = $pdo->query("SELECT * FROM tenants ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

$total_rooms = count($rooms);
$rented_rooms = 0;
$available_rooms = 0;

foreach ($rooms as $room) {
    if ($room['is_rented']) {
        $rented_rooms++;
    } else {
        $available_rooms++;
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت اتاق‌ها - سیستم بلوک حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #45423bff;
            --primary-dark: #1d4ed8;
            --secondary: #f59e0b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1f2937;
            --light: #f8fafc;
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }
        
        .btn-primary {
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.3);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
            transition: all 0.3s ease;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.3);
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 64, 175, 0.8) 0%, rgba(37, 99, 235, 0.8) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .table-row {
            transition: all 0.2s ease;
        }
        
        .table-row:hover {
            background: rgba(210, 175, 4, 0.05);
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
            from { opacity: 0; }
            to { opacity: 1; }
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
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .badge-success {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .badge-info {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
    </style>
</head>

<body class="bg-gradient-to-br from-blue-50 to-indigo-100 dark:from-gray-900 dark:to-gray-800 text-gray-800 dark:text-gray-200 min-h-screen pr-10 pt-4 fade-in">
     

  <div class="pr-10 pt-4"> <!-- این خط فاصله از راست و بالا می‌دهد -->
        <?php include 'header.php'; ?>
    </div>


    
    <div class="container mx-auto px-4 py-6">
        <!-- پیام‌های موفقیت/خطا -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg shadow-lg animate-fade-in" role="alert">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 ml-2"></i>
                        <span><?php echo $_SESSION['success_message']; ?></span>
                    </div>
                    <button type="button" class="text-green-700 hover:text-green-900" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-lg animate-fade-in" role="alert">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 ml-2"></i>
                        <span><?php echo $_SESSION['error_message']; ?></span>
                    </div>
                    <button type="button" class="text-red-700 hover:text-red-900" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <!-- هدر صفحه -->
        <div class="mb-8 text-center">
            <h2 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent mb-2">
                <i class="fas fa-door-open ml-3"></i> مدیریت اتاق‌ها
            </h2>
            <p class="text-gray-600 dark:text-gray-400 text-lg">مدیریت و نظارت بر اتاق‌های بلوک حاجی نوروز</p>
        </div>
        
        <!-- کارت‌های آمار -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
                         text-white rounded-2xl shadow-2xl p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">کل اتاق‌ها</p>
                        <p class="text-3xl font-bold"><?php echo $total_rooms; ?></p>
                        <p class="text-blue-200 text-xs mt-1">همه اتاق‌های سیستم</p>
                    </div>
                    <div class="bg-blue-500/20 p-3 rounded-full">
                        <i class="fas fa-door-closed text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
                  text-white rounded-2xl shadow-2xl p-6 card-hover" >
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">اتاق‌های اجاره‌داده‌شده</p>
                        <p class="text-3xl font-bold"><?php echo $rented_rooms; ?></p>
                        <p class="text-green-200 text-xs mt-1"><?php echo $total_rooms > 0 ? round(($rented_rooms/$total_rooms)*100, 1) : 0; ?>% از کل</p>
                    </div>
                    <div class="bg-green-500/20 p-3 rounded-full">
                        <i class="fas fa-user-check text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
                         text-white rounded-2xl shadow-2xl p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">اتاق‌های خالی</p>
                        <p class="text-3xl font-bold"><?php echo $available_rooms; ?></p>
                        <p class="text-purple-200 text-xs mt-1"><?php echo $total_rooms > 0 ? round(($available_rooms/$total_rooms)*100, 1) : 0; ?>% از کل</p>
                    </div>
                    <div class="bg-purple-500/20 p-3 rounded-full">
                        <i class="fas fa-home text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- بخش فیلتر و جستجو -->
        <div class="glass-effect rounded-2xl shadow-2xl overflow-hidden mb-8 card-hover">
            <div class="bg-gradient-to-r from-blue-600 to-orange-500 px-6 py-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <h4 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-list ml-2"></i> لیست اتاق‌ها
                    </h4>
                    <button class="btn-primary text-white font-medium py-3 px-6 rounded-xl transition-all duration-300 flex items-center pulse mt-2 md:mt-0" 
                            onclick="openModal('addRoomModal')">
                        <i class="fas fa-plus ml-2"></i> افزودن اتاق جدید
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <div class="bg-white/80 rounded-2xl p-6 mb-6 shadow-lg">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="relative">
                            <i class="fas fa-search absolute left-3 top-3 text-black "></i>
                            <input type="text" class="w-full pr-3 pl-10 py-3 border-0 rounded-xl bg-gray-600 focus:ring-2 focus:ring-red-500 shadow-sm" 
                                   name="search" placeholder="جستجو در اتاق‌ها..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        </div>
                        
                        <select class="w-full py-3 px-4 border-0 rounded-xl bg-gray-600 focus:ring-2 focus:ring-blue-500 shadow-sm" name="block_id">
                            <option value="">همه بلوک‌ها</option>
                            <?php foreach ($blocks as $block): ?>
                            <option value="<?php echo $block['id']; ?>" <?php echo (isset($_GET['block_id']) && $_GET['block_id'] == $block['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($block['block_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select class="w-full py-3 px-4 border-0 rounded-xl bg-gray-600 focus:ring-2 focus:ring-blue-500 shadow-sm" name="status">
                            <option value="">همه وضعیت‌ها</option>
                            <option value="1" <?php echo (isset($_GET['status']) && $_GET['status'] == '1') ? 'selected' : ''; ?>>اجاره داده شده</option>
                            <option value="0" <?php echo (isset($_GET['status']) && $_GET['status'] == '0') ? 'selected' : ''; ?>>خالی</option>
                        </select>
                        
                        <div class="flex space-x-2 space-x-reverse">
                            <button type="submit" class="btn-primary text-white font-medium py-3 px-6 rounded-xl transition-all duration-300 flex-1 flex items-center justify-center">
                                <i class="fas fa-filter ml-2"></i> اعمال فیلتر
                            </button>
                            <?php if (isset($_GET['search']) || isset($_GET['block_id']) || isset($_GET['status'])): ?>
                            <a href="rooms.php" class="bg-gray-500 hover:bg-gray-600 text-white font-medium py-3 px-4 rounded-xl transition-all duration-300 flex items-center justify-center">
                                <i class="fas fa-times"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- جدول اتاق‌ها -->
                <div class="overflow-x-auto rounded-2xl shadow-lg">
                    <table class="w-full table-auto">
                        <thead class="bg-gradient-to-r from-blue-600 to-red-500 text-white">
                            <tr>
                                <th class="px-6 py-4 text-right font-semibold text-sm">#</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">بلوک</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">شماره اتاق</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">مبلغ اجاره</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">وضعیت</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">کرایه نشین</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">دوره اجاره</th>
                                <th class="px-6 py-4 text-right font-semibold text-sm">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class=" bg-cyan-500/10
                             divide-y divide-gray-200">
                            <?php if (empty($rooms)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center">
                                            <i class="fas fa-door-open text-6xl text-gray-300 mb-4"></i>
                                            <p class="text-xl font-medium text-gray-400">اتاقی یافت نشد</p>
                                            <p class="text-gray-500 mt-2">می‌توانید یک اتاق جدید اضافه کنید</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rooms as $index => $room): ?>
                                <tr class="table-row">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo $index + 1; ?></td>
                                    <td class="px-6 py-4 text-sm text-white font-medium"><?php echo htmlspecialchars($room['block_name']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="text-sm font-medium text-white  px-3 py-1 rounded-lg"><?php echo htmlspecialchars($room['room_number']); ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-bold text-gray-900">
                                        <span class="bg-green-50 text-green-700 px-3 py-1 rounded-lg">
                                            <?php echo number_format($room['rent_price'], 2); ?> افغانی
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="badge <?php echo $room['is_rented'] ? 'badge-danger' : 'badge-success'; ?>">
                                            <i class="fas <?php echo $room['is_rented'] ? 'fa-user-check' : 'fa-home'; ?> ml-1"></i>
                                            <?php echo $room['is_rented'] ? 'اجاره داده شده' : 'خالی'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($room['is_rented'] && !empty($room['tenant_name'])): ?>
                                            <span class="badge badge-info">
                                                <i class="fas fa-user ml-1"></i> <?php echo htmlspecialchars($room['tenant_name']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">---</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <?php if ($room['is_rented'] && !empty($room['start_date'])): ?>
                                            <div class="flex flex-col space-y-1">
                                                <span class="text-green-600 font-medium">
                                                    <?php echo date('Y/m/d', strtotime($room['start_date'])); ?>
                                                </span>
                                                <?php if (!empty($room['end_date'])): ?>
                                                    <span class="text-red-600">
                                                        - <?php echo date('Y/m/d', strtotime($room['end_date'])); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning text-xs">
                                                        <i class="fas fa-infinity ml-1"></i> جاری
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">---</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <button class="btn-warning text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center"
                                                    onclick="openEditModal(<?php echo $room['id']; ?>, <?php echo $room['block_id']; ?>, '<?php echo $room['room_number']; ?>', <?php echo $room['rent_price']; ?>, <?php echo $room['is_rented']; ?>)">
                                                <i class="fas fa-edit ml-1"></i> ویرایش
                                            </button>
                                            
                                            <button class="btn-danger text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center"
                                                    onclick="confirmDelete(<?php echo $room['id']; ?>)">
                                                <i class="fas fa-trash-alt ml-1"></i> حذف
                                            </button>
                                            
                                            <?php if ($room['is_rented']): ?>
                                                <button class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center"
                                                        onclick="openEndRentalModal(<?php echo $room['rental_id']; ?>, <?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['tenant_name'] ?? 'ناشناخته'); ?>')">
                                                    <i class="fas fa-sign-out-alt ml-1"></i> پایان اجاره
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-success text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center"
                                                        onclick="openRentModal(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_number']); ?>', '<?php echo htmlspecialchars($room['block_name']); ?>')">
                                                    <i class="fas fa-user-plus ml-1"></i> اجاره دادن
                                                </button>
                                            <?php endif; ?>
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

    <!-- مودال اضافه کردن اتاق -->
    <div id="addRoomModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center text-black p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-plus ml-2"></i> اضافه کردن اتاق جدید
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('addRoomModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <div class="space-y-4">
                    <div>
                        <label for="block_id" class="block text-sm font-medium text-gray-700 mb-2">انتخاب بلوک</label>
                        <select class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                id="block_id" name="block_id" required>
                            <option value="">انتخاب بلوک</option>
                            <?php foreach ($blocks as $block): ?>
                            <option value="<?php echo $block['id']; ?>">
                                <?php echo htmlspecialchars($block['block_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="room_number" class="block text-sm font-medium text-gray-700 mb-2">شماره اتاق</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               id="room_number" name="room_number" required>
                    </div>
                    
                    <div>
                        <label for="rent_price" class="block text-sm font-medium text-gray-700 mb-2">مبلغ اجاره (افغانی)</label>
                        <input type="number" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               id="rent_price" name="rent_price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="is_rented" name="is_rented" 
                               class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500">
                        <label for="is_rented" class="mr-2 text-sm font-medium text-gray-700">اجاره داده شده</label>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('addRoomModal')">انصراف</button>
                    <button type="submit" name="add_room" class="btn-primary text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        ذخیره اتاق
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- مودال ویرایش اتاق -->
    <div id="editRoomModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="bg-gradient-to-r from-yellow-500 to-yellow-400 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-edit ml-2"></i> ویرایش اتاق
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('editRoomModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" id="edit_id" name="id">
                <div class="space-y-4">
                    <div>
                        <label for="edit_block_id" class="block text-sm font-medium text-gray-700 mb-2">انتخاب بلوک</label>
                        <select class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                                id="edit_block_id" name="block_id" required>
                            <option value="">انتخاب بلوک</option>
                            <?php foreach ($blocks as $block): ?>
                            <option value="<?php echo $block['id']; ?>">
                                <?php echo htmlspecialchars($block['block_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="edit_room_number" class="block text-sm font-medium text-gray-700 mb-2">شماره اتاق</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                               id="edit_room_number" name="room_number" required>
                    </div>
                    
                    <div>
                        <label for="edit_rent_price" class="block text-sm font-medium text-gray-700 mb-2">مبلغ اجاره (افغانی)</label>
                        <input type="number" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                               id="edit_rent_price" name="rent_price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="edit_is_rented" name="is_rented" 
                               class="w-4 h-4 text-yellow-600 bg-gray-100 border-gray-300 rounded focus:ring-yellow-500">
                        <label for="edit_is_rented" class="mr-2 text-sm font-medium text-gray-700">اجاره داده شده</label>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('editRoomModal')">انصراف</button>
                    <button type="submit" name="edit_room" class="btn-warning text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        بروزرسانی اتاق
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- مودال اجاره دادن اتاق -->
    <div id="rentRoomModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="bg-gradient-to-r from-green-600 to-green-500 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-user-plus ml-2"></i> اجاره دادن اتاق
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('rentRoomModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="room_id" id="rent_room_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">جزئیات اتاق</label>
                        <div class="bg-gray-100 px-3 py-3 rounded-xl border">
                            <strong id="rent_room_details" class="text-gray-900"></strong>
                        </div>
                    </div>
                    
                    <div>
                        <label for="tenant_id" class="block text-sm font-medium text-gray-700 mb-2">انتخاب کرایه نشین</label>
                        <select class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500" 
                                id="tenant_id" name="tenant_id" required>
                            <option value="">انتخاب کرایه نشین</option>
                            <?php foreach ($tenants as $tenant): ?>
                            <option value="<?php echo $tenant['id']; ?>">
                                <?php echo htmlspecialchars($tenant['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">تاریخ شروع</label>
                            <input type="date" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500" 
                                   id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div>
                            <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">تاریخ پایان (اختیاری)</label>
                            <input type="date" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500" 
                                   id="end_date" name="end_date">
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('rentRoomModal')">انصراف</button>
                    <button type="submit" name="rent_room" class="btn-success text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        اجاره دادن
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- مودال پایان اجاره -->
    <div id="endRentalModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md">
            <div class="bg-gradient-to-r from-red-600 to-red-500 px-6 py-4 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-sign-out-alt ml-2"></i> پایان اجاره
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('endRentalModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="rental_id" id="end_rental_id">
                <input type="hidden" name="room_id" id="end_room_id">
                <div class="space-y-4">
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-500 ml-2"></i>
                            <span class="text-red-700 font-medium">تأیید پایان اجاره</span>
                        </div>
                        <p class="text-red-600 text-sm mt-2">آیا از پایان دادن به اجاره این اتاق مطمئن هستید؟</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">مستأجر فعلی</label>
                        <div class="bg-gray-100 px-3 py-3 rounded-xl border">
                            <strong id="end_tenant_name" class="text-gray-900"></strong>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">تاریخ پایان</label>
                        <div class="bg-gray-100 px-3 py-3 rounded-xl border">
                            <strong class="text-gray-900"><?php echo date('Y/m/d'); ?></strong>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('endRentalModal')">انصراف</button>
                    <button type="submit" name="end_rental" class="btn-danger text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        تأیید پایان اجاره
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // توابع مدیریت مودال‌ها
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function confirmDelete(roomId) {
    if (confirm('⚠️ آیا از حذف این اتاق مطمئن هستید؟\n\nتوجه: تمام تاریخچه قراردادها و بیل‌های مربوط به این اتاق نیز حذف خواهند شد.\nاین عمل غیرقابل بازگشت است!')) {
        window.location.href = 'rooms.php?delete=' + roomId;
    }
}
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        
        function openEditModal(id, blockId, roomNumber, rentPrice, isRented) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_block_id').value = blockId;
            document.getElementById('edit_room_number').value = roomNumber;
            document.getElementById('edit_rent_price').value = rentPrice;
            document.getElementById('edit_is_rented').checked = isRented === 1;
            openModal('editRoomModal');
        }
        
        function openRentModal(roomId, roomNumber, blockName) {
            document.getElementById('rent_room_id').value = roomId;
            document.getElementById('rent_room_details').textContent = blockName + ' - اتاق ' + roomNumber;
            document.getElementById('start_date').min = new Date().toISOString().split('T')[0];
            openModal('rentRoomModal');
        }
        
        function openEndRentalModal(rentalId, roomId, tenantName) {
            document.getElementById('end_rental_id').value = rentalId;
            document.getElementById('end_room_id').value = roomId;
            document.getElementById('end_tenant_name').textContent = tenantName;
            openModal('endRentalModal');
        }
        
        function confirmDelete(roomId) {
            if (confirm('آیا از حذف این اتاق مطمئن هستید؟ این عمل غیرقابل بازگشت است!')) {
                window.location.href = 'rooms.php?delete=' + roomId;
            }
        }
        
        // بستن مودال با کلیک خارج از آن
        document.addEventListener('click', function(event) {
            const modals = ['addRoomModal', 'editRoomModal', 'rentRoomModal', 'endRentalModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    closeModal(modalId);
                }
            });
        });
        
        
        // بستن مودال با کلید ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = ['addRoomModal', 'editRoomModal', 'rentRoomModal', 'endRentalModal'];
                modals.forEach(modalId => {
                    if (!document.getElementById(modalId).classList.contains('hidden')) {
                        closeModal(modalId);
                    }
                });
            }
        });
        
        // حذف خودکار پیام‌ها بعد از 5 ثانیه
        setTimeout(() => {
            const alerts = document.querySelectorAll('[role="alert"]');
            alerts.forEach(alert => alert.remove());
        }, 5000);
    </script>
</body>
</html>