<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اعضای تیم ما</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@100;200;300;400;500;600;700;800;900&display=swap');


        body {
            background: linear-gradient(135deg, #0c162bff 0%, #1e293b 100%);
            font-family: 'Vazir', Tahoma, sans-serif;
            direction: rtl;
            text-align: right;
            min-height: 100vh;
            color: #e2e8f0;
        }

        .team-member {
            transition: all 0.3s ease;
        }

        .team-member:hover {
            transform: translateY(-5px);
        }

        .profile-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body class="pr-10 pt-4">
    <div class="container mx-auto px-4 py-8">
        <!-- هدر صفحه -->
        <header class="text-center mb-12">
            <h1 class="text-4xl font-bold text-white mb-4">اعضای تیم ما</h1>
            <p class="text-lg text-white max-w-2xl mx-auto">تیم متخصص و متعهد ما که با همکاری و هم‌آهنگی، پروژه‌های موفق را به انجام می‌رسانند.</p>
        </header>

        <!-- دکمه برگشت -->
        <div class="mb-6 mr-4">
            <button onclick="goBack()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center transition duration-300">
                <i class="fas fa-arrow-right ml-2"></i>
                برگشت
            </button>
        </div>

        <!-- اعضای تیم -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- سید نور -->
            <div class="team-member bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-blue-500 to-blue-700 h-2"></div>
                <div class="p-6">
                    <div class="flex flex-col items-center">
                        <div class="w-32 h-32 bg-gradient-to-br from-blue-100 to-blue-300 rounded-full flex items-center justify-center mb-4 overflow-hidden">
                            <img src="Photo/noor.jpg" alt="سید نور" class="profile-image rounded-full">
                        </div>
                        <div class="text-center">
                            <h3 class="text-xl font-bold text-gray-800">سید نور</h3>
                            <div class="flex items-center justify-center mt-2">
                                <span class="bg-blue-100 text-blue-800 text-sm font-medium px-3 py-1 rounded-full flex items-center">
                                    <i class="fas fa-crown ml-1"></i>
توسعه دهنده ارشد                                           </span>
                            </div>
                            <p class="text-gray-600 mt-4 text-sm leading-relaxed">
                                                                مسئولیت اصلی: توسعه و پیاده‌سازی بخش‌های تخنیکی پروژه با کیفیت عالی و رعایت اصول برنامه‌نویسی.

                            </p>
                            <div class="mt-4 flex justify-center space-x-3 space-x-reverse">
                                <a href="#" class="text-blue-500 hover:text-blue-700"><i class="fab fa-linkedin text-lg"></i></a>
                                <a href="#" class="text-gray-500 hover:text-gray-700"><i class="fab fa-twitter text-lg"></i></a>
                                <a href="#" class="text-purple-500 hover:text-purple-700"><i class="fas fa-envelope text-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- جلال -->
            <div class="team-member bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-green-500 to-green-700 h-2"></div>
                <div class="p-6">
                    <div class="flex flex-col items-center">
                        <div class="w-32 h-32 bg-gradient-to-br from-green-100 to-green-300 rounded-full flex items-center justify-center mb-4 overflow-hidden">
                            <img src="Photo/Jalal.jpg" alt="جلال" class="profile-image rounded-full">
                        </div>
                        <div class="text-center">
                            <h3 class="text-xl font-bold text-gray-800">جلال</h3>
                            <div class="flex items-center justify-center mt-2">
                                <span class="bg-green-100 text-green-800 text-sm font-medium px-3 py-1 rounded-full">مدیر پروژه</span>
                            </div>
                            <p class="text-gray-600 mt-4 text-sm leading-relaxed">
                                مسئولیت اصلی: مدیریت و هم‌آهنگی تمام فعالیت‌های پروژه و اطمینان از رسیدن به اهداف در وقت تعیین‌شده.
                            </p>
                            <div class="mt-4 flex justify-center space-x-3 space-x-reverse">
                                <a href="#" class="text-blue-500 hover:text-blue-700"><i class="fab fa-linkedin text-lg"></i></a>
                                <a href="#" class="text-gray-500 hover:text-gray-700"><i class="fab fa-github text-lg"></i></a>
                                <a href="#" class="text-purple-500 hover:text-purple-700"><i class="fas fa-envelope text-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- سید محبوب -->
            <div class="team-member bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-purple-500 to-purple-700 h-2"></div>
                <div class="p-6">
                    <div class="flex flex-col items-center">
                        <div class="w-32 h-32 bg-gradient-to-br from-purple-100 to-purple-300 rounded-full flex items-center justify-center mb-4 overflow-hidden">
                            <img src="Photo/Mahboub.jpg" alt="سید محبوب" class="profile-image rounded-full">
                        </div>
                        <div class="text-center">
                            <h3 class="text-xl font-bold text-gray-800">سید محبوب</h3>
                            <div class="flex items-center justify-center mt-2">
                                <span class="bg-purple-100 text-purple-800 text-sm font-medium px-3 py-1 rounded-full">طراح سیستم</span>
                            </div>
                            <p class="text-gray-600 mt-4 text-sm leading-relaxed">
                                مسئولیت اصلی: طراحی ساختار سیستم و اطمینان از کیفیت کُد و تنظیمات تخنیکی پروژه.
                            </p>
                            <div class="mt-4 flex justify-center space-x-3 space-x-reverse">
                                <a href="#" class="text-blue-500 hover:text-blue-700"><i class="fab fa-linkedin text-lg"></i></a>
                                <a href="#" class="text-gray-500 hover:text-gray-700"><i class="fab fa-github text-lg"></i></a>
                                <a href="#" class="text-purple-500 hover:text-purple-700"><i class="fas fa-envelope text-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- اجمر احمد -->
            <div class="team-member bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 h-2"></div>
                <div class="p-6">
                    <div class="flex flex-col items-center">
                        <div class="w-32 h-32 bg-gradient-to-br from-yellow-100 to-yellow-300 rounded-full flex items-center justify-center mb-4 overflow-hidden">
                            <img src="Photo/Ajmir.jpg" alt="اجمیر احمد" class="profile-image rounded-full">
                        </div>
                        <div class="text-center">
                            <h3 class="text-xl font-bold text-gray-800">اجمر احمد</h3>
                            <div class="flex items-center justify-center mt-2">
                                <span class="bg-yellow-100 text-yellow-800 text-sm font-medium px-3 py-1 rounded-full">مسئول آزمایش و کیفیت</span>
                            </div>
                            <p class="text-gray-600 mt-4 text-sm leading-relaxed">
                                مسئولیت اصلی: آزمایش و اطمینان از کارکرد درست سیستم در شرایط مختلف و حفظ کیفیت محصول.
                            </p>
                            <div class="mt-4 flex justify-center space-x-3 space-x-reverse">
                                <a href="#" class="text-blue-500 hover:text-blue-700"><i class="fab fa-linkedin text-lg"></i></a>
                                <a href="#" class="text-gray-500 hover:text-gray-700"><i class="fab fa-github text-lg"></i></a>
                                <a href="#" class="text-purple-500 hover:text-purple-700"><i class="fas fa-envelope text-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- نصیب الله -->
            <div class="team-member bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-red-500 to-red-700 h-2"></div>
                <div class="p-6">
                    <div class="flex flex-col items-center">
                        <div class="w-32 h-32 bg-gradient-to-br from-red-100 to-red-300 rounded-full flex items-center justify-center mb-4 overflow-hidden">
                            <img src="Photo/Nasibullah.jpg" alt="نصیب‌الله" class="profile-image rounded-full">
                        </div>
                        <div class="text-center">
                            <h3 class="text-xl font-bold text-gray-800">نصیب‌الله</h3>
                            <div class="flex items-center justify-center mt-2">
                                <span class="bg-red-100 text-red-800 text-sm font-medium px-3 py-1 rounded-full">مسئول پشتیبانی</span>
                            </div>
                            <p class="text-gray-600 mt-4 text-sm leading-relaxed">
                                مسئولیت اصلی: پشتیبانی و نگهداری سیستم بعد از تطبیق و حل مشکلات کاربران.
                            </p>
                            <div class="mt-4 flex justify-center space-x-3 space-x-reverse">
                                <a href="#" class="text-blue-500 hover:text-blue-700"><i class="fab fa-linkedin text-lg"></i></a>
                                <a href="#" class="text-gray-500 hover:text-gray-700"><i class="fab fa-github text-lg"></i></a>
                                <a href="#" class="text-purple-500 hover:text-purple-700"><i class="fas fa-envelope text-lg"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- بخش معلومات پروژه -->
        <div class="mt-16 bg-white rounded-xl shadow-lg p-8 max-w-4xl mx-auto">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">معلومات پروژه</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-5 rounded-lg border border-blue-100">
                    <h3 class="font-semibold text-blue-800 mb-3 flex items-center">
                        <i class="fas fa-bullseye ml-2"></i>
                        اهداف پروژه
                    </h3>
                    <p class="text-gray-700 text-sm leading-relaxed">
                        ایجاد یک سیستم جامع برای مدیریت سیستم‌ها و بهبود پروسه‌های کاری با تمرکز بر کارایی، سهولت استفاده و ارائه راه‌حل‌های نوآورانه برای چالش‌ها.
                    </p>
                </div>
                <div class="bg-green-50 p-5 rounded-lg border border-green-100">
                    <h3 class="font-semibold text-green-800 mb-3 flex items-center">
                        <i class="fas fa-users ml-2"></i>
                        تیم پروژه
                    </h3>
                    <p class="text-gray-700 text-sm leading-relaxed">
                        تیم پنج‌نفره متشکل از متخصصان با تجربه در بخش‌های مختلف تکنالوژی معلوماتی که با همکاری و تعامل، پروژه‌های موفق را عملی می‌سازند.
                    </p>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-gray-200">
                <h3 class="font-semibold text-gray-800 mb-4 text-center">مهارت‌های تیمی</h3>
                <div class="flex flex-wrap justify-center gap-3">
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">توسعه نرم‌افزار</span>
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">مدیریت پروژه</span>
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">معماری سیستم</span>
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">آزمایش و کیفیت</span>
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">پشتیبانی تخنیکی</span>
                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-3 py-1.5 rounded-full">کار تیمی</span>
                </div>
            </div>
        </div>

        <!-- فوتر -->
        <footer class="mt-12 text-center text-gray-600 text-sm">
            <p>© 2025 تیم نرم‌افزار پوهنتون بلخ</p>
        </footer>
    </div>

    <script>
    // تابع برگشت
    function goBack() {
        window.history.back();
        // یا اگر می‌خواهید به صفحه خاصی بروید:
        // window.location.href = "index.html";
    }
    </script>
</body>
</html>
