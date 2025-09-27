<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý thêm user mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = getPOST('username');
    $password = getPOST('password');
    $staff_id = getPOST('staff_id');
    $role = getPOST('role');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Kiểm tra username đã tồn tại chưa
    $checkUser = executeSingleResult("SELECT user_id FROM users WHERE username = ?", [$username]);
    if ($checkUser) {
        $message = 'Tên đăng nhập đã tồn tại!';
        $messageType = 'error';
    } else {
        // Mã hóa mật khẩu
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // Nếu không chọn staff thì set null
        if (empty($staff_id)) {
            $staff_id = null;
        }
        
        $sql = "INSERT INTO users (username, password_hash, staff_id, role, is_active) VALUES (?, ?, ?, ?, ?)";
        $result = execute($sql, [$username, $passwordHash, $staff_id, $role, $is_active]);
        
        if ($result) {
            $message = 'Thêm người dùng thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm người dùng!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = getPOST('user_id');
    $username = getPOST('username');
    $staff_id = getPOST('staff_id');
    $role = getPOST('role');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($staff_id)) {
        $staff_id = null;
    }
    
    // Kiểm tra username đã tồn tại chưa (trừ user hiện tại)
    $checkUser = executeSingleResult("SELECT user_id FROM users WHERE username = ? AND user_id != ?", [$username, $user_id]);
    if ($checkUser) {
        $message = 'Tên đăng nhập đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "UPDATE users SET username = ?, staff_id = ?, role = ?, is_active = ? WHERE user_id = ?";
        $result = execute($sql, [$username, $staff_id, $role, $is_active, $user_id]);
        
        if ($result) {
            $message = 'Cập nhật người dùng thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật người dùng!';
            $messageType = 'error';
        }
    }
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $user_id = getPOST('user_id');
    $new_password = getPOST('new_password');
    
    $passwordHash = password_hash($new_password, PASSWORD_DEFAULT);
    $sql = "UPDATE users SET password_hash = ? WHERE user_id = ?";
    $result = execute($sql, [$passwordHash, $user_id]);
    
    if ($result) {
        $message = 'Đổi mật khẩu thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi đổi mật khẩu!';
        $messageType = 'error';
    }
}

// Xử lý xóa user
if ($action == 'delete' && isset($_GET['id'])) {
    $user_id = getGET('id');
    
    // Không cho phép xóa user id = 1 (admin chính)
    if ($user_id == 1) {
        $message = 'Không thể xóa tài khoản admin chính!';
        $messageType = 'error';
    } else {
        $sql = "DELETE FROM users WHERE user_id = ?";
        $result = execute($sql, [$user_id]);
        
        if ($result) {
            $message = 'Xóa người dùng thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi xóa người dùng!';
            $messageType = 'error';
        }
    }
}

// Lấy danh sách users với thông tin staff
$sql = "SELECT u.*, s.full_name as staff_name, s.position 
        FROM users u 
        LEFT JOIN staff s ON u.staff_id = s.staff_id 
        ORDER BY u.user_id";
$userList = executeResult($sql);

// Lấy danh sách staff để chọn
$staffList = executeResult("SELECT staff_id, full_name, position FROM staff WHERE is_active = 1 ORDER BY full_name");

