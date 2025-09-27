<?php
require_once(__DIR__ . '/../includes/header.php');

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin') ) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

// Lấy ID lịch hẹn từ URL
$appointment_id = intval($_GET['id'] ?? 0);
if ($appointment_id <= 0) {
    echo "<div class='error-box'>❌ Không tìm thấy lịch hẹn này.</div>";
    require_once(__DIR__ . '/../includes/footer.php');
    exit();
}

// Truy vấn chi tiết lịch hẹn
$sql = "SELECT a.*, 
               p.full_name AS patient_name, p.phone, p.email, p.date_of_birth, p.gender, p.citizen_id, p.address,
               p.emergency_contact_name, p.emergency_contact_phone, p.medical_history, p.allergies,
               v.vaccine_name, v.manufacturer,
               s.full_name AS staff_name, s.position
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN vaccines v ON a.vaccine_id = v.vaccine_id
        LEFT JOIN staff s ON a.staff_id = s.staff_id
        WHERE a.appointment_id = ?";


$appointment = executeSingleResult($sql, [$appointment_id]);

if (!$appointment) {
    echo "<div class='error-box'>❌ Lịch hẹn không tồn tại.</div>";
    require_once(__DIR__ . '/../includes/footer.php');
    exit();
}

$record_sql = "SELECT vr.*, sf.full_name AS doctor_name 
               FROM vaccination_records vr 
               LEFT JOIN staff sf ON vr.staff_id = sf.staff_id 
               WHERE vr.appointment_id = ?";
$record = executeSingleResult($record_sql, [$appointment_id]);
?>


<!-- Main Content -->
<main class="main">
    <div class="main-content">
        <div class="container appointment-detail">

            <div class = "breadcrumb"> 
              <a href="staff/staff_dashboard.php">Bệnh nhân</a> &#8811; 
              <span><?= htmlspecialchars($appointment['patient_name']) ?> </span>
            </div>
            <h2>📋 Chi tiết lịch hẹn </h2>

            <div class="detail-box appointment-info-box">
                <h3> Người tiêm: <?= htmlspecialchars($appointment['patient_name']) ?></h3>
                <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($appointment['phone']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($appointment['email']) ?></p>
                <p><strong>Ngày sinh:</strong> <?= date('d/m/Y', strtotime($appointment['date_of_birth'])) ?></p>
                <p><strong>Giới tính:</strong> <?= htmlspecialchars($appointment['gender']) ?></p>
                <p><strong>CCCD:</strong> <?= htmlspecialchars($appointment['citizen_id']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($appointment['address']) ?></p>
                <p><strong>Liên hệ khẩn cấp:</strong> <?= htmlspecialchars($appointment['emergency_contact_name']) ?> (<?= htmlspecialchars($appointment['emergency_contact_phone']) ?>)</p>
                <p><strong>Tiền sử bệnh:</strong> <?= nl2br(htmlspecialchars($appointment['medical_history'])) ?></p>
                <p><strong>Dị ứng:</strong> <?= nl2br(htmlspecialchars($appointment['allergies'])) ?></p>
            </div>

            <div class="detail-box vaccine-detail-box">
                <h4> Thông tin vaccine</h4>
                <p><strong>Tên vaccine:</strong> <?= htmlspecialchars($appointment['vaccine_name']) ?></p>
                <p><strong>Hãng sản xuất:</strong> <?= htmlspecialchars($appointment['manufacturer']) ?></p>
                <p><strong>Mũi thứ:</strong> <?= $appointment['dose_number'] ?></p>
                <p><strong>Ngày tiêm:</strong> <?= date('d/m/Y', strtotime($appointment['appointment_date'])) ?></p>
                <p><strong>Giờ tiêm:</strong> <?= date('H:i', strtotime($appointment['appointment_time'])) ?></p>
                <p><strong>Trạng thái:</strong> <?= htmlspecialchars($appointment['status']) ?></p>
            </div>

            <div class="detail-box payment-box">
                <h4>Thanh toán</h4>
                <p><strong>Phương thức:</strong> 
                    <?= $appointment['payment_method'] === 'bank' ? 'Chuyển khoản ngân hàng' : 'Tiền mặt tại điểm tiêm' ?>
                </p>
                <p><strong>Trạng thái:</strong> 
                    <?= htmlspecialchars($appointment['payment_status']) ?>
                </p>
            </div>

            <?php if ($appointment['notes']): ?>
                <div class="detail-box notes-box">
                    <h4>📝 Ghi chú của khách hàng</h4>
                    <p><?= nl2br(htmlspecialchars($appointment['notes'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($appointment['staff_name']): ?>
            <div class="detail-box staff-box">
                <h4>👨‍⚕️ Bác sĩ phụ trách</h4>
                <p><strong>Họ tên:</strong> <?= htmlspecialchars($appointment['staff_name']) ?></p>
                <p><strong>Chức vụ:</strong> <?= htmlspecialchars($appointment['position']) ?></p>
            </div>
            <?php endif; ?>

            <?php if ($record): ?>
                <div class="detail-box reaction-record-box">
                <h4>Ghi nhận của bác sĩ</h4>
                <p><strong>Ngày tiêm:</strong> <?= date('d/m/Y', strtotime($record['vaccination_date'])) ?></p>
                <p><strong>Giờ tiêm:</strong> <?= date('H:i', strtotime($record['vaccination_time'])) ?></p>
                <p><strong>Mũi tiêm thứ:</strong> <?= htmlspecialchars($record['dose_number']) ?></p>
                <p><strong>Chiều cao:</strong> <?= htmlspecialchars($record['height_cm']) ?> cm</p>
                <p><strong>Cân nặng:</strong> <?= htmlspecialchars($record['weight']) ?> kg</p>
                <p><strong>Vị trí tiêm:</strong> <?= htmlspecialchars($record['injection_site']) ?></p>
                <p><strong>Tình trạng trước tiêm:</strong> <?= nl2br(htmlspecialchars($record['patient_condition_before'])) ?></p>
                <p><strong>Tình trạng sau tiêm:</strong> <?= nl2br(htmlspecialchars($record['patient_condition_after'])) ?></p>
                <p><strong>Ngày dự kiến mũi kế tiếp:</strong> <?= !empty($record['next_due_date']) ? date('d/m/Y', strtotime($record['next_due_date'])) : '<span class="text-muted">Chưa ghi nhận</span>' ?></p>
                <p><strong>Ghi chú y khoa:</strong> <?= nl2br(htmlspecialchars($record['notes'])) ?></p>
                <p><strong>Bác sĩ thực hiện:</strong> <?= htmlspecialchars($record['doctor_name']) ?></p>
                </div>
            <?php else: ?>
                <div class="text-warning">⚠️ Chưa có ghi nhận y khoa cho lịch hẹn này.</div>
            <?php endif; ?>

            <a href="staff/staff_dashboard.php" class="btn btn-info" style="margin-top: 20px;">← Quay lại</a>
        </div>  


    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>


