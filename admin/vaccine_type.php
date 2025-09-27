<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$message = '';
$messageType = '';

// Xử lý AJAX request cho xóa vaccine type
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $type_id = getPOST('id');
    
    // Kiểm tra xem type_id có được sử dụng trong bảng vaccines không
    $checkUsage = executeSingleResult("SELECT vaccine_id FROM vaccines WHERE type_id = ?", [$type_id]);
    if ($checkUsage) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Không thể xóa loại vắc xin này vì đang được sử dụng!']);
        exit;
    } else {
        $sql = "DELETE FROM vaccine_types WHERE type_id = ?";
        $result = execute($sql, [$type_id]);
        
        if ($result) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Xóa loại vắc xin thành công!']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi xóa loại vắc xin!']);
        }
        exit;
    }
}

// Xử lý thêm vaccine type mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_vaccine_type'])) {
    $type_name = getPOST('type_name');
    $description = getPOST('description');
    
    // Kiểm tra type_name đã tồn tại chưa
    $checkType = executeSingleResult("SELECT type_id FROM vaccine_types WHERE type_name = ?", [$type_name]);
    if ($checkType) {
        $message = 'Tên loại vắc xin đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "INSERT INTO vaccine_types (type_name, description) VALUES (?, ?)";
        $result = execute($sql, [$type_name, $description]);
        
        if ($result) {
            $message = 'Thêm loại vắc xin thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm loại vắc xin!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật vaccine type
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_vaccine_type'])) {
    $type_id = getPOST('type_id');
    $type_name = getPOST('type_name');
    $description = getPOST('description');
    
    // Kiểm tra type_name đã tồn tại chưa (trừ type hiện tại)
    $checkType = executeSingleResult("SELECT type_id FROM vaccine_types WHERE type_name = ? AND type_id != ?", [$type_name, $type_id]);
    if ($checkType) {
        $message = 'Tên loại vắc xin đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "UPDATE vaccine_types SET type_name = ?, description = ? WHERE type_id = ?";
        $result = execute($sql, [$type_name, $description, $type_id]);
        
        if ($result) {
            $message = 'Cập nhật loại vắc xin thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật loại vắc xin!';
            $messageType = 'error';
        }
    }
}

// Lấy danh sách vaccine types
$sql = "SELECT * FROM vaccine_types ORDER BY type_id";
$vaccineTypeList = executeResult($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Phân Loại Vắc Xin - Admin</title>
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
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr;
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
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        .btn-secondary:hover {
            background-color: #7f8c8d;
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
    </style>
    <script>
        // Xử lý sự kiện nhấn nút Sửa và Xóa
        document.addEventListener('DOMContentLoaded', function() {
            const editButtons = document.querySelectorAll('.edit-btn');
            const deleteButtons = document.querySelectorAll('.delete-btn');
            const form = document.querySelector('form');
            const formTitle = document.querySelector('.form-title');
            const submitButton = form.querySelector('button[type="submit"]');
            const cancelButton = form.querySelector('.btn-secondary') || document.createElement('a');
            const alertContainer = document.querySelector('.content');

            // Xử lý nút Sửa
            editButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Lấy dữ liệu từ hàng được chọn
                    const row = button.closest('tr');
                    const typeId = button.dataset.id;
                    const typeName = row.querySelector('.type-name').textContent;
                    const descriptionCell = row.querySelector('.description');
                    const description = descriptionCell.querySelector('em') ? '' : descriptionCell.textContent;
                    
                    // Điền dữ liệu vào form
                    form.querySelector('#type_id').value = typeId;
                    form.querySelector('#type_name').value = typeName;
                    form.querySelector('#description').value = description;
                    
                    // Cập nhật tiêu đề và nút của form
                    formTitle.textContent = 'Sửa Phân Loại Vắc Xin';
                    submitButton.textContent = 'Cập Nhật';
                    submitButton.name = 'update_vaccine_type';
                    
                    // Thêm hoặc cập nhật nút Hủy
                    if (!form.querySelector('.btn-secondary')) {
                        cancelButton.className = 'btn btn-secondary';
                        cancelButton.textContent = 'Hủy';
                        cancelButton.href = '#';
                        cancelButton.style.marginLeft = '10px';
                        submitButton.parentNode.appendChild(cancelButton);
                    }
                    
                    // Xử lý sự kiện nút Hủy
                    cancelButton.onclick = function(e) {
                        e.preventDefault();
                        form.reset();
                        formTitle.textContent = 'Thêm Phân Loại Vắc Xin Mới';
                        submitButton.textContent = 'Thêm Mới';
                        submitButton.name = 'add_vaccine_type';
                        form.querySelector('#type_id').value = '';
                        if (cancelButton.parentNode) {
                            cancelButton.parentNode.removeChild(cancelButton);
                        }
                    };
                });
            });

            // Xử lý nút Xóa
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const typeId = button.dataset.id;
                    const row = button.closest('tr');
                    const typeName = row.querySelector('.type-name').textContent;
                    
                    if (confirm(`Bạn có chắc muốn xóa loại vắc xin "${typeName}" không?`)) {
                        // Disable nút để tránh click nhiều lần
                        button.disabled = true;
                        button.textContent = 'Đang xóa...';
                        
                        fetch('', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=delete&id=${encodeURIComponent(typeId)}`
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(data => {
                            // Tạo div thông báo
                            const alertDiv = document.createElement('div');
                            alertDiv.className = `alert ${data.success ? 'success' : 'error'}`;
                            alertDiv.textContent = data.message;
                            
                            // Xóa các thông báo cũ trước khi thêm thông báo mới
                            const existingAlerts = alertContainer.querySelectorAll('.alert');
                            existingAlerts.forEach(alert => alert.remove());
                            
                            alertContainer.insertBefore(alertDiv, alertContainer.firstChild);
                            
                            // Xóa thông báo sau 5 giây
                            setTimeout(() => {
                                if (alertDiv.parentNode) {
                                    alertDiv.parentNode.removeChild(alertDiv);
                                }
                            }, 5000);
                            
                            // Nếu xóa thành công, xóa hàng khỏi bảng
                            if (data.success) {
                                row.remove();
                                
                                // Cập nhật số lượng loại vắc xin trong header
                                const tableHeader = document.querySelector('.table-header');
                                const tbody = document.querySelector('tbody');
                                const remainingRows = tbody.querySelectorAll('tr').length;
                                tableHeader.textContent = `Danh Sách Phân Loại Vắc Xin (${remainingRows} loại)`;
                                
                                // Cập nhật lại STT cho các hàng còn lại
                                const rows = tbody.querySelectorAll('tr');
                                rows.forEach((row, index) => {
                                    const sttCell = row.querySelector('td:first-child');
                                    if (sttCell) {
                                        sttCell.textContent = index + 1;
                                    }
                                });
                            } else {
                                // Khôi phục nút nếu xóa thất bại
                                button.disabled = false;
                                button.textContent = 'Xóa';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            
                            // Xóa các thông báo cũ
                            const existingAlerts = alertContainer.querySelectorAll('.alert');
                            existingAlerts.forEach(alert => alert.remove());
                            
                            const alertDiv = document.createElement('div');
                            alertDiv.className = 'alert error';
                            alertDiv.textContent = 'Có lỗi xảy ra khi kết nối đến server!';
                            alertContainer.insertBefore(alertDiv, alertContainer.firstChild);
                            
                            setTimeout(() => {
                                if (alertDiv.parentNode) {
                                    alertDiv.parentNode.removeChild(alertDiv);
                                }
                            }, 5000);
                            
                            // Khôi phục nút
                            button.disabled = false;
                            button.textContent = 'Xóa';
                        });
                    }
                });
            });
        });
    </script>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Phân Loại Vắc Xin</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa phân loại vắc xin -->
    <div class="form-container">
        <h2 class="form-title">Thêm Phân Loại Vắc Xin Mới</h2>
        <form method="POST" action="">
            <input type="hidden" id="type_id" name="type_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="type_name">Tên loại vắc xin *</label>
                    <input type="text" id="type_name" name="type_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="description">Mô tả</label>
                    <textarea id="description" name="description" rows="5"></textarea>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="add_vaccine_type" class="btn btn-primary">Thêm Mới</button>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách phân loại vắc xin -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Phân Loại Vắc Xin (<?php echo count($vaccineTypeList); ?> loại)
        </div>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên loại vắc xin</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php $stt = 1; ?>
                <?php foreach ($vaccineTypeList as $type): ?>
                <tr>
                    <td><?php echo $stt++; ?></td>
                    <td class="type-name"><strong><?php echo htmlspecialchars($type['type_name']); ?></strong></td>
                    <td class="description"><?php echo $type['description'] ? htmlspecialchars($type['description']) : '<em>Không có mô tả</em>'; ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-warning edit-btn" data-id="<?php echo htmlspecialchars($type['type_id']); ?>">Sửa</button>
                            <button class="btn btn-danger delete-btn" data-id="<?php echo htmlspecialchars($type['type_id']); ?>">Xóa</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>