// Lấy thông tin user để edit
$editUser = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $user_id = getGET('id');
    $editUser = executeSingleResult("SELECT * FROM users WHERE user_id = ?", [$user_id]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Người Dùng - Admin</title>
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
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus {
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
        .role-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .role-admin {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        .role-doctor {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        .role-nurse {
            background-color: #e8f5e8;
            color: #388e3c;
        }
        .role-customer {
            background-color: #fff3e0;
            color: #f57c00;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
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
            margin: 10% auto;
            padding: 30px;
            border-radius: 10px;
            width: 400px;
            max-width: 90%;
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
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Người Dùng</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa người dùng -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $editUser ? 'Sửa Thông Tin Người Dùng' : 'Thêm Người Dùng Mới'; ?>
        </h2>
        <form method="POST" action="">
            <?php if ($editUser): ?>
                <input type="hidden" name="user_id" value="<?php echo $editUser['user_id']; ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Tên đăng nhập *</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo $editUser ? $editUser['username'] : ''; ?>">
                </div>
                
                <?php if (!$editUser): ?>
                <div class="form-group">
                    <label for="password">Mật khẩu *</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="staff_id">Nhân viên liên kết</label>
                    <select id="staff_id" name="staff_id">
                        <option value="">-- Không liên kết --</option>
                        <?php foreach ($staffList as $staff): ?>
                            <option value="<?php echo $staff['staff_id']; ?>"
                                <?php echo ($editUser && $editUser['staff_id'] == $staff['staff_id']) ? 'selected' : ''; ?>>
                                <?php echo $staff['full_name'] . ' (' . $staff['position'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="role">Vai trò *</label>
                    <select id="role" name="role" required>
                        <option value="Admin" <?php echo ($editUser && $editUser['role'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="Staff" <?php echo ($editUser && $editUser['role'] == 'Staff') ? 'selected' : ''; ?>>Nhân viên</option>
                        <option value="Customer" <?php echo ($editUser && $editUser['role'] == 'Customer') ? 'selected' : ''; ?>>Khách hàng</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" 
                           <?php echo (!$editUser || $editUser['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active">Kích hoạt tài khoản</label>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="<?php echo $editUser ? 'update_user' : 'add_user'; ?>" class="btn btn-primary">
                    <?php echo $editUser ? 'Cập Nhật' : 'Thêm Mới'; ?>
                </button>
                <?php if ($editUser): ?>
                    <a href="users.php" class="btn btn-secondary">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách người dùng -->
    <div class="table-container">
    <div class="table-header">
        Danh Sách Người Dùng (<?php echo count($userList); ?> người dùng)
    </div>
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Tên đăng nhập</th>
                <th>Nhân viên</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th>Ngày tạo</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php $stt = 1; ?>
            <?php foreach ($userList as $user): ?>
            <tr>
                <td><?php echo $stt++; ?></td>
                <td><strong><?php echo $user['username']; ?></strong></td>
                <td>
                    <?php if ($user['staff_name']): ?>
                        <?php echo $user['staff_name']; ?>
                        <br><small><?php echo $user['position']; ?></small>
                    <?php else: ?>
                        <em>Không liên kết</em>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="role-badge role-<?php echo strtolower($user['role']); ?>">
                        <?php 
                            switch($user['role']) {
                                case 'Admin': echo 'Quản trị viên'; break;
                                case 'Doctor': echo 'Bác sĩ'; break;
                                case 'Nurse': echo 'Y tá'; break;
                                case 'Customer': echo 'Khách hàng'; break;
                                default: echo $user['role'];
                            }
                        ?>
                    </span>
                </td>
                <td>
                    <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                        <?php echo $user['is_active'] ? 'Kích hoạt' : 'Tạm khóa'; ?>
                    </span>
                </td>
                <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                <td>
                    <div class="action-buttons">
                        <a href="users.php?action=edit&id=<?php echo $user['user_id']; ?>" class="btn btn-warning">Sửa</a>
                        <button onclick="changePassword(<?php echo $user['user_id']; ?>, '<?php echo $user['username']; ?>')" class="btn btn-success">Đổi MK</button>
                        <?php if ($user['user_id'] != 1): ?>
                            <a href="users.php?action=delete&id=<?php echo $user['user_id']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Bạn có chắc muốn xóa người dùng này?')">Xóa</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>


<!-- Modal đổi mật khẩu -->
<div id="passwordModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closePasswordModal()">&times;</span>
        <h2>Đổi Mật Khẩu</h2>
        <form method="POST" action="">
            <input type="hidden" id="modal_user_id" name="user_id">
            <div class="form-group">
                <label>Người dùng:</label>
                <input type="text" id="modal_username" readonly style="background-color: #f0f0f0;">
            </div>
            <div class="form-group">
                <label for="new_password">Mật khẩu mới *</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div style="text-align: center; margin-top: 20px;">
                <button type="submit" name="change_password" class="btn btn-primary">Đổi Mật Khẩu</button>
                <button type="button" onclick="closePasswordModal()" class="btn btn-secondary">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
function changePassword(userId, username) {
    document.getElementById('modal_user_id').value = userId;
    document.getElementById('modal_username').value = username;
    document.getElementById('new_password').value = '';
    document.getElementById('passwordModal').style.display = 'block';
}

function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
}

// Đóng modal khi click bên ngoài
window.onclick = function(event) {
    var modal = document.getElementById('passwordModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>