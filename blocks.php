<?php
require_once 'auth_check.php';
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);








if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_block'])) {
        $block_name = trim($_POST['block_name']);
        $admin_id = !empty($_POST['admin_id']) ? (int)$_POST['admin_id'] : NULL;
        
        if (empty($block_name)) {
            $_SESSION['error_message'] = "اسم بلاک الزامی است.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO blocks (block_name, admin_id) VALUES (?, ?)");
                $result = $stmt->execute([$block_name, $admin_id]);
                
                if ($result) {
                    $_SESSION['success_message'] = "بلاک جدید با موفقیت اضافه شد!";
                } else {
                    $_SESSION['error_message'] = "خطا در افزودن بلاک!";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $_SESSION['error_message'] = "بلاک با این نام قبلاً وجود دارد!";
                } else {
                    $_SESSION['error_message'] = "خطای دیتابیس: " . $e->getMessage();
                }
            }
        }
        header("Location: blocks.php");
        exit();
        
    } elseif (isset($_POST['edit_block'])) {
        $id = (int)$_POST['id'];
        $block_name = trim($_POST['block_name']);
        $admin_id = !empty($_POST['admin_id']) ? (int)$_POST['admin_id'] : NULL;
        
        if (empty($block_name)) {
            $_SESSION['error_message'] = "اسم بلاک الزامی است.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE blocks SET block_name = ?, admin_id = ? WHERE id = ?");
                $result = $stmt->execute([$block_name, $admin_id, $id]);
                
                if ($result) {
                    $_SESSION['success_message'] = "بلاک با موفقیت ویرایش شد!";
                } else {
                    $_SESSION['error_message'] = "خطا در ویرایش بلاک!";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $_SESSION['error_message'] = "بلاک با این نام قبلاً وجود دارد!";
                } else {
                    $_SESSION['error_message'] = "خطای دیتابیس: " . $e->getMessage();
                }
            }
        }
        header("Location: blocks.php");
        exit();
    }
} elseif (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    try {
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE block_id = ?");
        $check_stmt->execute([$id]);
        $has_rooms = $check_stmt->fetchColumn();
        
        if ($has_rooms > 0) {
            $_SESSION['error_message'] = "این بلاک دارای اتاق است و قابل حذف نمی‌باشد!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM blocks WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result && $stmt->rowCount() > 0) {
                $_SESSION['success_message'] = "بلاک با موفقیت حذف شد!";
            } else {
                $_SESSION['error_message'] = "بلاک مورد نظر یافت نشد!";
            }
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "خطا در حذف بلاک: " . $e->getMessage();
    }
    
    header("Location: blocks.php");
    exit();
}

