<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

date_default_timezone_set('Asia/Ho_Chi_Minh');

// Lấy patient_id từ URL
$patient_id = getGET('patient_id');
$patient = null;
$vaccinationHistory = [];
$message = '';
$messageType = '';

// Nếu có patient_id, lấy thông tin bệnh nhân và lịch sử tiêm
if ($patient_id) {
    // Lấy thông tin bệnh nhân
    $patient = DatabaseHelper::executeSingleResult("SELECT * FROM patients WHERE patient_id = ?", [$patient_id]);
    
    if ($patient) {
        // Lấy lịch sử tiêm chủng
        $sql = "SELECT vr.*, v.vaccine_name, s.full_name as staff_name 
                FROM vaccination_records vr 
                LEFT JOIN vaccines v ON vr.vaccine_id = v.vaccine_id 
                LEFT JOIN staff s ON vr.staff_id = s.staff_id 
                WHERE vr.patient_id = ? 
                ORDER BY vr.vaccination_date DESC, vr.vaccination_time DESC";
        $vaccinationHistory = DatabaseHelper::executeResult($sql, [$patient_id]);
    } else {
        $message = 'Không tìm thấy bệnh nhân!';
        $messageType = 'error';
    }
}

// Xử lý form tìm kiếm
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $searchPatientId = getPOST('patient_id');
    $searchCitizenId = getPOST('citizen_id');
    $searchPhone = getPOST('phone');
    
    $searchSql = "SELECT * FROM patients WHERE 1=1";
    $searchParams = [];
    
    if (!empty($searchPatientId)) {
        $searchSql .= " AND patient_id = ?";
        $searchParams[] = $searchPatientId;
    } elseif (!empty($searchCitizenId)) {
        $searchSql .= " AND citizen_id = ?";
        $searchParams[] = $searchCitizenId;
    } elseif (!empty($searchPhone)) {
        $searchSql .= " AND phone = ?";
        $searchParams[] = $searchPhone;
    }
    
    if (!empty($searchParams)) {
        $searchResult = DatabaseHelper::executeSingleResult($searchSql, $searchParams);
        if ($searchResult) {
            // Redirect để hiển thị kết quả
            header("Location: vaccination_history.php?patient_id=" . $searchResult['patient_id']);
            exit();
        } else {
            $message = 'Không tìm thấy bệnh nhân với thông tin đã nhập!';
            $messageType = 'error';
        }
    } else {
        $message = 'Vui lòng nhập ít nhất một thông tin để tìm kiếm!';
        $messageType = 'error';
    }
}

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

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử tiêm chủng - Quản lý tiêm chủng</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        
        body {
            background-color: #f4f4f4;
            min-height: 100vh;
        }
        
        .content {
            margin-left: 220px;
            padding: 110px 20px 20px 20px;
            flex-grow: 1;
        }
        
        .page-title {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .alert.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .search-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .search-title {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .form-group input {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        
        .patient-info-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .patient-info-header {
            background: linear-gradient(90deg, #3498db, #2980b9);
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .patient-info-content {
            padding: 25px;
        }
        
        .patient-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .patient-detail {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .patient-detail strong {
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .patient-detail span {
            color: #555;
            font-size: 15px;
        }
        
        .patient-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .vaccination-history-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .vaccination-history-header {
            background: linear-gradient(90deg, #27ae60, #219a52);
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .vaccination-history-content {
            padding: 25px;
        }
        
        .vaccination-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .vaccination-table th,
        .vaccination-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .vaccination-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .vaccination-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .vaccine-name {
            font-weight: bold;
            color: #27ae60;
        }
        
        .dose-badge {
            background: #3498db;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .staff-name {
            color: #e67e22;
            font-weight: 500;
        }
        
        .no-records {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 16px;
        }
        
        .no-records .icon {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        .gender-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .gender-male {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .gender-female {
            background-color: #fce4ec;
            color: #c2185b;
        }
        
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 20px 10px;
            }
            
            .search-form {
                grid-template-columns: 1fr;
            }
            
            .patient-details {
                grid-template-columns: 1fr;
            }
            
            .vaccination-table {
                font-size: 12px;
            }
            
            .vaccination-table th,
            .vaccination-table td {
                padding: 8px 5px;
            }
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>

<div class="content">
    <h1 class="page-title">Lịch Sử Tiêm Chủng</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form tìm kiếm (chỉ hiển thị khi chưa có patient_id) -->
    <?php if (!$patient_id || !$patient): ?>
    <div class="search-container">
        <h2 class="search-title">Tìm Kiếm Bệnh Nhân</h2>
        <form method="POST" class="search-form">
            <div class="form-group">
                <label for="patient_id">Mã bệnh nhân</label>
                <input type="number" id="patient_id" name="patient_id" placeholder="Nhập mã bệnh nhân">
            </div>
            <div class="form-group">
                <label for="citizen_id">Số CCCD/CMND</label>
                <input type="text" id="citizen_id" name="citizen_id" placeholder="Nhập số CCCD/CMND">
            </div>
            <div class="form-group">
                <label for="phone">Số điện thoại</label>
                <input type="tel" id="phone" name="phone" placeholder="Nhập số điện thoại">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Thông tin bệnh nhân và lịch sử tiêm -->
    <?php if ($patient): ?>
    <div class="patient-info-container">
        <div class="patient-info-header">
            👤 Thông tin bệnh nhân
        </div>
        <div class="patient-info-content">
            <div style="display: flex; align-items: center; margin-bottom: 20px;">
                <div class="patient-avatar">
                    <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                </div>
                <div style="margin-left: 15px;">
                    <h3 style="color: #2c3e50; margin-bottom: 5px;"><?php echo htmlspecialchars($patient['full_name']); ?></h3>
                    <p style="color: #666; margin: 0;">Mã BN: <?php echo $patient['patient_id']; ?></p>
                </div>
            </div>
            
            <div class="patient-details">
                <div class="patient-detail">
                    <strong>Ngày sinh:</strong>
                    <span><?php echo formatDate($patient['date_of_birth']); ?> (<?php echo calculateAge($patient['date_of_birth']); ?> tuổi)</span>
                </div>
                <div class="patient-detail">
                    <strong>Giới tính:</strong>
                    <span>
                        <span class="gender-badge <?php echo $patient['gender'] == 'Nam' ? 'gender-male' : 'gender-female'; ?>">
                            <?php echo $patient['gender']; ?>
                        </span>
                    </span>
                </div>
                <div class="patient-detail">
                    <strong>Số điện thoại:</strong>
                    <span><?php echo $patient['phone'] ? htmlspecialchars($patient['phone']) : 'Chưa cập nhật'; ?></span>
                </div>
                <div class="patient-detail">
                    <strong>Email:</strong>
                    <span><?php echo $patient['email'] ? htmlspecialchars($patient['email']) : 'Chưa cập nhật'; ?></span>
                </div>
                <div class="patient-detail">
                    <strong>Số CCCD/CMND:</strong>
                    <span><?php echo $patient['citizen_id'] ? htmlspecialchars($patient['citizen_id']) : 'Chưa cập nhật'; ?></span>
                </div>
                <div class="patient-detail">
                    <strong>Địa chỉ:</strong>
                    <span><?php echo $patient['address'] ? htmlspecialchars($patient['address']) : 'Chưa cập nhật'; ?></span>
                </div>
            </div>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="patients.php" class="btn btn-secondary">← Quay lại danh sách bệnh nhân</a>
                <a href="vaccination_history.php" class="btn btn-primary">Tìm bệnh nhân khác</a>
            </div>
        </div>
    </div>

    <div class="vaccination-history-container">
        <div class="vaccination-history-header">
            📋 Lịch sử tiêm chủng (<?php echo count($vaccinationHistory); ?> lần tiêm)
        </div>
        <div class="vaccination-history-content">
            <?php if (empty($vaccinationHistory)): ?>
                <div class="no-records">
                    <div class="icon">📋</div>
                    <div>Chưa có lịch sử tiêm chủng nào</div>
                    <p style="margin-top: 10px; color: #888;">Bệnh nhân chưa thực hiện tiêm chủng tại hệ thống</p>
                </div>
            <?php else: ?>
                <table class="vaccination-table">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Ngày tiêm</th>
                            <th>Tên vaccine</th>
                            <th>Mũi số</th>
                            <th>Vị trí tiêm</th>
                            <th>Nhân viên</th>
                            <th>Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vaccinationHistory as $index => $record): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <?php echo formatDate($record['vaccination_date']); ?>
                                    <?php if ($record['vaccination_time']): ?>
                                        <br><small style="color: #666;"><?php echo formatTime($record['vaccination_time']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="vaccine-name"><?php echo htmlspecialchars($record['vaccine_name']); ?></td>
                                <td><span class="dose-badge">Mũi <?php echo $record['dose_number']; ?></span></td>
                                <td><?php echo htmlspecialchars($record['injection_site']); ?></td>
                                <td class="staff-name"><?php echo htmlspecialchars($record['staff_name']); ?></td>
                                <td><?php echo $record['notes'] ? htmlspecialchars($record['notes']) : 'Không có ghi chú'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Tự động ẩn alert sau 3 giây
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.display = 'none';
    });
}, 3000);

// Xử lý form tìm kiếm - chỉ cho phép nhập một trường
document.addEventListener('DOMContentLoaded', function() {
    const patientIdInput = document.getElementById('patient_id');
    const citizenIdInput = document.getElementById('citizen_id');
    const phoneInput = document.getElementById('phone');
    
    if (patientIdInput && citizenIdInput && phoneInput) {
        function clearOtherInputs(currentInput) {
            if (currentInput === patientIdInput) {
                citizenIdInput.value = '';
                phoneInput.value = '';
            } else if (currentInput === citizenIdInput) {
                patientIdInput.value = '';
                phoneInput.value = '';
            } else if (currentInput === phoneInput) {
                patientIdInput.value = '';
                citizenIdInput.value = '';
            }
        }
        
        patientIdInput.addEventListener('input', () => clearOtherInputs(patientIdInput));
        citizenIdInput.addEventListener('input', () => clearOtherInputs(citizenIdInput));
        phoneInput.addEventListener('input', () => clearOtherInputs(phoneInput));
    }
});
</script>
</body>
</html>