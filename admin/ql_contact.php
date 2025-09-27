<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý AJAX requests
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] == 'delete' && isset($_POST['id'])) {
        $contact_id = $_POST['id'];
        $sql = "DELETE FROM contact WHERE id = ?";
        $result = execute($sql, [$contact_id]);
        
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Xóa phản hồi thành công!' : 'Có lỗi xảy ra khi xóa phản hồi!'
        ]);
        exit;
    }
    
    if ($_POST['action'] == 'view' && isset($_POST['id'])) {
        $contact_id = $_POST['id'];
        $contact = executeSingleResult("SELECT c.*, u.username 
                                       FROM contact c 
                                       LEFT JOIN users u ON c.user_id = u.user_id 
                                       WHERE c.id = ?", [$contact_id]);
        
        if ($contact) {
            echo json_encode([
                'success' => true,
                'data' => $contact
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy phản hồi!'
            ]);
        }
        exit;
    }
}

// Lấy danh sách phản hồi với thông tin người dùng
$sql = "SELECT c.*, u.username 
        FROM contact c 
        LEFT JOIN users u ON c.user_id = u.user_id 
        ORDER BY c.submitted_at DESC";
$contactList = executeResult($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Phản Hồi - Admin</title>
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
            display: none;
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
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
            margin: 2px;
        }
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        .btn-primary:hover {
            background-color: #2980b9;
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
        .rating-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        .rating-1 { background-color: #e74c3c; }
        .rating-2 { background-color: #e67e22; }
        .rating-3 { background-color: #f1c40f; }
        .rating-4 { background-color: #2ecc71; }
        .rating-5 { background-color: #27ae60; }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 10px;
            width: 500px;
            max-width: 90%;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: slideIn 0.3s;
        }
        
        .modal-header {
            background: linear-gradient(90deg, #3498db, #2980b9);
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            position: relative;
        }
        
        .modal-title {
            margin: 0;
            font-size: 18px;
        }
        
        .close {
            color: white;
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        
        .close:hover {
            opacity: 0.7;
        }
        
        .modal-body {
            padding: 30px;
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
            background-color: #f8f9fa;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .modal-footer {
            padding: 20px 30px;
            text-align: right;
            border-top: 1px solid #eee;
        }
        
        /* Delete Confirmation Modal */
        .delete-modal .modal-content {
            width: 400px;
            text-align: center;
        }
        
        .delete-icon {
            font-size: 48px;
            color: #e74c3c;
            margin-bottom: 20px;
        }
        
        .delete-message {
            font-size: 16px;
            color: #2c3e50;
            margin-bottom: 30px;
        }
        
        .delete-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        /* Loading states */
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Phản Hồi</h1>
    
    <!-- Alert Messages -->
    <div id="alertMessage" class="alert"></div>

    <!-- Bảng danh sách phản hồi -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Phản Hồi (<?php echo count($contactList); ?> phản hồi)
        </div>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Người gửi</th>
                    <th>Nội dung</th>
                    <th>Đánh giá</th>
                    <th>Thời gian gửi</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody id="contactTableBody">
                <?php $stt = 1; ?>
                <?php foreach ($contactList as $contact): ?>
                <tr id="row-<?php echo $contact['id']; ?>">
                    <td><?php echo $stt++; ?></td>
                    <td><strong><?php echo $contact['username']; ?></strong></td>
                    <td>
                        <?php 
                        $messagePreview = strlen($contact['message']) > 50 
                            ? substr($contact['message'], 0, 50) . '...' 
                            : $contact['message'];
                        echo $messagePreview;
                        ?>
                    </td>
                    <td>
                        <span class="rating-badge rating-<?php echo $contact['rating']; ?>">
                            <?php echo $contact['rating'] . '/5 sao'; ?>
                        </span>
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($contact['submitted_at'])); ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-primary" type="button" onclick="viewContact(<?php echo $contact['id']; ?>)">
                                Xem
                            </button>
                            <button class="btn btn-danger" type="button" onclick="confirmDelete(<?php echo $contact['id']; ?>)">
                                Xóa
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal xem chi tiết -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Chi Tiết Phản Hồi</h3>
            <span class="close" onclick="closeModal('viewModal')">&times;</span>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Người gửi</label>
                <input type="text" id="viewUsername" readonly>
            </div>
            <div class="form-group">
                <label>Thời gian gửi</label>
                <input type="text" id="viewSubmittedAt" readonly>
            </div>
            <div class="form-group">
                <label>Đánh giá</label>
                <div id="viewRating"></div>
            </div>
            <div class="form-group">
                <label>Nội dung</label>
                <textarea id="viewMessage" readonly rows="5"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('viewModal')">Đóng</button>
        </div>
    </div>
</div>

<!-- Modal xác nhận xóa -->
<div id="deleteModal" class="modal delete-modal">
    <div class="modal-content">
        <div class="modal-body">
            <div class="delete-icon">⚠️</div>
            <div class="delete-message">
                Bạn có chắc chắn muốn xóa phản hồi này?<br>
                <small style="color: #7f8c8d;">Hành động này không thể hoàn tác!</small>
            </div>
            <div class="delete-buttons">
                <button class="btn btn-secondary" onclick="closeModal('deleteModal')">Hủy</button>
                <button class="btn btn-danger" id="confirmDeleteBtn" onclick="deleteContact()">
                    Xóa
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentDeleteId = null;

// Hiển thị modal
function showModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

// Đóng modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Đóng modal khi click bên ngoài
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
}

// Hiển thị thông báo
function showAlert(message, type) {
    const alert = document.getElementById('alertMessage');
    alert.textContent = message;
    alert.className = 'alert ' + type;
    alert.style.display = 'block';
    
    // Tự động ẩn sau 5 giây
    setTimeout(() => {
        alert.style.display = 'none';
    }, 5000);
}

// Xem chi tiết phản hồi
function viewContact(id) {
    console.log('Viewing contact:', id); // Debug
    
    // Hiển thị modal trước
    showModal('viewModal');
    
    // Gửi AJAX request
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'ql_contact.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    console.log('Response:', data); // Debug
                    
                    if (data.success) {
                        const contact = data.data;
                        document.getElementById('viewUsername').value = contact.username || 'Không xác định';
                        document.getElementById('viewSubmittedAt').value = formatDateTime(contact.submitted_at);
                        document.getElementById('viewMessage').value = contact.message || '';
                        
                        // Hiển thị rating
                        const ratingHtml = `<span class="rating-badge rating-${contact.rating}">${contact.rating}/5 sao</span>`;
                        document.getElementById('viewRating').innerHTML = ratingHtml;
                    } else {
                        showAlert(data.message || 'Có lỗi xảy ra!', 'error');
                        closeModal('viewModal');
                    }
                } catch (e) {
                    console.error('Parse error:', e);
                    showAlert('Có lỗi xảy ra khi tải dữ liệu!', 'error');
                    closeModal('viewModal');
                }
            } else {
                showAlert('Lỗi kết nối: ' + xhr.status, 'error');
                closeModal('viewModal');
            }
        }
    };
    
    xhr.send(`ajax=1&action=view&id=${id}`);
}

// Xác nhận xóa
function confirmDelete(id) {
    currentDeleteId = id;
    showModal('deleteModal');
}

// Xóa phản hồi
function deleteContact() {
    if (!currentDeleteId) return;
    
    console.log('Deleting contact:', currentDeleteId); // Debug
    
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    const originalText = deleteBtn.innerHTML;
    
    // Hiển thị loading
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<span class="loading"></span> Đang xóa...';
    
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'ql_contact.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            // Khôi phục nút
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
            
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    console.log('Delete response:', data); // Debug
                    
                    if (data.success) {
                        // Xóa dòng khỏi bảng
                        const row = document.getElementById(`row-${currentDeleteId}`);
                        if (row) {
                            row.style.transition = 'all 0.3s ease';
                            row.style.opacity = '0';
                            row.style.transform = 'translateX(-100%)';
                            
                            setTimeout(() => {
                                row.remove();
                                updateRowNumbers();
                            }, 300);
                        }
                        
                        showAlert(data.message, 'success');
                        closeModal('deleteModal');
                    } else {
                        showAlert(data.message, 'error');
                    }
                } catch (e) {
                    console.error('Parse error:', e);
                    showAlert('Có lỗi xảy ra khi xóa phản hồi!', 'error');
                }
            } else {
                showAlert('Lỗi kết nối: ' + xhr.status, 'error');
            }
            
            currentDeleteId = null;
        }
    };
    
    xhr.send(`ajax=1&action=delete&id=${currentDeleteId}`);
}

// Cập nhật số thứ tự sau khi xóa
function updateRowNumbers() {
    const rows = document.querySelectorAll('#contactTableBody tr');
    rows.forEach((row, index) => {
        const sttCell = row.querySelector('td:first-child');
        if (sttCell) {
            sttCell.textContent = index + 1;
        }
    });
    
    // Cập nhật số lượng trong header
    const header = document.querySelector('.table-header');
    if (header) {
        header.textContent = `Danh Sách Phản Hồi (${rows.length} phản hồi)`;
    }
}

// Format datetime
function formatDateTime(dateString) {
    const date = new Date(dateString);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    
    return `${day}/${month}/${year} ${hours}:${minutes}`;
}

// Xử lý phím ESC để đóng modal
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (modal.style.display === 'block') {
                modal.style.display = 'none';
            }
        });
    }
});
</script>

</body>
</html>