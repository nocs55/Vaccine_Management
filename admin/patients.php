<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý thêm bệnh nhân mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_patient'])) {
    $full_name = getPOST('full_name');
    $date_of_birth = getPOST('date_of_birth');
    $gender = getPOST('gender');
    $phone = getPOST('phone');
    $email = getPOST('email');
    $address = getPOST('address');
    $citizen_id = getPOST('citizen_id');
    $emergency_contact_name = getPOST('emergency_contact_name');
    $emergency_contact_phone = getPOST('emergency_contact_phone');
    $medical_history = getPOST('medical_history');
    $allergies = getPOST('allergies');
    
    // Kiểm tra CCCD đã tồn tại chưa (nếu có)
    if (!empty($citizen_id)) {
        $checkCitizenId = DatabaseHelper::executeSingleResult("SELECT patient_id FROM patients WHERE citizen_id = ?", [$citizen_id]);
        if ($checkCitizenId) {
            $message = 'Số CCCD đã tồn tại trong hệ thống!';
            $messageType = 'error';
        }
    }
    
    if (empty($message)) {
        $sql = "INSERT INTO patients (
            full_name, date_of_birth, gender, phone, email, address, citizen_id,
            emergency_contact_name, emergency_contact_phone, medical_history, allergies
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $result = DatabaseHelper::execute($sql, [
            $full_name, $date_of_birth, $gender, $phone, $email, $address, $citizen_id, 
            $emergency_contact_name, $emergency_contact_phone, $medical_history, $allergies
        ]);
        
        if ($result) {
            $message = 'Thêm bệnh nhân thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm bệnh nhân!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật bệnh nhân
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_patient'])) {
    $patient_id = getPOST('patient_id');
    $full_name = getPOST('full_name');
    $date_of_birth = getPOST('date_of_birth');
    $gender = getPOST('gender');
    $phone = getPOST('phone');
    $email = getPOST('email');
    $address = getPOST('address');
    $citizen_id = getPOST('citizen_id');
    $emergency_contact_name = getPOST('emergency_contact_name');
    $emergency_contact_phone = getPOST('emergency_contact_phone');
    $medical_history = getPOST('medical_history');
    $allergies = getPOST('allergies');
    
    // Kiểm tra CCCD đã tồn tại chưa (trừ bệnh nhân hiện tại)
    if (!empty($citizen_id)) {
        $checkCitizenId = DatabaseHelper::executeSingleResult("SELECT patient_id FROM patients WHERE citizen_id = ? AND patient_id != ?", [$citizen_id, $patient_id]);
        if ($checkCitizenId) {
            $message = 'Số CCCD đã tồn tại trong hệ thống!';
            $messageType = 'error';
        }
    }
    
    if (empty($message)) {
        $sql = "UPDATE patients SET 
            full_name = ?, date_of_birth = ?, gender = ?, phone = ?, email = ?, address = ?, 
            citizen_id = ?, emergency_contact_name = ?, emergency_contact_phone = ?, 
            medical_history = ?, allergies = ? 
        WHERE patient_id = ?";
        
        $result = DatabaseHelper::execute($sql, [
            $full_name, $date_of_birth, $gender, $phone, $email, $address, $citizen_id, 
            $emergency_contact_name, $emergency_contact_phone, $medical_history, $allergies, $patient_id
        ]);
        
        if ($result) {
            $message = 'Cập nhật bệnh nhân thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật bệnh nhân!';
            $messageType = 'error';
        }
    }
}

// Xử lý xóa bệnh nhân
if ($action == 'delete' && isset($_GET['id'])) {
    $patient_id = getGET('id');
    
    // Kiểm tra xem bệnh nhân có lịch hẹn hay hồ sơ tiêm chủng không
    $checkAppointments = DatabaseHelper::executeSingleResult("SELECT COUNT(*) as count FROM appointments WHERE patient_id = ?", [$patient_id]);
    $checkRecords = DatabaseHelper::executeSingleResult("SELECT COUNT(*) as count FROM vaccination_records WHERE patient_id = ?", [$patient_id]);
    
    if ($checkAppointments['count'] > 0 || $checkRecords['count'] > 0) {
        $message = "Không thể xóa bệnh nhân này vì đã có lịch hẹn hoặc hồ sơ tiêm chủng!";
        $messageType = 'error';
    } else {
        $sql = "DELETE FROM patients WHERE patient_id = ?";
        $result = DatabaseHelper::execute($sql, [$patient_id]);
        
        if ($result) {
            $message = 'Xóa bệnh nhân thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi xóa bệnh nhân!';
            $messageType = 'error';
        }
    }
}

// Xử lý tìm kiếm
$search = getGET('search');
$searchCondition = '';
$params = [];

if (!empty($search)) {
    $searchCondition = "WHERE full_name LIKE ? OR phone LIKE ? OR citizen_id LIKE ? OR email LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

// Lấy danh sách bệnh nhân
$sql = "SELECT * FROM patients $searchCondition ORDER BY created_at DESC";
$patientList = DatabaseHelper::executeResult($sql, $params);

// Lấy thông tin bệnh nhân để edit
$editPatient = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $patient_id = getGET('id');
    $editPatient = DatabaseHelper::executeSingleResult("SELECT * FROM patients WHERE patient_id = ?", [$patient_id]);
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
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Bệnh Nhân - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }
        body {
            min-height: 100vh;
            background-color: #f4f4f4;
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
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .form-title {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
        }
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .search-box {
            position: relative;
            max-width: 400px;
        }
        .search-box input {
            padding-left: 40px;
        }
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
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
        .btn-success {
            background-color: #27ae60;
            color: white;
        }
        .btn-success:hover {
            background-color: #219a52;
        }
        .btn-warning {
            background-color: #f39c12;
            color: white;
        }
        .btn-warning:hover {
            background-color: #e67e22;
        }
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c0392b;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background-color: #138496;
        }
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .table-header {
            background: linear-gradient(90deg, #3498db, #2980b9);
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        tr:hover {
            background-color: #f8f9fa;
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
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .patient-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 10px;
        }
        .patient-info {
            display: flex;
            align-items: center;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Bệnh Nhân</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Thanh tìm kiếm -->
    <div class="search-container">
        <div class="search-box">
            <form method="GET" action="">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Tìm kiếm bệnh nhân (tên, SĐT, CCCD, email)..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </form>
        </div>
    </div>

    <!-- Form thêm/sửa bệnh nhân -->
<div class="form-container">
    <h2 class="form-title">
        <?php echo $editPatient ? 'Sửa Thông Tin Bệnh Nhân' : 'Thêm Bệnh Nhân Mới'; ?>
    </h2>
    <form method="POST" action="">
        <?php if ($editPatient): ?>
            <input type="hidden" name="patient_id" value="<?php echo $editPatient['patient_id']; ?>">
        <?php endif; ?>
        
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Họ và tên *</label>
                <input type="text" id="full_name" name="full_name" required 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['full_name']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="date_of_birth">Ngày sinh *</label>
                <input type="date" id="date_of_birth" name="date_of_birth" required 
                       value="<?php echo $editPatient ? $editPatient['date_of_birth'] : ''; ?>">
            </div>
        </div>
        
        <div class="form-row-3">
            <div class="form-group">
                <label for="gender">Giới tính *</label>
                <select id="gender" name="gender" required>
                    <option value="">-- Chọn giới tính --</option>
                    <option value="Nam" <?php echo ($editPatient && $editPatient['gender'] == 'Nam') ? 'selected' : ''; ?>>Nam</option>
                    <option value="Nữ" <?php echo ($editPatient && $editPatient['gender'] == 'Nữ') ? 'selected' : ''; ?>>Nữ</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="phone">Số điện thoại</label>
                <input type="tel" id="phone" name="phone" 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['phone']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="citizen_id">Số CCCD</label>
                <input type="text" id="citizen_id" name="citizen_id" 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['citizen_id']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['email']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Địa chỉ</label>
            <textarea id="address" name="address"><?php echo $editPatient ? htmlspecialchars($editPatient['address']) : ''; ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="emergency_contact_name">Người liên hệ khẩn cấp</label>
                <input type="text" id="emergency_contact_name" name="emergency_contact_name" 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['emergency_contact_name']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="emergency_contact_phone">SĐT khẩn cấp</label>
                <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" 
                       value="<?php echo $editPatient ? htmlspecialchars($editPatient['emergency_contact_phone']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="medical_history">Tiền sử bệnh</label>
            <textarea id="medical_history" name="medical_history"><?php echo $editPatient ? htmlspecialchars($editPatient['medical_history']) : ''; ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="allergies">Dị ứng</label>
            <textarea id="allergies" name="allergies"><?php echo $editPatient ? htmlspecialchars($editPatient['allergies']) : ''; ?></textarea>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <button type="submit" name="<?php echo $editPatient ? 'update_patient' : 'add_patient'; ?>" class="btn btn-primary">
                <?php echo $editPatient ? 'Cập Nhật' : 'Thêm Mới'; ?>
            </button>
            <?php if ($editPatient): ?>
                <a href="patients.php" class="btn btn-secondary">Hủy</a>
            <?php endif; ?>
        </div>
    </form>
</div>

    <!-- Bảng danh sách bệnh nhân -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Bệnh Nhân (<?php echo count($patientList); ?> bệnh nhân)
        </div>
        
        <?php if (empty($patientList)): ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h5>Không có bệnh nhân nào</h5>
                <p>
                    <?php if (!empty($search)): ?>
                        Không tìm thấy bệnh nhân nào phù hợp với từ khóa "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    <?php else: ?>
                        Hiện tại chưa có bệnh nhân nào trong hệ thống
                    <?php endif; ?>
                </p>
                <?php if (!empty($search)): ?>
                    <a href="patients.php" class="btn btn-primary">Xem tất cả</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Bệnh nhân</th>
                        <th>Ngày sinh</th>
                        <th>Giới tính</th>
                        <th>Liên hệ</th>
                        <th>CCCD</th>
                        <th>Ngày tạo</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patientList as $patient): ?>
                        <tr>
                            <td><?php echo $patient['patient_id']; ?></td>
                            <td>
                                <div class="patient-info">
                                    <div class="patient-avatar">
                                        <?php echo strtoupper(substr($patient['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong>
                                        <br><small><?php echo calculateAge($patient['date_of_birth']); ?> tuổi</small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo formatDate($patient['date_of_birth']); ?></td>
                            <td>
                                <span class="gender-badge <?php echo $patient['gender'] == 'Nam' ? 'gender-male' : 'gender-female'; ?>">
                                    <?php echo $patient['gender']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($patient['phone']): ?>
                                    <div><i class="fas fa-phone"></i> <?php echo $patient['phone']; ?></div>
                                <?php endif; ?>
                                <?php if ($patient['email']): ?>
                                    <div><i class="fas fa-envelope"></i> <?php echo $patient['email']; ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $patient['citizen_id'] ? htmlspecialchars($patient['citizen_id']) : '<em>Chưa có</em>'; ?>
                            </td>
                            <td><?php echo formatDate($patient['created_at']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="view_patients.php?id=<?php echo $patient['patient_id']; ?>" 
                                       class="btn btn-info">Chi tiết</a>
                                    <a href="patients.php?action=edit&id=<?php echo $patient['patient_id']; ?>" 
                                       class="btn btn-warning">Sửa</a>
                                    <a href="vaccination_history.php?patient_id=<?php echo $patient['patient_id']; ?>" 
                                       class="btn btn-success">Lịch sử tiêm</a>
                                    <a href="patients.php?action=delete&id=<?php echo $patient['patient_id']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa bệnh nhân này?')">Xóa</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
// Tự động submit form tìm kiếm khi nhập
document.querySelector('input[name="search"]').addEventListener('input', function() {
    clearTimeout(this.searchTimeout);
    this.searchTimeout = setTimeout(() => {
        this.closest('form').submit();
    }, 500);
});

// Tự động ẩn alert sau 3 giây
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.display = 'none';
    });
}, 3000);
</script>
</body>
</html>