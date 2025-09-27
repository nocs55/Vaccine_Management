<?php
session_start();
require_once(__DIR__ . '/../db/dbhelper.php');
require_once(__DIR__ . '/../db/utility.php');

if (!isset($_SESSION['logged_in'])) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

$appointment_id = intval(getPOST('appointment_id'));
$user_id = $_SESSION['user_id'];

$appointment = executeSingleResult("SELECT * FROM appointments 
                                    WHERE appointment_id = ? 
                                      AND booked_by_user_id = ?", [$appointment_id, $user_id]);

if (!$appointment) {
  exit("Không tìm thấy lịch");
}

if (!in_array($appointment['status'], ['Đã đặt'])) {
  exit("Không thể hủy vì lịch đã xác nhận hoặc hoàn thành");
}

// Hoàn kho
$inventory_id = $appointment['inventory_id'];
if ($inventory_id) {
  execute("UPDATE vaccine_inventory 
           SET quantity_remaining = quantity_remaining + 1 
           WHERE inventory_id = ?", [$inventory_id]);
}

// Cập nhật trạng thái
execute("UPDATE appointments 
         SET status = 'Hủy bỏ', updated_at = NOW() 
         WHERE appointment_id = ?", [$appointment_id]);

// exit("✅ Đã hủy lịch #$appointment_id thành công");

?>
