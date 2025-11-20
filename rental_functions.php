<?php
require_once 'config.php';

function endRentalCompletely($rental_id, $pdo) {
    $pdo->beginTransaction();
    
    try {
        // دریافت اطلاعات قرارداد
        $stmt = $pdo->prepare("
            SELECT rr.*, r.room_number, t.full_name 
            FROM room_rentals rr 
            JOIN rooms r ON rr.room_id = r.id 
            JOIN tenants t ON rr.tenant_id = t.id 
            WHERE rr.id = ?
        ");
        $stmt->execute([$rental_id]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$rental) {
            throw new Exception("قرارداد یافت نشد");
        }
        
        $end_date = date('Y-m-d');
        
        // ۱. پایان قرارداد اجاره
        $stmt = $pdo->prepare("UPDATE room_rentals SET end_date = ?, status = 'ended' WHERE id = ?");
        $stmt->execute([$end_date, $rental_id]);
        
        // ۲. آزاد کردن اتاق
        $stmt = $pdo->prepare("UPDATE rooms SET is_rented = 0 WHERE id = ?");
        $stmt->execute([$rental['room_id']]);
        
        // ۳. حذف بیل‌های پرداخت نشده
        $stmt = $pdo->prepare("DELETE FROM electricity_bills WHERE room_id = ? AND paid = 0");
        $stmt->execute([$rental['room_id']]);
        
        $pdo->commit();
        
        return [
            'success' => true,
            'message' => "قرارداد اتاق {$rental['room_number']} با کرایه‌نشین {$rental['full_name']} با موفقیت پایان یافت",
            'room_id' => $rental['room_id'],
            'tenant_id' => $rental['tenant_id']
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return [
            'success' => false,
            'message' => "خطا: " . $e->getMessage()
        ];
    }
}
?>