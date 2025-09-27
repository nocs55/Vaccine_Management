<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý thêm nhân viên mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_staff'])) {
    $full_name = getPOST('full_name');
    $employee_code = getPOST('employee_code');
    $position = getPOST('position');
    $phone = getPOST('phone');
    $email = getPOST('email');
    $qualification = getPOST('qualification');
    $hire_date = getPOST('hire_date');
    $introduce = getPOST('introduce');
    $experience = getPOST('experience');
    $img = getPOST('img');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Kiểm tra mã nhân viên đã tồn tại chưa
    $checkCode = executeSingleResult("SELECT staff_id FROM staff WHERE employee_code = ?", [$employee_code]);
    if ($checkCode) {
        $message = 'Mã nhân viên đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "INSERT INTO staff (full_name, employee_code, position, phone, email, qualification, hire_date, introduce, experience, img, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $result = execute($sql, [$full_name, $employee_code, $position, $phone, $email, $qualification, $hire_date, $introduce, $experience, $img, $is_active]);
        
        if ($result) {
            $message = 'Thêm nhân viên thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm nhân viên!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật nhân viên
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_staff'])) {
    $staff_id = getPOST('staff_id');
    $full_name = getPOST('full_name');
    $employee_code = getPOST('employee_code');
    $position = getPOST('position');
    $phone = getPOST('phone');
    $email = getPOST('email');
    $qualification = getPOST('qualification');
    $hire_date = getPOST('hire_date');
    $introduce = getPOST('introduce');
    $experience = getPOST('experience');
    $img = getPOST('img');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Kiểm tra mã nhân viên đã tồn tại chưa (trừ nhân viên hiện tại)
    $checkCode = executeSingleResult("SELECT staff_id FROM staff WHERE employee_code = ? AND staff_id != ?", [$employee_code, $staff_id]);
    if ($checkCode) {
        $message = 'Mã nhân viên đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "UPDATE staff SET full_name = ?, employee_code = ?, position = ?, phone = ?, email = ?, 
                qualification = ?, hire_date = ?, introduce = ?, experience = ?, img = ?, is_active = ? 
                WHERE staff_id = ?";
        $result = execute($sql, [$full_name, $employee_code, $position, $phone, $email, $qualification, 
                                $hire_date, $introduce, $experience, $img, $is_active, $staff_id]);
        
        if ($result) {
            $message = 'Cập nhật nhân viên thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật nhân viên!';
            $messageType = 'error';
        }
    }
}

// Xử lý xóa nhân viên
if ($action == 'delete' && isset($_GET['id'])) {
    $staff_id = getGET('id');
    
    // Kiểm tra xem nhân viên có liên kết với user không
    $checkUser = executeSingleResult("SELECT user_id FROM users WHERE staff_id = ?", [$staff_id]);
    if ($checkUser) {
        $message = 'Không thể xóa nhân viên đã được liên kết với tài khoản người dùng!';
        $messageType = 'error';
    } else {
        $sql = "DELETE FROM staff WHERE staff_id = ?";
        $result = execute($sql, [$staff_id]);
        
        if ($result) {
            $message = 'Xóa nhân viên thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi xóa nhân viên!';
            $messageType = 'error';
        }
    }
}

// Lấy danh sách nhân viên
$sql = "SELECT * FROM staff ORDER BY staff_id DESC";
$staffList = executeResult($sql);

// Lấy thông tin nhân viên để edit
$editStaff = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $staff_id = getGET('id');
    $editStaff = executeSingleResult("SELECT * FROM staff WHERE staff_id = ?", [$staff_id]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Nhân Viên - Admin</title>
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
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
            transform: scale(1.2);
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
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background-color: #138496;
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
        .staff-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: #000;
        }
        .staff-detail {
            line-height: 1.6;
        }
        .staff-detail h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }
        .staff-detail p {
            margin-bottom: 10px;
        }
        .staff-detail .label {
            font-weight: bold;
            color: #34495e;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Nhân Viên</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa nhân viên -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $editStaff ? 'Sửa Thông Tin Nhân Viên' : 'Thêm Nhân Viên Mới'; ?>
        </h2>
        <form method="POST" action="">
            <?php if ($editStaff): ?>
                <input type="hidden" name="staff_id" value="<?php echo $editStaff['staff_id']; ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Họ và tên *</label>
                    <input type="text" id="full_name" name="full_name" required 
                           value="<?php echo $editStaff ? $editStaff['full_name'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="employee_code">Mã nhân viên *</label>
                    <input type="text" id="employee_code" name="employee_code" required 
                           value="<?php echo $editStaff ? $editStaff['employee_code'] : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="position">Chức vụ *</label>
                    <input type="text" id="position" name="position" required 
                           value="<?php echo $editStaff ? $editStaff['position'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="qualification">Trình độ</label>
                    <input type="text" id="qualification" name="qualification" 
                           value="<?php echo $editStaff ? $editStaff['qualification'] : ''; ?>">
                </div>
            </div>
            
            <div class="form-row-3">
                <div class="form-group">
                    <label for="phone">Số điện thoại</label>
                    <input type="tel" id="phone" name="phone" 
                           value="<?php echo $editStaff ? $editStaff['phone'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo $editStaff ? $editStaff['email'] : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="hire_date">Ngày vào làm *</label>
                    <input type="date" id="hire_date" name="hire_date" required 
                           value="<?php echo $editStaff ? $editStaff['hire_date'] : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="img">Đường dẫn ảnh</label>
                <input type="text" id="img" name="img" 
                       value="<?php echo $editStaff ? $editStaff['img'] : ''; ?>"
                       placeholder="assets/images/staffs/ten-hinh.jpg">
            </div>
            
            <div class="form-group">
                <label for="introduce">Giới thiệu</label>
                <textarea id="introduce" name="introduce"><?php echo $editStaff ? $editStaff['introduce'] : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="experience">Kinh nghiệm</label>
                <textarea id="experience" name="experience"><?php echo $editStaff ? $editStaff['experience'] : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" 
                           <?php echo (!$editStaff || $editStaff['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active">Đang hoạt động</label>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="<?php echo $editStaff ? 'update_staff' : 'add_staff'; ?>" class="btn btn-primary">
                    <?php echo $editStaff ? 'Cập Nhật' : 'Thêm Mới'; ?>
                </button>
                <?php if ($editStaff): ?>
                    <a href="staff.php" class="btn btn-secondary">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách nhân viên -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Nhân Viên (<?php echo count($staffList); ?> nhân viên)
        </div>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Ảnh</th>
                    <th>Họ tên</th>
                    <th>Mã NV</th>
                    <th>Chức vụ</th>
                    <th>Liên hệ</th>
                    <th>Ngày vào</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php $stt = 1; ?>
                <?php foreach ($staffList as $staff): ?>
                <tr>
                    <td><?php echo $stt++; ?></td>
                    <td>
                        <?php if ($staff['img']): ?>
                            <img src="../<?php echo $staff['img']; ?>" alt="Avatar" class="staff-avatar"
                                 onerror="this.src='../assets/images/default-avatar.jpg'">
                        <?php else: ?>
                            <img src="../assets/images/default-avatar.jpg" alt="Avatar" class="staff-avatar">
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo $staff['full_name']; ?></strong>
                        <?php if ($staff['qualification']): ?>
                            <br><small><?php echo $staff['qualification']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td><strong><?php echo $staff['employee_code']; ?></strong></td>
                    <td><?php echo $staff['position']; ?></td>
                    <td>
                        <?php if ($staff['phone']): ?>
                            <?php echo $staff['phone']; ?><br>
                        <?php endif; ?>
                        <?php if ($staff['email']): ?>
                            <small><?php echo $staff['email']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($staff['hire_date'])); ?></td>
                    <td>
                        <span class="status-badge <?php echo $staff['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo $staff['is_active'] ? 'Hoạt động' : 'Tạm nghỉ'; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button onclick="viewStaff(<?php echo $staff['staff_id']; ?>)" class="btn btn-info">Chi tiết</button>
                            <a href="staff.php?action=edit&id=<?php echo $staff['staff_id']; ?>" class="btn btn-warning">Sửa</a>
                            <a href="staff.php?action=delete&id=<?php echo $staff['staff_id']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Bạn có chắc muốn xóa nhân viên này?')">Xóa</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal chi tiết nhân viên -->
<div id="staffModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeStaffModal()">&times;</span>
        <div id="staffDetail"></div>
    </div>
</div>

<script>
function viewStaff(staffId) {
    // Tìm thông tin nhân viên từ dữ liệu PHP
    const staffData = <?php echo json_encode($staffList); ?>;
    const staff = staffData.find(s => s.staff_id == staffId);
    
    if (staff) {
        let html = `
            <div class="staff-detail">
                <h2 style="text-align: center; margin-bottom: 20px; color: #2c3e50;">
                    ${staff.full_name}
                </h2>
                
                <div style="text-align: center; margin-bottom: 20px;">
                    ${staff.img ? 
                        `<img src="../${staff.img}" alt="Avatar" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;" onerror="this.src='../assets/images/default-avatar.jpg'">` :
                        `<img src="../assets/images/default-avatar.jpg" alt="Avatar" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">`
                    }
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <p><span class="label">Mã nhân viên:</span> ${staff.employee_code}</p>
                        <p><span class="label">Chức vụ:</span> ${staff.position}</p>
                        <p><span class="label">Trình độ:</span> ${staff.qualification || 'Chưa cập nhật'}</p>
                    </div>
                    <div>
                        <p><span class="label">Điện thoại:</span> ${staff.phone || 'Chưa cập nhật'}</p>
                        <p><span class="label">Email:</span> ${staff.email || 'Chưa cập nhật'}</p>
                        <p><span class="label">Ngày vào làm:</span> ${new Date(staff.hire_date).toLocaleDateString('vi-VN')}</p>
                    </div>
                </div>
                
                ${staff.introduce ? `
                    <h3>Giới thiệu</h3>
                    <p style="text-align: justify; margin-bottom: 20px;">${staff.introduce.replace(/\n/g, '<br>')}</p>
                ` : ''}
                
                ${staff.experience ? `
                    <h3>Kinh nghiệm</h3>
                    <p style="text-align: justify; margin-bottom: 20px;">${staff.experience.replace(/\n/g, '<br>')}</p>
                ` : ''}
                
                <p><span class="label">Trạng thái:</span> 
                    <span class="status-badge ${staff.is_active == 1 ? 'status-active' : 'status-inactive'}">
                        ${staff.is_active == 1 ? 'Đang hoạt động' : 'Tạm nghỉ'}
                    </span>
                </p>
                <p><span class="label">Ngày tạo:</span> ${new Date(staff.created_at).toLocaleString('vi-VN')}</p>
            </div>
        `;
        
        document.getElementById('staffDetail').innerHTML = html;
        document.getElementById('staffModal').style.display = 'block';
    }
}

function closeStaffModal() {
    document.getElementById('staffModal').style.display = 'none';
}

// Đóng modal khi click bên ngoài
window.onclick = function(event) {
    var modal = document.getElementById('staffModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>