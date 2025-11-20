<!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdn.fontcdn.ir/Font/Persian/Vazir/Vazir.css" rel="stylesheet" type="text/css" />
    
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
    integrity="sha512-KM1WZ3Kq3cvC8gj8Yt13BDrz1QSa4l0q4xqHZYr6ZpE4S6z5ZQMTMiGdDVuZg3sM8u0EpVClR+Ke0f+Ytcj8Hg=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
    />

        <style>
            body {
                font-family: 'Vazir', Tahoma, sans-serif;
                direction: rtl;
                text-align: right;
                transition: margin-right 0.3s ease;
            }
            
            .sidebar-open {
                margin-right: 16rem;
            }
            
            .sidebar-closed {
                margin-right: 0;
            }
            
            .sidebar {
                transition: transform 0.3s ease;
            }
            
            .sidebar-hidden {
                transform: translateX(100%);
            }
            
            .toggle-btn {
                transition: all 0.3s ease;
            }
            
            .toggle-btn:hover {
                transform: scale(1.1);
            }
        </style>
    </head>
    <body class="bg-gray-100 min-h-screen">



    <button id="sidebarToggle" class="fixed top-4 right-4 z-50 bg-orange-500 text-white p-3 rounded-full shadow-lg toggle-btn">
        <i class="fas fa-bars text-lg"></i>
    </button>

    <header id="sidebar" class="fixed top-0 right-0 h-screen w-64 bg-gray-800 text-white flex flex-col shadow-xl border-l-4 border-orange-500 sidebar sidebar-hidden z-40">
        
        
        <div class="absolute top-4 left-4">
            <button id="closeSidebar" class="bg-gray-700 text-white p-2 rounded-full hover:bg-gray-600 transition toggle-btn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        

        <div class="p-6 border-b border-gray-700 mt-12">
            <h1 class="text-xl font-bold leading-tight">
                سیستم مدیریت <br> بلاک‌های کرایی حاجی نوروز
            </h1>
        </div>

        <nav class="flex-1 overflow-y-auto">
            <ul class="flex flex-col gap-4 text-lg font-medium p-6">
<?php
// در فایل header.php، در بخش $menuItems این خط را اضافه کنید:
$menuItems = [
    'صفحهٔ اصلی' => 'index.php',
    'بلاک‌ها' => 'blocks.php',
    'اتاق‌ها' => 'rooms.php',
    'کرایه‌نشین‌ها' => 'tenants.php',
    'بل‌برق / حساب ها' => 'bills.php',
    'بیل اتاق ها' => 'room_rentals.php',
    'مدیریت حساب‌ها' => 'accounts.php', // این خط اضافه شد
    'پشتیبان‌گیری' => 'backup_db.php',
    'بازیابی' => 'restore_db.php',
    'تیم ما' => 'team.php'
];
$currentPage = basename($_SERVER['PHP_SELF']);

foreach ($menuItems as $title => $link) {
    $icon = '';
    
    switch($title) {
        case 'صفحهٔ اصلی':
            $icon = '<i class="fas fa-home ml-2 text-sm"></i>';
            break;
        case 'بلاک‌ها':
            $icon = '<i class="fas fa-building ml-2 text-sm"></i>';
            break;
        case 'اتاق‌ها':
            $icon = '<i class="fas fa-door-closed ml-2 text-sm"></i>';
            break;
        case 'کرایه‌نشین‌ها':
            $icon = '<i class="fas fa-users ml-2 text-sm"></i>';
            break;
        case 'بل‌ها / حساب ها':
            $icon = '<i class="fas fa-file-invoice ml-2 text-sm"></i>';
            break;
        case 'معلومات حساب ها':
            $icon = '<i class="fas fa-calculator ml-2 text-sm"></i>';
            break;
        case 'پشتیبان‌گیری':
            $icon = '<i class="fas fa-download ml-2 text-sm"></i>';
            break;
        case 'بازیابی':
            $icon = '<i class="fas fa-upload ml-2 text-sm"></i>';
            break;
        case 'تیم ما':
            $icon = '<i class="fas fa-user-tie ml-2 text-sm"></i>';
            break;
    }
    
    $activeClass = ($currentPage == $link) 
        ? 'text-orange-500 font-extrabold border-r-4 border-orange-500 pr-2 bg-gray-700 rounded-lg text-sm' 
        : 'hover:text-orange-400 hover:bg-gray-700 transition rounded-lg text-sm';
    
    echo "<li><a class='$activeClass block py-2 px-4' href='$link'>$title $icon</a></li>";
}

if (isset($_SESSION['admin_name'])) {
    echo "<li class='mt-8 pt-4 border-t border-gray-600'><a class='hover:text-red-400 hover:bg-gray-700 transition rounded-lg block py-2 px-4 text-sm' href='logout.php'><i class='fas fa-sign-out-alt ml-2 text-sm'></i>بیرون‌شدن ({$_SESSION['admin_name']})</a></li>";
}
?>
            </ul>
        </nav>

        <div class="p-4 border-t border-gray-700 text-center text-sm text-gray-400">
            S N N
        </div>
    </header>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const closeSidebar = document.getElementById('closeSidebar');
            const body = document.body;

            let isSidebarOpen = false;

            function openSidebar() {
                sidebar.classList.remove('sidebar-hidden');
                body.classList.remove('sidebar-closed');
                body.classList.add('sidebar-open');
                isSidebarOpen = true;
            }

            function closeSidebarFunc() {
                sidebar.classList.add('sidebar-hidden');
                body.classList.remove('sidebar-open');
                body.classList.add('sidebar-closed');
                isSidebarOpen = false;
            }

            sidebarToggle.addEventListener('click', function() {
                if (isSidebarOpen) {
                    closeSidebarFunc();
                } else {
                    openSidebar();
                }
            });

            closeSidebar.addEventListener('click', closeSidebarFunc);

            document.addEventListener('click', function(event) {
                if (isSidebarOpen && 
                    !sidebar.contains(event.target) && 
                    !sidebarToggle.contains(event.target)) {
                    closeSidebarFunc();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && isSidebarOpen) {
                    closeSidebarFunc();
                }
            });

            function handleResize() {
                if (window.innerWidth < 768 && isSidebarOpen) {
                    closeSidebarFunc();
                }
            }

            window.addEventListener('resize', handleResize);

            closeSidebarFunc();
        });
    </script>

    </body>
    </html>