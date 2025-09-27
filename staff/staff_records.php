<?php
require_once(__DIR__ . '/../includes/header.php');

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin') ) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}
$staff_id = $_SESSION['staff_id'] ?? 0;
if ($staff_id <= 0) {
    exit("Tài khoản chưa liên kết với nhân viên y tế.");
}

$appointment_id = intval($_GET['appointment_id'] ?? 0);

$appointment = executeSingleResult("SELECT a.*, p.full_name, p.phone, v.vaccine_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN vaccines v ON a.vaccine_id = v.vaccine_id
    WHERE a.appointment_id = ? AND a.staff_id = ?", [$appointment_id, $staff_id]);

if (!$appointment) {
    echo "❌ Lịch hẹn không tồn tại hoặc không thuộc quyền của bạn.";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes = trim(getPOST('notes'));
    $site = trim(getPOST('injection_site'));
    $before = trim(getPOST('condition_before'));
    $after = trim(getPOST('condition_after'));
    $vaccination_date = getPOST('vaccination_date');
    $vaccination_time = getPOST('vaccination_time');
    $next_due_date = getPOST('next_due_date');
    $dose_number = intval(getPOST('dose_number'));
    $height_cm = getPOST('height_cm');
    $weight = getPOST('weight');
    try {
        DatabaseHelper::beginTransaction();

        execute("INSERT INTO vaccination_records (
            patient_id, vaccine_id, inventory_id, staff_id,
            appointment_id, vaccination_date, vaccination_time,
            dose_number, height_cm, weight, injection_site,
            patient_condition_before, patient_condition_after,
            next_due_date, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())", [
            $appointment['patient_id'],
            $appointment['vaccine_id'],
            $appointment['inventory_id'],
            $staff_id,
            $appointment_id,
            $vaccination_date,
            $vaccination_time,
            $dose_number,
            $height_cm,
            $weight,
            $site,
            $before,
            $after,
            $next_due_date,
            $notes
            ]);

        execute("UPDATE appointments
                 SET status = 'Hoàn thành', updated_at = NOW()
                 WHERE appointment_id = ?", [$appointment_id]);

        DatabaseHelper::commit();

        echo "<script>alert('✅ Đã ghi nhận mũi tiêm!'); window.location.href='staff/staff_dashboard.php';</script>";
    } catch (Exception $e) {
        DatabaseHelper::rollback();
        echo "<div style='color:red;'>❌ Lỗi ghi nhận: " . $e->getMessage() . "</div>";
    }
}
?>

<main class="main">
    <div class="main-content">

        
        <div class="container">

            <div class = "breadcrumb"> 
                <a href="staff/staff_dashboard.php">Bệnh nhân</a> &#8811; 
                <span><?= htmlspecialchars($appointment['full_name']) ?></span>
            </div>

            <div class="staff-records">
                <h2>🩺 Ghi nhận sau tiêm #<?= $appointment['appointment_id'] ?></h2>
                <p><strong>Bệnh nhân:</strong> <?= htmlspecialchars($appointment['full_name']) ?> (<?= htmlspecialchars($appointment['phone']) ?>)</p>
                <p><strong>Vaccine:</strong> <?= htmlspecialchars($appointment['vaccine_name']) ?></p>
                
                <form method="POST"  style="margin-top: 20px;">
                    <label>Ngày tiêm:</label>
                    <input type="date" name="vaccination_date" value="<?= $appointment['appointment_date'] ?>" required>

                    <label>Giờ tiêm:</label>
                    <input type="time" name="vaccination_time" value="<?= date('H:i', strtotime($appointment['appointment_time'])) ?>" required>

                    <label>Mũi tiêm thứ:</label>
                    <input type="number" name="dose_number" min="1" required>

                    <label>Chiều cao (cm):</label>
                    <input type="text" name="height_cm" required>

                    <label>Cân nặng (kg):</label>
                    <input type="text" name="weight"  required>

                    <label>Vị trí tiêm:</label>
                    <input type="text" name="injection_site"  required>

                    <label>Tình trạng trước tiêm:</label>
                    <textarea name="condition_before" rows="2"></textarea>

                    <label>Tình trạng sau tiêm:</label>
                    <textarea name="condition_after" rows="2"></textarea>

                    <label>Ngày dự kiến mũi kế tiếp:</label>
                    <input type="date" name="next_due_date">

                    <label>Ghi chú y tế:</label>
                    <textarea name="notes" rows="3"></textarea>

                    <button type="submit" class="btn btn-info">Ghi nhận tiêm</button>
                </form>

            </div>
        </div>
    </div>
</main>

<?php require_once(BASE_PATH . 'includes/footer.php'); ?>
