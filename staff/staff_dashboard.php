<?php
require_once(__DIR__ . '/../includes/header.php');

// Kiểm tra đăng nhập & quyền

if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] !== 'staff' && $_SESSION['role'] !== 'admin') ) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}
$staff_id = $_SESSION['staff_id'];
if ($staff_id == 0) {
  echo "<p style='color:red;'>Tài khoản nhân viên chưa liên kết hồ sơ staff.</p>";
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'])) {
    $appointment_id = intval(getPOST('appointment_id'));
    $staff_id = $_SESSION['staff_id'];

    // Truy vấn lịch cần xác nhận
    $appointment = executeSingleResult("SELECT * FROM appointments WHERE appointment_id = ?", [$appointment_id]);

    if ($appointment && $appointment['status'] === 'Đã đặt') {
        execute("UPDATE appointments 
                 SET status = 'Đã xác nhận', 
                     staff_id = ?, 
                     updated_at = NOW() 
                 WHERE appointment_id = ?", [$staff_id, $appointment_id]);

        echo "<script>alert('✅ Đã xác nhận lịch hẹn #$appointment_id'); window.location.href='staff/staff_dashboard.php';</script>";
        exit();
    } else {
        echo "<script>alert('⛔ Không thể xác nhận lịch này!'); window.location.href='staff/staff_dashboard.php';</script>";
        exit();
    }
}
?>

<main class="main">
  <div class="main-content">
      <div class="container staff-dashboard">
    
        <div class = "breadcrumb"> 
            <a href="page">Trang chủ</a> &#8811; 
            <span>Bệnh nhân</span>
        </div>

        <h1>🩺 Quản lý tiêm chủng của nhân viên y tế</h1>
    
        <!-- 1. Danh sách lịch tiêm chưa xác nhận -->
        <section>
            <h2>📋 Lịch tiêm đang chờ xác nhận</h2>
            <?php
            $waitingList = executeResult("
                SELECT a.*, p.full_name, v.vaccine_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.patient_id
                JOIN vaccines v ON a.vaccine_id = v.vaccine_id
                WHERE a.status = 'Đã đặt'
            ");
            ?>
            <?php if (!empty($waitingList)): ?>
                <table>
                    <tr>
                        <th>Bệnh nhân</th>
                        <th>Vaccine</th>
                        <th>Ngày</th>
                        <th>Giờ</th>
                        <th>Thao tác</th>
                    </tr>
                    <?php foreach($waitingList as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['full_name']) ?></td>
                        <td><?= htmlspecialchars($item['vaccine_name']) ?></td>
                        <td><?= htmlspecialchars($item['appointment_date']) ?></td>
                        <td><?= date('H:i', strtotime($item['appointment_time'])) ?></td>

                        <td>
                        <form method="POST" action="">
                            <input type="hidden" name="appointment_id" value="<?= $item['appointment_id'] ?>">
                            <button class="btn" type="submit">Xác nhận</button>
                        </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p>Hiện không có lịch hẹn nào đang chờ xác nhận.</p>
            <?php endif; ?>
        </section>
    
        <!-- 2.Lịch tiêm sắp tới -->
        <section>
            <h2>✍️Lịch hẹn tiêm sắp tới</h2>
            <?php
            $upcomingAppointments = executeResult("
                SELECT a.*, p.full_name, p.phone, v.vaccine_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.patient_id
                JOIN vaccines v ON a.vaccine_id = v.vaccine_id
                WHERE a.staff_id = ?
                AND a.status = 'Đã xác nhận'
                AND NOT EXISTS (
                    SELECT 1 FROM vaccination_records vr
                    WHERE vr.appointment_id = a.appointment_id
                )
                ORDER BY a.appointment_date ASC, a.appointment_time ASC
            ", [$staff_id]);
            ?>
            <?php if (!empty($upcomingAppointments)): ?>
            <table class="table table-bordered table-striped">
                <thead>
                <tr>
                    <th>Bệnh nhân</th>
                    <th>Vaccine</th>
                    <th>Ngày</th>
                    <th>Giờ</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($upcomingAppointments as $app): ?>
                <tr>
                    <td><?= htmlspecialchars($app['full_name']) ?></td>
                    <td><?= htmlspecialchars($app['vaccine_name']) ?></td>
                    <td><?= date('d/m/Y', strtotime($app['appointment_date'])) ?></td>
                    <td><?= date('H:i', strtotime($app['appointment_time'])) ?></td>
                    <td>
                    <a href="staff/staff_patient.php?id=<?= $app['appointment_id'] ?>" class="btn btn-detail">
                        Chi tiết
                    </a>
                    <a href="staff/staff_records.php?appointment_id=<?= $app['appointment_id'] ?>" class="btn btn-detail">
                         Ghi nhận sau tiêm
                    </a>
                    </td>
                    
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>Bạn chưa có lịch hẹn nào sắp tới.</p>
            <?php endif; ?>
        </section>
  
        <!-- 3. Danh sách bệnh nhân do mình phụ trách -->
        
            <?php 
                $patientsNeedNextDose = executeResult("
                    SELECT p.*, vr.vaccination_date, vr.dose_number, vr.vaccine_id, vr.appointment_id, v.vaccine_name
                    FROM vaccination_records vr
                    JOIN patients p ON p.patient_id = vr.patient_id
                    JOIN vaccines v ON v.vaccine_id = vr.vaccine_id
                    WHERE vr.staff_id = ?
                    AND NOT EXISTS (
                        SELECT 1 FROM appointments a
                        WHERE a.patient_id = p.patient_id
                            AND a.vaccine_id = vr.vaccine_id
                            AND a.dose_number > vr.dose_number
                            AND a.status != 'Hủy bỏ'
                    )
                    ORDER BY vr.vaccination_date DESC
                ", [$staff_id]);
            
            ?>
        <section>
            <h2>👨Bệnh nhân của tôi</h2>

            <?php if (!empty($patientsNeedNextDose)): ?>
            <table class="table table-bordered table-striped">
                <thead>
                <tr>
                    <th>Họ tên</th>
                    <th>SĐT</th>
                    <th>Vaccine</th>
                    <th>Mũi đã tiêm</th>
                    <th>Ngày tiêm</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($patientsNeedNextDose as $pt): ?>
                <tr>
                    <td><?= htmlspecialchars($pt['full_name']) ?></td>
                    <td><?= htmlspecialchars($pt['phone']) ?></td>
                    <td><?= htmlspecialchars($pt['vaccine_name']) ?></td>
                    <td><?= $pt['dose_number'] ?></td>
                    <td><?= date('d/m/Y', strtotime($pt['vaccination_date'])) ?></td>
                    <td>
                        <a href="staff/staff_patient.php?id=<?= $pt['appointment_id'] ?>" class="btn btn-detail">
                        Chi tiết
                        </a>
                        <a href="page/book_appointment.php?vaccine_id=<?= $pt['vaccine_id'] ?>&dose=<?= $pt['dose_number'] + 1 ?>&patient_id=<?= $pt['patient_id'] ?>" class="btn btn-detail">
                        Đặt mũi tiếp theo
                        </a>
                    </td>
                  
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p>Không có bệnh nhân nào</p>
            <?php endif; ?>
        </section>  
    
    
      </div>
  </div>
</main>

<?php require_once(BASE_PATH . 'includes/footer.php'); ?>


