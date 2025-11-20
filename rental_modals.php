<!-- مودال اضافه کردن قرارداد جدید -->
<div id="addRentalModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden modal-overlay transition-opacity duration-300">
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl w-full max-w-4xl transform transition-all duration-300 scale-95">
        <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-blue-500 rounded-t-2xl">
            <div class="flex items-center justify-between">
                <h5 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-plus-circle ml-2"></i>
                    ایجاد قرارداد اجاره جدید
                </h5>
                <button class="text-white hover:text-gray-200 text-xl transition-colors" onclick="document.getElementById('addRentalModal').classList.add('hidden')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form method="POST" class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-door-open ml-1 text-blue-400"></i>
                        انتخاب اتاق
                    </label>
                    <select name="room_id" required class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                        <option value="">انتخاب اتاق</option>
                        <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['id']; ?>">
                            <?php echo htmlspecialchars($room['block_name'] . ' - ' . $room['room_number']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-user ml-1 text-green-400"></i>
                        انتخاب کرایه نشین
                    </label>
                    <select name="tenant_id" required class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                        <option value="">انتخاب کرایه نشین</option>
                        <?php foreach ($tenants as $tenant): ?>
                        <option value="<?php echo $tenant['id']; ?>">
                            <?php echo htmlspecialchars($tenant['full_name']); ?>
                            (<?php echo htmlspecialchars($tenant['id_card_number']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-calendar-plus ml-1 text-yellow-400"></i>
                        تاریخ شروع
                    </label>
                    <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-calendar-minus ml-1 text-red-400"></i>
                        تاریخ پایان (اختیاری)
                    </label>
                    <input type="date" name="end_date" 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-money-bill-wave ml-1 text-green-400"></i>
                        مبلغ کرایه ماهانه (افغانی)
                    </label>
                    <input type="number" name="monthly_rent" step="100" min="0" required 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all"
                           placeholder="مثلاً 3000">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-shield-alt ml-1 text-yellow-400"></i>
                        مبلغ ضمانت (افغانی)
                    </label>
                    <input type="number" name="deposit_amount" step="100" min="0" value="0"
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all"
                           placeholder="مثلاً 5000">
                </div>
                
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-300 mb-2">
                        <i class="fas fa-credit-card ml-1 text-purple-400"></i>
                        وضعیت پرداخت
                    </label>
                    <select name="payment_status" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-white transition-all">
                        <option value="pending">در انتظار پرداخت</option>
                        <option value="paid">پرداخت شده</option>
                        <option value="overdue">معوقه</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-8 pt-6 border-t border-gray-700">
                <button type="button" class="px-8 py-3 bg-gray-600 hover:bg-gray-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105"
                        onclick="document.getElementById('addRentalModal').classList.add('hidden')">
                    <i class="fas fa-times ml-2"></i>
                    انصراف
                </button>
                <button type="submit" name="add_rental" class="px-8 py-3 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center">
                    <i class="fas fa-check ml-2"></i>
                    ثبت قرارداد
                </button>
            </div>
        </form>
    </div>
</div>

<!-- مودال ویرایش قرارداد -->
<div id="editRentalModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden modal-overlay transition-opacity duration-300">
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl w-full max-w-4xl transform transition-all duration-300 scale-95">
        <div class="px-6 py-4 bg-gradient-to-r from-yellow-600 to-yellow-500 rounded-t-2xl">
            <div class="flex items-center justify-between">
                <h5 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-edit ml-2"></i>
                    ویرایش قرارداد اجاره
                </h5>
                <button class="text-white hover:text-gray-200 text-xl transition-colors" onclick="document.getElementById('editRentalModal').classList.add('hidden')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form method="POST" class="p-6">
            <input type="hidden" id="edit_id" name="id">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">اتاق</label>
                    <select id="edit_room_id" name="room_id" required class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                        <option value="">انتخاب اتاق</option>
                        <?php foreach ($all_rooms as $room): ?>
                        <option value="<?php echo $room['id']; ?>">
                            <?php echo htmlspecialchars($room['block_name'] . ' - ' . $room['room_number']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">کرایه نشین</label>
                    <select id="edit_tenant_id" name="tenant_id" required class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                        <option value="">انتخاب کرایه نشین</option>
                        <?php foreach ($tenants as $tenant): ?>
                        <option value="<?php echo $tenant['id']; ?>">
                            <?php echo htmlspecialchars($tenant['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">تاریخ شروع</label>
                    <input type="date" id="edit_start_date" name="start_date" required 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">تاریخ پایان (اختیاری)</label>
                    <input type="date" id="edit_end_date" name="end_date" 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">مبلغ کرایه ماهانه (افغانی)</label>
                    <input type="number" id="edit_monthly_rent" name="monthly_rent" step="100" min="0" required 
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-2">مبلغ ضمانت (افغانی)</label>
                    <input type="number" id="edit_deposit_amount" name="deposit_amount" step="100" min="0"
                           class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                </div>
                
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-300 mb-2">وضعیت پرداخت</label>
                    <select id="edit_payment_status" name="payment_status" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-white transition-all">
                        <option value="pending">در انتظار پرداخت</option>
                        <option value="paid">پرداخت شده</option>
                        <option value="overdue">معوقه</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-8 pt-6 border-t border-gray-700">
                <button type="button" class="px-8 py-3 bg-gray-600 hover:bg-gray-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105"
                        onclick="document.getElementById('editRentalModal').classList.add('hidden')">
                    <i class="fas fa-times ml-2"></i>
                    انصراف
                </button>
                <button type="submit" name="edit_rental" class="px-8 py-3 bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center">
                    <i class="fas fa-save ml-2"></i>
                    بروزرسانی
                </button>
            </div>
        </form>
    </div>
</div>

<!-- مودال پایان قرارداد -->
<!-- مودال پایان اجاره -->
<div id="endRentalModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 hidden">
    <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md">
        <div class="bg-gradient-to-r from-red-600 to-red-500 px-6 py-4 rounded-t-2xl">
            <div class="flex items-center justify-between">
                <h5 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-sign-out-alt ml-2"></i> پایان قرارداد اجاره
                </h5>
                <button class="text-white hover:text-gray-200 text-xl" onclick="closeModal('endRentalModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form method="POST" class="p-6">
            <input type="hidden" name="rental_id" id="end_rental_id">
            <input type="hidden" name="room_id" id="end_room_id">
            <input type="hidden" name="tenant_id" id="end_tenant_id">
            
            <div class="space-y-4">
                <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-red-500 ml-2"></i>
                        <span class="text-red-700 font-medium">تأیید پایان قرارداد اجاره</span>
                    </div>
                    <p class="text-red-600 text-sm mt-2" id="end_rental_details">
                        <!-- جزئیات اینجا نمایش داده می‌شود -->
                    </p>
                </div>
                
                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-yellow-500 ml-2"></i>
                        <span class="text-yellow-700 font-medium">تغییرات خودکار:</span>
                    </div>
                    <ul class="text-yellow-600 text-sm mt-2 list-disc pr-4 space-y-1">
                        <li>اتاق به حالت "خالی" تغییر می‌کند</li>
                        <li>بیل‌های برق پرداخت نشده حذف می‌شوند</li>
                        <li>وضعیت کرایه‌نشین به‌طور خودکار به‌روز می‌شود</li>
                    </ul>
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
                <button type="submit" name="end_rental" class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-xl transition-colors duration-300">
                    <i class="fas fa-check ml-2"></i> تأیید پایان قرارداد
                </button>
            </div>
        </form>
    </div>
</div>

<!-- مودال تغییر وضعیت پرداخت -->
<div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center p-4 z-50 hidden modal-overlay transition-opacity duration-300">
    <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl w-full max-w-md transform transition-all duration-300 scale-95">
        <div class="px-6 py-4 bg-gradient-to-r from-purple-600 to-purple-500 rounded-t-2xl">
            <div class="flex items-center justify-between">
                <h5 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-money-bill-wave ml-2"></i>
                    تغییر وضعیت پرداخت
                </h5>
                <button class="text-white hover:text-gray-200 text-xl transition-colors" onclick="document.getElementById('paymentModal').classList.add('hidden')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <form method="POST" class="p-6">
            <input type="hidden" name="rental_id" id="payment_rental_id">
            
            <div class="space-y-6">
                <div class="bg-purple-500 bg-opacity-20 border border-purple-500 rounded-xl p-4">
                    <div class="flex items-center">
                        <i class="fas fa-credit-card text-purple-400 text-2xl ml-3"></i>
                        <div>
                            <p class="text-purple-300 font-bold">وضعیت پرداخت</p>
                            <p class="text-purple-200 text-sm mt-1">وضعیت جدید را انتخاب کنید</p>
                        </div>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-3">وضعیت پرداخت</label>
                    <select id="payment_status" name="payment_status" class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-white transition-all">
                        <option value="pending">در انتظار پرداخت</option>
                        <option value="paid">پرداخت شده</option>
                        <option value="overdue">معوقه</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-8 pt-6 border-t border-gray-700">
                <button type="button" class="px-8 py-3 bg-gray-600 hover:bg-gray-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105"
                        onclick="document.getElementById('paymentModal').classList.add('hidden')">
                    <i class="fas fa-times ml-2"></i>
                    انصراف
                </button>
                <button type="submit" name="update_payment_status" class="px-8 py-3 bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white font-bold rounded-xl transition-all duration-300 transform hover:scale-105 flex items-center">
                    <i class="fas fa-save ml-2"></i>
                    بروزرسانی
                </button>
            </div>
        </form>
    </div>
</div>

<script>


    // تابع جدید برای پایان اجاره
function openEndModal(rentalId, roomId, tenantId, tenantName, roomNumber, blockName) {
    document.getElementById('end_rental_id').value = rentalId;
    document.getElementById('end_room_id').value = roomId;
    document.getElementById('end_tenant_id').value = tenantId;
    
    // نمایش جزئیات
    const detailsElement = document.getElementById('end_rental_details');
    detailsElement.innerHTML = `
        آیا از پایان دادن به قرارداد اجاره <strong>${roomNumber}</strong> در 
        <strong>${blockName}</strong> با کرایه‌نشین <strong>${tenantName}</strong> مطمئن هستید؟
    `;
    
    document.getElementById('endRentalModal').classList.remove('hidden');
}

// جایگزین کردن فراخوانی قدیمی
// در کد جدول، فراخوانی را به این صورت تغییر دهید:
// onclick="openEndModal(<?php echo $rental['id']; ?>, <?php echo $rental['room_id']; ?>, <?php echo $rental['tenant_id']; ?>, '<?php echo htmlspecialchars($rental['tenant_name']); ?>', '<?php echo htmlspecialchars($rental['room_number']); ?>', '<?php echo htmlspecialchars($rental['block_name']); ?>')"
</script>