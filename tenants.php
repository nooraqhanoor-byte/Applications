<?php
require_once 'auth_check.php';
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// تنظیمات آپلود فایل
$upload_dir = "uploads/tenants/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
$max_size = 2 * 1024 * 1024; // 2MB

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_tenant'])) {
        $full_name = $_POST['full_name'];
        $phone = $_POST['phone'];
        $id_card_number = $_POST['id_card_number'];
        $profile_photo = null;

        // پردازش آپلود عکس پروفایل
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types)) {
                if ($file['size'] <= $max_size) {
                    $filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $profile_photo = $filename;
                    } else {
                        $_SESSION['error_message'] = "خطا در آپلود فایل!";
                        header("Location: tenants.php");
                        exit();
                    }
                } else {
                    $_SESSION['error_message'] = "حجم فایل باید کمتر از 2MB باشد!";
                    header("Location: tenants.php");
                    exit();
                }
            } else {
                $_SESSION['error_message'] = "فقط فایل‌های JPG, JPEG, PNG و GIF مجاز هستند!";
                header("Location: tenants.php");
                exit();
            }
        }

        $stmt = $pdo->prepare("INSERT INTO tenants (full_name, phone, id_card_number, profile_photo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$full_name, $phone, $id_card_number, $profile_photo]);
        
        $_SESSION['success_message'] = "کرایه‌نشین با موفقیت اضافه شد!";
        header("Location: tenants.php");
        exit();
        
    } elseif (isset($_POST['edit_tenant'])) {
        $id = $_POST['id'];
        $full_name = $_POST['full_name'];
        $phone = $_POST['phone'];
        $id_card_number = $_POST['id_card_number'];
        $profile_photo = $_POST['current_photo'] ?? null;

        // پردازش آپلود عکس پروفایل جدید
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_types)) {
                if ($file['size'] <= $max_size) {
                    // حذف عکس قبلی اگر وجود دارد
                    if ($profile_photo && file_exists($upload_dir . $profile_photo)) {
                        unlink($upload_dir . $profile_photo);
                    }
                    
                    $filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $profile_photo = $filename;
                    } else {
                        $_SESSION['error_message'] = "خطا در آپلود فایل!";
                        header("Location: tenants.php");
                        exit();
                    }
                } else {
                    $_SESSION['error_message'] = "حجم فایل باید کمتر از 2MB باشد!";
                    header("Location: tenants.php");
                    exit();
                }
            } else {
                $_SESSION['error_message'] = "فقط فایل‌های JPG, JPEG, PNG و GIF مجاز هستند!";
                header("Location: tenants.php");
                exit();
            }
        }

        $stmt = $pdo->prepare("UPDATE tenants SET full_name = ?, phone = ?, id_card_number = ?, profile_photo = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $id_card_number, $profile_photo, $id]);
        
        $_SESSION['success_message'] = "کرایه‌نشین با موفقیت بروزرسانی شد!";
        header("Location: tenants.php");
        exit();
    }
} elseif (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    try {
        $pdo->beginTransaction();
        
        // دریافت اطلاعات کرایه‌نشین برای حذف عکس
        $stmt = $pdo->prepare("SELECT profile_photo FROM tenants WHERE id = ?");
        $stmt->execute([$id]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // حذف عکس پروفایل اگر وجود دارد
        if ($tenant && $tenant['profile_photo'] && file_exists($upload_dir . $tenant['profile_photo'])) {
            unlink($upload_dir . $tenant['profile_photo']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM room_rentals WHERE tenant_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("DELETE FROM tenants WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        
        $_SESSION['success_message'] = "کرایه‌نشین و تمام اطلاعات مربوطه با موفقیت حذف شد!";
        header("Location: tenants.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "خطا در حذف کرایه‌نشین: " . $e->getMessage();
        header("Location: tenants.php");
        exit();
    }
}

// جستجو و فیلتر
$search_conditions = ["1=1"];
$params = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = '%' . $_GET['search'] . '%';
    $search_conditions[] = "(t.full_name LIKE ? OR t.phone LIKE ? OR t.id_card_number LIKE ?)";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$query = "SELECT t.*, 
                 COUNT(CASE WHEN rr.end_date IS NULL OR rr.end_date >= CURDATE() THEN 1 END) as active_rental_count,
                 GROUP_CONCAT(DISTINCT CASE WHEN rr.end_date IS NULL OR rr.end_date >= CURDATE() THEN r.room_number END SEPARATOR ', ') as current_rooms,
                 GROUP_CONCAT(DISTINCT CASE WHEN rr.end_date IS NULL OR rr.end_date >= CURDATE() THEN b.block_name END SEPARATOR ', ') as current_blocks
          FROM tenants t
          LEFT JOIN room_rentals rr ON t.id = rr.tenant_id
          LEFT JOIN rooms r ON rr.room_id = r.id
          LEFT JOIN blocks b ON r.block_id = b.id";

if (!empty($search_conditions)) {
    $query .= " WHERE " . implode(" AND ", $search_conditions);
}

$query .= " GROUP BY t.id ORDER BY t.full_name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_tenants = count($tenants);
$active_tenants = 0;
$inactive_tenants = 0;

foreach ($tenants as $tenant) {
    if ($tenant['active_rental_count'] > 0) {
        $active_tenants++;
    } else {
        $inactive_tenants++;
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت کرایه‌نشین‌ها - سیستم بلاک حاجی نوروز</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        :root {
            --primary: #3b82f6;
            --primary-dark: #1d4ed8;
            --secondary: #f59e0b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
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
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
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
        
        .photo-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        
        .photo-preview:hover {
            border-color: var(--primary);
            transform: scale(1.05);
        }
        
        .file-upload {
            border: 2px dashed #d1d5db;
            border-radius: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .file-upload:hover {
            border-color: var(--primary);
            background: rgba(59, 130, 246, 0.05);
        }
        
        .file-upload.dragover {
            border-color: var(--primary);
            background: rgba(59, 130, 246, 0.1);
        }
    </style>
</head>

<body class="pr-10 pt-4">
  <div class="pr-10 pt-4"> <!-- این خط فاصله از راست و بالا می‌دهد -->
        <?php include 'header.php'; ?>
    </div>
    
    <div class="container mx-auto px-4 py-6">
        <!-- پیام‌های موفقیت/خطا -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg shadow-lg" role="alert">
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
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-lg" role="alert">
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
                <i class="fas fa-users ml-3"></i> مدیریت کرایه‌نشین‌ها
            </h2>
            <p class="text-gray-600 text-lg">مدیریت و نظارت بر کرایه‌نشین‌های بلوک حاجی نوروز</p>
        </div>
        
        <!-- کارت‌های آمار -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
                text-white rounded-2xl shadow-2xl p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">کل کرایه‌نشین‌ها</p>
                        <p class="text-3xl font-bold"><?php echo $total_tenants; ?></p>
                        <p class="text-blue-200 text-xs mt-1">همه کرایه‌نشین‌های سیستم</p>
                    </div>
                    <div class="bg-blue-500/20 p-3 rounded-full">
                        <i class="fas fa-users text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
               text-white rounded-2xl shadow-2xl p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">کرایه‌نشین فعال</p>
                        <p class="text-3xl font-bold"><?php echo $active_tenants; ?></p>
                        <p class="text-green-200 text-xs mt-1"><?php echo $total_tenants > 0 ? round(($active_tenants/$total_tenants)*100, 1) : 0; ?>% از کل</p>
                    </div>
                    <div class="bg-green-500/20 p-3 rounded-full">
                        <i class="fas fa-home text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-t from-orange-600 to-gray-800
 text-white rounded-2xl shadow-2xl p-6 card-hover">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">کرایه‌نشین غیرفعال</p>
                        <p class="text-3xl font-bold"><?php echo $inactive_tenants; ?></p>
                        <p class="text-purple-200 text-xs mt-1"><?php echo $total_tenants > 0 ? round(($inactive_tenants/$total_tenants)*100, 1) : 0; ?>% از کل</p>
                    </div>
                    <div class="bg-purple-500/20 p-3 rounded-full">
                        <i class="fas fa-user-times text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- بخش فیلتر و جستجو -->
        <div class="glass-effect rounded-2xl shadow-2xl overflow-hidden mb-8 card-hover">
            <div class="bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <h4 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-list ml-2"></i> لیست کرایه‌نشین‌ها
                    </h4>
                    <button class="btn-primary text-white font-medium py-3 px-6 rounded-xl transition-all duration-300 flex items-center pulse mt-2 md:mt-0" 
                            onclick="openModal('addTenantModal')">
                        <i class="fas fa-plus ml-2"></i> افزودن کرایه‌نشین جدید
                    </button>
                </div>
            </div>
            
            <div class="p-6 text-black">
                <div class="bg-white rounded-2xl p-6 mb-6 shadow-lg">
                    <form method="GET" class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1 relative">
                            <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                            <input type="text" class="w-full pr-10 pl-3 py-3 border-0 rounded-xl focus:ring-2 focus:ring-blue-500 shadow-sm" 
                                   name="search" placeholder="جستجو بر اساس نام، تلفن یا تذکره..." 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        </div>
                        <button type="submit" class="btn-primary text-white font-medium py-3 px-6 rounded-xl transition-all duration-300 flex items-center justify-center">
                            <i class="fas fa-search ml-2"></i> جستجو
                        </button>
                    </form>
                </div>
                
                <?php if (empty($tenants)): ?>
                    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-12 text-center">
                        <i class="fas fa-users text-6xl text-blue-400 mb-4"></i>
                        <h4 class="text-2xl font-semibold text-blue-800 mb-2">هیچ کرایه‌نشین یافت نشد</h4>
                        <p class="text-blue-600 text-lg">اولین کرایه‌نشین را با استفاده از دکمه بالا اضافه کنید.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($tenants as $tenant): ?>
                        <?php 
                        $is_active = $tenant['active_rental_count'] > 0;
                        $current_rooms = !empty($tenant['current_rooms']) ? $tenant['current_rooms'] : null;
                        $current_blocks = !empty($tenant['current_blocks']) ? $tenant['current_blocks'] : null;
                        $profile_photo = $tenant['profile_photo'] ? 'uploads/tenants/' . $tenant['profile_photo'] : null;
                        ?>
                        <div class="bg-white border border-gray-200 rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 overflow-hidden card-hover">
                            <div class="p-6 text-center">
                                <!-- عکس پروفایل -->
                                <div class="relative inline-block mb-4">
                                    <?php if ($profile_photo && file_exists($profile_photo)): ?>
                                        <img src="<?php echo $profile_photo; ?>" 
                                             alt="<?php echo htmlspecialchars($tenant['full_name']); ?>" 
                                             class="photo-preview">
                                    <?php else: ?>
                                        <div class="photo-preview bg-gradient-to-r from-blue-500 to-purple-600 text-white flex items-center justify-center text-2xl font-bold">
                                            <?php echo mb_substr($tenant['full_name'], 0, 1, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($is_active): ?>
                                        <span class="absolute bottom-0 right-0 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                                    <?php endif; ?>
                                </div>
                                
                                <h5 class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($tenant['full_name']); ?></h5>
                                
                                <div class="mb-4">
                                    <span class="badge <?php echo $is_active ? 'badge-success' : 'badge-danger'; ?>">
                                        <i class="fas <?php echo $is_active ? 'fa-home' : 'fa-user-times'; ?> ml-1"></i>
                                        <?php echo $is_active ? 'فعال' : 'غیرفعال'; ?>
                                        <?php if ($is_active): ?>
                                            <span class="mr-1">(<?php echo $tenant['active_rental_count']; ?> اتاق)</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div class="space-y-3 text-sm text-gray-600 mb-4">
                                    <div class="flex items-center justify-center">
                                        <i class="fas fa-id-card ml-2 text-blue-500"></i>
                                        <span class="font-medium"><?php echo htmlspecialchars($tenant['id_card_number']); ?></span>
                                    </div>
                                    
                                    <div class="flex items-center justify-center">
                                        <i class="fas fa-phone ml-2 text-green-500"></i>
                                        <span class="font-medium"><?php echo htmlspecialchars($tenant['phone']); ?></span>
                                    </div>
                                    
                                    <?php if ($is_active && $current_rooms): ?>
                                    <div class="flex items-center justify-center text-sm bg-blue-50 rounded-xl p-3">
                                        <i class="fas fa-door-open ml-2 text-blue-600"></i>
                                        <span class="text-blue-700 font-medium">
                                            در حال اجاره: <?php echo htmlspecialchars($current_rooms); ?>
                                            <?php if ($current_blocks): ?>
                                            (<?php echo htmlspecialchars($current_blocks); ?>)
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex flex-wrap gap-2 justify-center">
                                    <button class="btn-warning text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center edit-tenant-btn"
                                            data-id="<?= htmlspecialchars($tenant['id'], ENT_QUOTES) ?>"
                                            data-full-name="<?= htmlspecialchars($tenant['full_name'], ENT_QUOTES) ?>"
                                            data-phone="<?= htmlspecialchars($tenant['phone'], ENT_QUOTES) ?>"
                                            data-id-card-number="<?= htmlspecialchars($tenant['id_card_number'], ENT_QUOTES) ?>"
                                            data-profile-photo="<?= htmlspecialchars($tenant['profile_photo'] ?? '', ENT_QUOTES) ?>">
                                        <i class="fas fa-edit ml-1"></i> ویرایش
                                    </button>
                                    
                                    <button class="btn-danger text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center"
                                            onclick="confirmDelete(<?php echo $tenant['id']; ?>, '<?php echo htmlspecialchars($tenant['full_name']); ?>', <?php echo $is_active ? 'true' : 'false'; ?>)">
                                        <i class="fas fa-trash-alt ml-1"></i> حذف
                                    </button>
                                    
                                    <?php if ($is_active): ?>
                                        <a href="rooms.php?filter_tenant=<?php echo $tenant['id']; ?>" 
                                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl text-sm transition-all duration-300 flex items-center">
                                            <i class="fas fa-door-open ml-1"></i> اتاق‌ها
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- مودال اضافه کردن کرایه‌نشین -->
    <div id="addTenantModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-4 rounded-t-2xl sticky top-0">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-plus ml-2"></i> افزودن کرایه‌نشین جدید
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('addTenantModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-black">
                    <!-- آپلود عکس پروفایل -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-4 text-center">عکس پروفایل</label>
                        <div class="flex flex-col items-center space-y-4">
                            <div class="file-upload p-8 text-center cursor-pointer w-full max-w-xs" 
                                 onclick="document.getElementById('profile_photo').click()"
                                 ondrop="handleDrop(event)"
                                 ondragover="handleDragOver(event)"
                                 ondragleave="handleDragLeave(event)">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-600 mb-2">عکس را اینجا رها کنید یا کلیک کنید</p>
                                <p class="text-gray-500 text-sm">فرمت‌های مجاز: JPG, JPEG, PNG, GIF (حداکثر 2MB)</p>
                                <input type="file" id="profile_photo" name="profile_photo" 
                                       class="hidden" accept=".jpg,.jpeg,.png,.gif" onchange="previewImage(this, 'addPreview')">
                            </div>
                            <div id="addPreview" class="photo-preview bg-gray-100 flex items-center justify-center text-gray-400">
                                <i class="fas fa-user text-2xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-black">
                        <label for="full_name" class="block text-sm font-medium text-black mb-2">نام کامل *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               id="full_name" name="full_name" required>
                    </div>
                    
                    <div>
                        <label for="phone" class="block text-sm font-medium text-black mb-2">شماره تلفن *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               id="phone" name="phone" required>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label for="id_card_number" class="block text-sm font-medium text-black mb-2">تذکره *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               id="id_card_number" name="id_card_number" required>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-black hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('addTenantModal')">انصراف</button>
                    <button type="submit" name="add_tenant" class="btn-primary text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        ذخیره کرایه‌نشین
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- مودال ویرایش کرایه‌نشین -->
    <div id="editTenantModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="bg-gradient-to-r from-yellow-500 to-yellow-400 px-6 py-4 rounded-t-2xl sticky top-0">
                <div class="flex items-center justify-between">
                    <h5 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-edit ml-2"></i> ویرایش کرایه‌نشین
                    </h5>
                    <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('editTenantModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data" class="p-6">
                <input type="hidden" id="edit_id" name="id">
                <input type="hidden" id="edit_current_photo" name="current_photo">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- آپلود عکس پروفایل -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-4 text-center">عکس پروفایل</label>
                        <div class="flex flex-col items-center space-y-4">
                            <div class="file-upload p-8 text-center cursor-pointer w-full max-w-xs" 
                                 onclick="document.getElementById('edit_profile_photo').click()"
                                 ondrop="handleDrop(event, 'edit')"
                                 ondragover="handleDragOver(event)"
                                 ondragleave="handleDragLeave(event)">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-600 mb-2">عکس را اینجا رها کنید یا کلیک کنید</p>
                                <p class="text-gray-500 text-sm">فرمت‌های مجاز: JPG, JPEG, PNG, GIF (حداکثر 2MB)</p>
                                <input type="file" id="edit_profile_photo" name="profile_photo" 
                                       class="hidden" accept=".jpg,.jpeg,.png,.gif" onchange="previewImage(this, 'editPreview')">
                            </div>
                            <div id="editPreview" class="photo-preview bg-gray-100 flex items-center justify-center text-gray-400">
                                <i class="fas fa-user text-2xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <label for="edit_full_name" class="block text-sm font-medium text-gray-700 mb-2">نام کامل *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                               id="edit_full_name" name="full_name" required>
                    </div>
                    
                    <div>
                        <label for="edit_phone" class="block text-sm font-medium text-gray-700 mb-2">شماره تلفن *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                               id="edit_phone" name="phone" required>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label for="edit_id_card_number" class="block text-sm font-medium text-gray-700 mb-2">تذکره *</label>
                        <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500" 
                               id="edit_id_card_number" name="id_card_number" required>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 space-x-reverse mt-6">
                    <button type="button" class="px-6 py-3 border border-gray-300 rounded-xl text-gray-700 hover:bg-gray-50 transition-colors duration-300"
                            onclick="closeModal('editTenantModal')">انصراف</button>
                    <button type="submit" name="edit_tenant" class="btn-warning text-white px-6 py-3 rounded-xl transition-colors duration-300">
                        بروزرسانی کرایه‌نشین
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
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        
        // ویرایش کرایه‌نشین
        document.querySelectorAll('.edit-tenant-btn').forEach(button => {
            button.addEventListener('click', function() {
                const tenantData = {
                    id: this.dataset.id,
                    full_name: this.dataset.fullName,
                    phone: this.dataset.phone,
                    id_card_number: this.dataset.idCardNumber,
                    profile_photo: this.dataset.profilePhoto
                };
                
                document.getElementById('edit_id').value = tenantData.id;
                document.getElementById('edit_full_name').value = tenantData.full_name;
                document.getElementById('edit_phone').value = tenantData.phone;
                document.getElementById('edit_id_card_number').value = tenantData.id_card_number;
                document.getElementById('edit_current_photo').value = tenantData.profile_photo;
                
                // نمایش عکس فعلی
                const preview = document.getElementById('editPreview');
                if (tenantData.profile_photo) {
                    preview.innerHTML = `<img src="uploads/tenants/${tenantData.profile_photo}" alt="پروفایل" class="photo-preview">`;
                } else {
                    preview.innerHTML = '<i class="fas fa-user text-2xl text-gray-400"></i>';
                    preview.className = 'photo-preview bg-gray-100 flex items-center justify-center text-gray-400';
                }
                
                openModal('editTenantModal');
            });
        });
        
        // تأیید حذف
        function confirmDelete(tenantId, tenantName, hasActiveRentals) {
            let message = `آیا از حذف کرایه‌نشین "${tenantName}" مطمئن هستید؟`;
            
            if (hasActiveRentals) {
                message += '\n\n⚠️ توجه: این کرایه‌نشین دارای قرارداد فعال است! با حذف، تمام تاریخچه اجاره‌ها نیز حذف خواهد شد.';
            } else {
                message += '\n\nتوجه: تمام تاریخچه اجاره‌های مربوط به این کرایه‌نشین نیز حذف خواهد شد.';
            }
            
            if (confirm(message)) {
                window.location.href = `tenants.php?delete=${tenantId}`;
            }
        }
        
        // پیش‌نمایش عکس
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="پیش‌نمایش" class="photo-preview">`;
                }
                reader.readAsDataURL(file);
            }
        }
        
        // مدیریت Drag & Drop
        function handleDragOver(e) {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.add('dragover');
        }
        
        function handleDragLeave(e) {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.remove('dragover');
        }
        
        function handleDrop(e, type = 'add') {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const fileInput = type === 'edit' ? 
                    document.getElementById('edit_profile_photo') : 
                    document.getElementById('profile_photo');
                
                fileInput.files = files;
                previewImage(fileInput, type === 'edit' ? 'editPreview' : 'addPreview');
            }
        }
        
        // بستن مودال با کلیک خارج از آن
        document.addEventListener('click', function(event) {
            const modals = ['addTenantModal', 'editTenantModal'];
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
                const modals = ['addTenantModal', 'editTenantModal'];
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