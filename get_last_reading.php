<?php
require_once 'config.php';

if (isset($_GET['room_id'])) {
    $room_id = $_GET['room_id'];
    
    $stmt = $pdo->prepare("SELECT current_reading FROM electricity_bills WHERE room_id = ? ORDER BY month_year DESC LIMIT 1");
    $stmt->execute([$room_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo $result ? $result['current_reading'] : 0;
}
?>  