try {
    $blocks = $pdo->query("
        SELECT blocks.*, admins.full_name as admin_name 
        FROM blocks 
        LEFT JOIN admins ON blocks.admin_id = admins.id
        ORDER BY blocks.id
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $admins = $pdo->query("SELECT * FROM admins ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "خطا در دریافت داده‌ها: " . $e->getMessage();
    $blocks = [];
    $admins = [];
}

$theme = $_COOKIE['theme'] ?? 'light';










?>

<!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدیریت بلاک ها</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        .stat-card { background: linear-gradient(135deg, #35424a, #e8491d); }
        .badge-success { background: rgba(40, 167, 69, 0.2); color: #28a745; }
        .badge-warning { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
        .badge-danger { background: rgba(220, 53, 69, 0.2); color: #dc3545; }
        .alert-success { background: rgba(40, 167, 69, 0.1); color: #28a745; border-right: 4px solid #28a745; }
        .alert-danger { background: rgba(220, 53, 69, 0.1); color: #dc3545; border-right: 4px solid #dc3545; }
        
        .dark .stat-card { background: linear-gradient(135deg, #4a6572, #ff8a65); }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-200 min-h-screen">
 
    <?php include 'header.php'; ?>
    
    <div class="mr-16">
        <div class="container mx-auto p-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 pb-4 border-b border-orange-500">
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2 mb-4 md:mb-0">
                        <i class="fas fa-building text-orange-500"></i> مدیریت بلاک‌ها
                    </h2>
                    <div class="flex flex-col md:flex-row w-full md:w-auto gap-4">
                        <div class="relative flex-1 md:max-w-md">
                            <input type="text" id="searchInput" placeholder="جستجو در بلاک‌ها..." 
                                   class="w-full pl-4 pr-10 py-2 rounded-full border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <i class="fas fa-search absolute right-3 top-1/2 transform -translate-y-1/2 text-red-500"></i>
                        </div>
                        <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-all">
                            <i class="fas fa-plus"></i> اضافه کردن بلاک
                        </button>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert-success p-4 rounded-lg mb-6 flex items-center gap-2">
                        <i class="fas fa-check-circle"></i> 
                        <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']); 
                        ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert-danger p-4 rounded-lg mb-6 flex items-center gap-2">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']); 
                        ?>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <div class="stat-card text-white p-5 rounded-xl shadow-md">
                        <i class="fas fa-building text-3xl mb-2"></i>
                        <span class="text-2xl font-bold block"><?php echo count($blocks); ?></span>
                        <span class="text-sm opacity-90">تعداد بلاک‌ها</span>
                    </div>
                    <div class="stat-card text-white p-5 rounded-xl shadow-md">
                        <i class="fas fa-user-tie text-3xl mb-2"></i>
                        <span class="text-2xl font-bold block"><?php echo count($admins); ?></span>
                        <span class="text-sm opacity-90">تعداد ادمین‌ها</span>
                    </div>
                    <div class="stat-card text-white p-5 rounded-xl shadow-md">
                        <i class="fas fa-check-circle text-3xl mb-2"></i>
                        <span class="text-2xl font-bold block">
                            <?php 
                            $assigned_count = 0;
                            foreach($blocks as $block) {
                                if($block['admin_id']) $assigned_count++;
                            }
                            echo $assigned_count;
                            ?>
                        </span>
                        <span class="text-sm opacity-90">بلاک‌های اختصاص یافته</span>
                    </div>
                    <div class="stat-card text-white p-9 rounded-xl shadow-md">
                        <i class="fas fa-exclamation-circle text-3xl mb-2"></i>
                        <span class="text-2xl font-bold block">
                            <?php 
                            $unassigned_count = 0;
                            foreach($blocks as $block) {
                                if(!$block['admin_id']) $unassigned_count++;
                            }
                            echo $unassigned_count;
                            ?>
                        </span>
                        <span class="text-sm opacity-90">بلاک‌های بدون ادمین</span>
                    </div>
                </div>
                
                <div class="overflow-x-auto rounded-xl shadow-md">
                    <?php if (empty($blocks)): ?>
                        <div class="text-center py-12 bg-green dark:bg-gray-800 rounded-xl">
                            <i class="fas fa-building text-5xl text-gray-400 mb-4"></i>
                            <h3 class="text-xl font-semibold mb-2">هیچ بلاکی یافت نشد</h3>
                            <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 mx-auto">
                                <i class="fas fa-plus"></i> اضافه کردن اولین بلاک
                            </button>
                        </div>
                    <?php else: ?>
                        <table class="min-w-full bg-red dark:bg-gray-800 rounded-xl">
                            <thead>
                                <tr class="bg-red-500 dark:bg-orange text-gray-700">
                                    <th class="py-3 px-4 text-center">#</th>
                                    <th class="py-3 px-4 text-center">اسم بلاک</th>
                                    <th class="py-3 px-4 text-center">ادمین مسئول</th>
                                    <th class="py-3 px-4 text-center">وضعیت</th>
                                    <th class="py-3 px-4 text-center">عملیات</th>
                                </tr>
                            </thead>
                            <tbody id="blocksTableBody">
                                <?php foreach ($blocks as $block): ?>
                                <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="py-3 px-4 text-center"><?php echo $block['id']; ?></td>
                                    <td class="py-3 px-4 text-center"><?php echo htmlspecialchars($block['block_name']); ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <?php echo $block['admin_name'] ?? '<span class="badge-warning px-3 py-1 rounded-full text-xs">بدون ادمین</span>'; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($block['admin_id']): ?>
                                            <span class="badge-success px-3 py-1 rounded-full text-xs"><i class="fas fa-check mr-1"></i> فعال</span>
                                        <?php else: ?>
                                            <span class="badge-danger px-3 py-1 rounded-full text-xs"><i class="fas fa-times mr-1"></i> غیرفعال</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex justify-center gap-2">
                                            <button onclick="openEditModal(<?php echo $block['id']; ?>, '<?php echo addslashes($block['block_name']); ?>', <?php echo $block['admin_id'] ?? 'null'; ?>)" 
                                                    class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-2 rounded-lg" title="ویرایش">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="blocks.php?delete=<?php echo $block['id']; ?>" 
                                               class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-lg" 
                                               onclick="return confirm('آیا از حذف بلاک مطمئن هستید؟')" 
                                               title="حذف">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md mx-4">
            <div class="flex justify-between items-center p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-gray-800 dark:text-white">
                    <i class="fas fa-plus text-orange-500 mr-2"></i> افزودن بلاک جدید
                </h3>
                <button onclick="closeAddModal()" class="text-gray-500 hover:text-orange-500 text-2xl">
                    &times;
                </button>
            </div>
            <form method="POST" class="p-6">
                <div class="mb-4">
                    <label class="block mb-2 font-semibold">اسم بلاک</label>
                    <input type="text" name="block_name" required
                           class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div class="mb-4">
                    <label class="block mb-2 font-semibold">ادمین مسئول</label>
                    <select name="admin_id"
                            class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="">انتخاب ادمین</option>
                        <?php foreach ($admins as $admin): ?>
                        <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_block" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg">
                    <i class="fas fa-save mr-2"></i> ثبت بلاک
                </button>
            </form>
        </div>
    </div>
    
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md mx-4">
            <div class="flex justify-between items-center p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-xl font-bold text-gray-800 dark:text-white">
                    <i class="fas fa-edit text-orange-500 mr-2"></i> ویرایش بلاک
                </h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-orange-500 text-2xl">
                    &times;
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" id="edit_id" name="id">
                <div class="mb-4">
                    <label class="block mb-2 font-semibold">اسم بلاک*</label>
                    <input type="text" id="edit_block_name" name="block_name" required
                           class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div class="mb-4">
                    <label class="block mb-2 font-semibold">ادمین مسئول</label>
                    <select id="edit_admin_id" name="admin_id"
                            class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="">انتخاب ادمین</option>
                        <?php foreach ($admins as $admin): ?>
                        <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="edit_block" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg">
                    <i class="fas fa-sync-alt mr-2"></i> بروزرسانی بلاک
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
        }
        
        function openEditModal(id, blockName, adminId) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_block_name').value = blockName;
            document.getElementById('edit_admin_id').value = adminId || '';
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        window.onclick = function(event) {
            if (event.target == document.getElementById('addModal')) {
                closeAddModal();
            }
            if (event.target == document.getElementById('editModal')) {
                closeEditModal();
            }
        }
        
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchText = this.value.toLowerCase();
            const rows = document.querySelectorAll('#blocksTableBody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchText) ? '' : 'none';
            });
        });
    </script>
</body>
</html>