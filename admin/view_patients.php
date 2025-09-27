<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Kiểm tra xem có ID bệnh nhân không
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: patients.php');
    exit();
}

$patient_id = getGET('id');

// Lấy thông tin bệnh nhân
$patient = DatabaseHelper::executeSingleResult("SELECT * FROM patients WHERE patient_id = ?", [$patient_id]);

if (!$patient) {
    header('Location: patients.php');
    exit();
}

// Lấy danh sách lịch hẹn của bệnh nhân
$appointments = DatabaseHelper::executeResult("
    SELECT a.*, v.vaccine_name, u.full_name as doctor_name
    FROM appointments a
    LEFT JOIN vaccines v ON a.vaccine_id = v.vaccine_id
    LEFT JOIN users u ON a.doctor_id = u.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
", [$patient_id]);

// Lấy lịch sử tiêm chủng
$vaccination_records = DatabaseHelper::executeResult("
    SELECT vr.*, v.vaccine_name, u.full_name as administered_by
    FROM vaccination_records vr
    LEFT JOIN vaccines v ON vr.vaccine_id = v.vaccine_id
    LEFT JOIN users u ON vr.administered_by = u.user_id
    WHERE vr.patient_id = ?
    ORDER BY vr.vaccination_date DESC
", [$patient_id]);

// Hàm tính tuổi
function calculateAge($dateOfBirth) {
    $today = new DateTime();
    $birthDate = new DateTime($dateOfBirth);
    $age = $today->diff($birthDate);
    return $age->y;
}

// Hàm định dạng ngày tháng
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Hàm định dạng giờ
function formatTime($time) {
    return date('H:i', strtotime($time));
}

// Hàm định dạng trạng thái lịch hẹn
function getAppointmentStatus($status) {
    switch ($status) {
        case 'scheduled':
            return '<span class="status-scheduled">Đã đặt lịch</span>';
        case 'completed':
            return '<span class="status-completed">Hoàn thành</span>';
        case 'cancelled':
            return '<span class="status-cancelled">Đã hủy</span>';
        case 'missed':
            return '<span class="status-missed">Bỏ lỡ</span>';
        default:
            return '<span class="status-unknown">Không xác định</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi Tiết Bệnh Nhân - <?php echo htmlspecialchars($patient['full_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .patient-detail-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .patient-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .patient-header h1 {
            margin: 0 0 10px 0;
            font-size: 2.5em;
        }
        
        .patient-header .patient-info {
            display: flex;
            gap: 30px;
            margin-top: 20px;
        }
        
        .patient-header .info-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            font-size: 0.9em;
        }
        
        .info-value {
            color: #333;
            font-size: 1.1em;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-scheduled {
            color: #007bff;
            font-weight: 600;
        }
        
        .status-completed {
            color: #28a745;
            font-weight: 600;
        }
        
        .status-cancelled {
            color: #dc3545;
            font-weight: 600;
        }
        
        .status-missed {
            color: #ffc107;
            font-weight: 600;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
    /*    .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }*/
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-style: italic;
        }
        
        .emergency-contact {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .emergency-contact h4 {
            margin: 0 0 10px 0;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="patient-detail-container">
        <!-- Header với thông tin tóm tắt -->
        <div class="patient-header">
            <h1><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($patient['full_name']); ?></h1>
            <div class="patient-info">
                <div class="info-item">
                    <i class="fas fa-birthday-cake"></i>
                    <span><?php echo calculateAge($patient['date_of_birth']); ?> tuổi</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-venus-mars"></i>
                    <span><?php echo htmlspecialchars($patient['gender']); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-phone"></i>
                    <span><?php echo htmlspecialchars($patient['phone']); ?></span>
                </div>
                <?php if (!empty($patient['emergency_contact_name']) || !empty($patient['emergency_contact_phone'])): ?>
                <div class="info-item">
                    <i class="fas fa-phone-alt"></i>
                    <span>
                        <?php if (!empty($patient['emergency_contact_name'])): ?>
                            <?php echo htmlspecialchars($patient['emergency_contact_name']); ?>
                            <?php if (!empty($patient['emergency_contact_phone'])): ?>
                                - <?php echo htmlspecialchars($patient['emergency_contact_phone']); ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php echo htmlspecialchars($patient['emergency_contact_phone']); ?>
                        <?php endif; ?>
                    </span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Tham gia: <?php echo formatDate($patient['created_at']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Nút thao tác -->
        <div class="action-buttons">
            <a href="patients.php?action=edit&id=<?php echo $patient['patient_id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Chỉnh sửa
            </a>
            <!-- <a href="appointments.php?action=add&patient_id=<?php echo $patient['patient_id']; ?>" class="btn btn-success">
                <i class="fas fa-calendar-plus"></i> Đặt lịch hẹn
            </a> -->
            <a href="patients.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Quay lại
            </a>
        </div>
        
        <!-- Thông tin chi tiết bệnh nhân -->
        <div class="detail-section">
            <h3 class="section-title"><i class="fas fa-user"></i> Thông Tin Cá Nhân</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Họ và tên:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['full_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Ngày sinh:</span>
                    <span class="info-value"><?php echo formatDate($patient['date_of_birth']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Giới tính:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['gender']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Số điện thoại:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['phone']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Số CCCD:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['citizen_id']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Địa chỉ:</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['address']); ?></span>
                </div>
            </div>
            
            <?php if (!empty($patient['emergency_contact_name']) || !empty($patient['emergency_contact_phone'])): ?>
            <div class="emergency-contact">
                <h4><i class="fas fa-exclamation-triangle"></i> Liên hệ khẩn cấp</h4>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Tên người liên hệ:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['emergency_contact_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Số điện thoại:</span>
                        <span class="info-value"><?php echo htmlspecialchars($patient['emergency_contact_phone']); ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Thông tin y tế -->
        <div class="detail-section">
            <h3 class="section-title"><i class="fas fa-heartbeat"></i> Thông Tin Y Tế</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Tiền sử bệnh:</span>
                    <span class="info-value"><?php echo !empty($patient['medical_history']) ? nl2br(htmlspecialchars($patient['medical_history'])) : 'Không có'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Dị ứng:</span>
                    <span class="info-value"><?php echo !empty($patient['allergies']) ? nl2br(htmlspecialchars($patient['allergies'])) : 'Không có'; ?></span>
                </div>
            </div>
        </div>
        
        <!-- Lịch hẹn -->
        <div class="detail-section">
            <h3 class="section-title"><i class="fas fa-calendar-alt"></i> Lịch Hẹn</h3>
            <?php if (!empty($appointments)): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ngày hẹn</th>
                            <th>Giờ hẹn</th>
                            <th>Vaccine</th>
                            <th>Bác sĩ</th>
                            <th>Trạng thái</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?php echo formatDate($appointment['appointment_date']); ?></td>
                            <td><?php echo formatTime($appointment['appointment_time']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['vaccine_name']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                            <td><?php echo getAppointmentStatus($appointment['status']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['notes']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data">
                <i class="fas fa-calendar-times" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                <p>Chưa có lịch hẹn nào</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Lịch sử tiêm chủng -->
        <div class="detail-section">
            <h3 class="section-title"><i class="fas fa-syringe"></i> Lịch Sử Tiêm Chủng</h3>
            <?php if (!empty($vaccination_records)): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ngày tiêm</th>
                            <th>Vaccine</th>
                            <th>Liều</th>
                            <th>Lô vaccine</th>
                            <th>Người tiêm</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vaccination_records as $record): ?>
                        <tr>
                            <td><?php echo formatDate($record['vaccination_date']); ?></td>
                            <td><?php echo htmlspecialchars($record['vaccine_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['dose_number']); ?></td>
                            <td><?php echo htmlspecialchars($record['batch_number']); ?></td>
                            <td><?php echo htmlspecialchars($record['administered_by']); ?></td>
                            <td><?php echo htmlspecialchars($record['notes']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-data">
                <i class="fas fa-syringe" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                <p>Chưa có lịch sử tiêm chủng</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>