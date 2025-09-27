<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

date_default_timezone_set('Asia/Ho_Chi_Minh');
// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý cập nhật lịch hẹn (chỉ cho phép sửa một số thông tin cần thiết)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_appointment'])) {
    $appointment_id = getPOST('appointment_id');
    $appointment_date = getPOST('appointment_date');
    $appointment_time = getPOST('appointment_time');
    $notes = getPOST('notes');
    
    $sql = "UPDATE appointments SET appointment_date = ?, appointment_time = ?, notes = ? WHERE appointment_id = ?";
    $result = execute($sql, [$appointment_date, $appointment_time, $notes, $appointment_id]);
    
    if ($result) {
        $message = 'Cập nhật lịch hẹn thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi cập nhật lịch hẹn!';
        $messageType = 'error';
    }
}

// Xử lý xác nhận lịch hẹn
if ($action == 'confirm' && isset($_GET['id'])) {
    $appointment_id = getGET('id');
    $sql = "UPDATE appointments SET status = 'Đã xác nhận' WHERE appointment_id = ?";
    $result = execute($sql, [$appointment_id]);
    
    if ($result) {
        $message = 'Xác nhận lịch hẹn thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi xác nhận lịch hẹn!';
        $messageType = 'error';
    }
}

// Xử lý đánh dấu hoàn thành
if ($action == 'complete' && isset($_GET['id'])) {
    $appointment_id = getGET('id');

    // Cập nhật trạng thái lịch hẹn
    $updateSql = "UPDATE appointments SET status = 'Hoàn thành' WHERE appointment_id = ?";
    $updateResult = execute($updateSql, [$appointment_id]);

    // Lấy thông tin lịch hẹn
    $appointment = executeSingleResult("SELECT * FROM appointments WHERE appointment_id = ?", [$appointment_id]);

    // Tìm inventory phù hợp với vaccine_id
    $inventory = executeSingleResult("SELECT * FROM vaccine_inventory WHERE vaccine_id = ? AND quantity_remaining > 0 ORDER BY expiry_date ASC LIMIT 1", [$appointment['vaccine_id']]);

    // Lấy vị trí tiêm từ bảng vaccines
    $vaccine = executeSingleResult("SELECT injection_site FROM vaccines WHERE vaccine_id = ?", [$appointment['vaccine_id']]);

    // Nếu có inventory phù hợp thì insert record
    if ($inventory) {
        $insertSql = "INSERT INTO vaccination_records (
            patient_id, vaccine_id, inventory_id, staff_id,
            appointment_id, vaccination_date, vaccination_time,
            dose_number, injection_site, next_due_date,
            patient_condition_before, patient_condition_after, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)";

        $params = [
            $appointment['patient_id'],
            $appointment['vaccine_id'],
            $inventory['inventory_id'],
            $appointment['staff_id'],
            $appointment_id,
            $appointment['appointment_date'],
            $appointment['appointment_time'],
            $appointment['dose_number'],
            $vaccine['injection_site'],
            'Bình thường trước tiêm',
            'Ổn sau tiêm',
            'Ghi nhận từ lịch hẹn'
        ];

        execute($insertSql, $params);

        // Trừ số lượng còn lại trong inventory
        execute("UPDATE vaccine_inventory SET quantity_remaining = quantity_remaining - 1 WHERE inventory_id = ?", [$inventory['inventory_id']]);
    }

    $message = 'Đánh dấu hoàn thành và lưu vào lịch sử tiêm thành công!';
    $messageType = 'success';
}


// Xử lý hủy lịch hẹn
if ($action == 'cancel' && isset($_GET['id'])) {
    $appointment_id = getGET('id');
    $sql = "UPDATE appointments SET status = 'Hủy bỏ' WHERE appointment_id = ?";
    $result = execute($sql, [$appointment_id]);
    
    if ($result) {
        $message = 'Hủy lịch hẹn thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi hủy lịch hẹn!';
        $messageType = 'error';
    }
}

// Xử lý xóa lịch hẹn
if ($action == 'delete' && isset($_GET['id'])) {
    $appointment_id = getGET('id');
    $sql = "DELETE FROM appointments WHERE appointment_id = ?";
    $result = execute($sql, [$appointment_id]);
    
    if ($result) {
        $message = 'Xóa lịch hẹn thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi xóa lịch hẹn!';
        $messageType = 'error';
    }
}

// Xử lý tìm kiếm và lọc - JOIN với các bảng liên quan
$searchKeyword = getGET('search');
$statusFilter = getGET('status_filter');
$dateFilter = getGET('date_filter');

$sql = "SELECT a.*, p.full_name as patient_name, p.phone as patient_phone, v.vaccine_name as vaccine_name, s.full_name as staff_name 
        FROM appointments a 
        LEFT JOIN patients p ON a.patient_id = p.patient_id 
        LEFT JOIN vaccines v ON a.vaccine_id = v.vaccine_id 
        LEFT JOIN staff s ON a.staff_id = s.staff_id 
        WHERE 1=1";

$params = [];

if ($searchKeyword) {
    $sql .= " AND (p.name LIKE ? OR p.phone LIKE ? OR v.name LIKE ?)";
    $searchParam = "%$searchKeyword%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
}

if ($statusFilter) {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter) {
    $sql .= " AND a.appointment_date = ?";
    $params[] = $dateFilter;
}

$sql .= " ORDER BY a.appointment_date ASC, a.appointment_time ASC";
$appointmentList = executeResult($sql, $params);

// Lấy thông tin lịch hẹn để edit
$editAppointment = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $appointment_id = getGET('id');
    $editAppointment = executeSingleResult("SELECT a.*, p.full_name as patient_name, p.phone as patient_phone, v.vaccine_name as vaccine_name 
                                       FROM appointments a 
                                       LEFT JOIN patients p ON a.patient_id = p.patient_id 
                                       LEFT JOIN vaccines v ON a.vaccine_id = v.vaccine_id 
                                       WHERE a.appointment_id = ?", [$appointment_id]);

}

// Thống kê nhanh
$stats = [
    'total' => count(executeResult("SELECT * FROM appointments")),
    'pending' => count(executeResult("SELECT * FROM appointments WHERE status = 'Đã đặt'")),
    'confirmed' => count(executeResult("SELECT * FROM appointments WHERE status = 'Đã xác nhận'")),
    'completed' => count(executeResult("SELECT * FROM appointments WHERE status = 'Hoàn thành'")),
    'cancelled' => count(executeResult("SELECT * FROM appointments WHERE status = 'Hủy bỏ'"))
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý lịch hẹn tiêm chủng - Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .stat-card i {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .stat-card h3 {
            font-size: 2em;
            margin-bottom: 5px;
        }
        .stat-card p {
            color: #6c757d;
            font-size: 0.9em;
        }
        .stat-total { border-left: 4px solid #3498db; }
        .stat-total i { color: #3498db; }
        .stat-pending { border-left: 4px solid #f39c12; }
        .stat-pending i { color: #f39c12; }
        .stat-confirmed { border-left: 4px solid #27ae60; }
        .stat-confirmed i { color: #27ae60; }
        .stat-completed { border-left: 4px solid #17a2b8; }
        .stat-completed i { color: #17a2b8; }
        .stat-cancelled { border-left: 4px solid #e74c3c; }
        .stat-cancelled i { color: #e74c3c; }
        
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
        .btn-info {
            background-color: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background-color: #138496;
        }
        .btn-sm {
            padding: 8px 16px;
            font-size: 12px;
        }
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .search-form {
            display: flex;
            gap: 15px;
            align-items: end;
        }
        .search-form .form-group {
            flex: 1;
            margin-bottom: 0;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .status-booked {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        .status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        .empty-state h3 {
            margin-bottom: 10px;
            color: #495057;
        }
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 20px 10px;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .search-form {
                flex-direction: column;
                gap: 10px;
            }
            .action-buttons {
                flex-direction: column;
            }
            .table-header {
                flex-direction: column;
                gap: 10px;
            }
            .stats-container {
                grid-template-columns: 1fr;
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
    <h1 class="page-title">Quản Lý Lịch Hẹn Tiêm Chủng</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Thống kê nhanh -->
    <div class="stats-container">
        <div class="stat-card stat-total">
            <i class="fas fa-calendar-alt"></i>
            <h3><?php echo $stats['total']; ?></h3>
            <p>Tổng lịch hẹn</p>
        </div>
        <div class="stat-card stat-pending">
            <i class="fas fa-clock"></i>
            <h3><?php echo $stats['pending']; ?></h3>
            <p>Chờ xác nhận</p>
        </div>
        <div class="stat-card stat-confirmed">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $stats['confirmed']; ?></h3>
            <p>Đã xác nhận</p>
        </div>
        <div class="stat-card stat-completed">
            <i class="fas fa-calendar-check"></i>
            <h3><?php echo $stats['completed']; ?></h3>
            <p>Hoàn thành</p>
        </div>
        <div class="stat-card stat-cancelled">
            <i class="fas fa-times-circle"></i>
            <h3><?php echo $stats['cancelled']; ?></h3>
            <p>Đã hủy</p>
        </div>
    </div>

    <!-- Form sửa lịch hẹn (chỉ hiện khi edit) -->
    <?php if ($editAppointment): ?>
    <div class="form-container">
        <h2 class="form-title">Sửa Thông Tin Lịch Hẹn</h2>
        <form method="POST" action="">
            <input type="hidden" name="appointment_id" value="<?php echo $editAppointment['appointment_id']; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tên bệnh nhân</label>
                    <input type="text" value="<?php echo $editAppointment['patient_name']; ?>" readonly style="background-color: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" value="<?php echo $editAppointment['patient_phone']; ?>" readonly style="background-color: #f8f9fa;">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tên vắc xin</label>
                    <input type="text" value="<?php echo $editAppointment['vaccine_name']; ?>" readonly style="background-color: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label>Mũi số</label>
                    <input type="text" value="Mũi <?php echo $editAppointment['dose_number']; ?>" readonly style="background-color: #f8f9fa;">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="appointment_date">Ngày hẹn *</label>
                    <input type="date" id="appointment_date" name="appointment_date" required 
                           value="<?php echo $editAppointment['appointment_date']; ?>"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="appointment_time">Giờ hẹn *</label>
                    <input type="time" id="appointment_time" name="appointment_time" required 
                           value="<?php echo $editAppointment['appointment_time']; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Ghi chú</label>
                <textarea id="notes" name="notes" rows="3"><?php echo $editAppointment['notes']; ?></textarea>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="update_appointment" class="btn btn-primary">
                    <i class="fas fa-save"></i> Cập Nhật
                </button>
                <a href="appointments.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Hủy
                </a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Tìm kiếm và lọc -->
    <div class="search-container">
        <form method="GET" class="search-form">
            <div class="form-group">
                <label for="search">Tìm kiếm</label>
                <input type="text" id="search" name="search" placeholder="Tên bệnh nhân, số điện thoại, tên vắc xin..." 
                       value="<?php echo $searchKeyword; ?>">
            </div>
            <div class="form-group">
                <label for="status_filter">Trạng thái</label>
                <select id="status_filter" name="status_filter">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Đã đặt" <?php echo ($statusFilter == 'Đã đặt') ? 'selected' : ''; ?>>Đã đặt</option>
                    <option value="Đã xác nhận" <?php echo ($statusFilter == 'Đã xác nhận') ? 'selected' : ''; ?>>Đã xác nhận</option>
                    <option value="Hoàn thành" <?php echo ($statusFilter == 'Hoàn thành') ? 'selected' : ''; ?>>Hoàn thành</option>
                    <option value="Hủy bỏ" <?php echo ($statusFilter == 'Hủy bỏ') ? 'selected' : ''; ?>>Hủy</option>
                </select>
            </div>
            <div class="form-group">
                <label for="date_filter">Ngày hẹn</label>
                <input type="date" id="date_filter" name="date_filter" value="<?php echo $dateFilter; ?>">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
                <a href="appointments.php" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Đặt lại
                </a>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách lịch hẹn -->
    <div class="table-container">
        <div class="table-header">
            <span>Danh Sách Lịch Hẹn (<?php echo count($appointmentList); ?> lịch hẹn)</span>
        </div>
        
        <?php if (empty($appointmentList)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Chưa có lịch hẹn nào</h3>
                <p>Khách hàng chưa đặt lịch hẹn tiêm chủng</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên bệnh nhân</th>
                    <th>Số điện thoại</th>
                    <th>Vắc xin</th>
                    <th>Ngày hẹn</th>
                    <th>Giờ hẹn</th>
                    <th>Mũi số</th>
                    <th>Trạng thái</th>
                    <th>Ghi chú</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php $stt = 1; ?>
                <?php foreach ($appointmentList as $appointment): ?>
                <tr>
                    <td><?php echo $stt++; ?></td>
                    <td><strong><?php echo $appointment['patient_name']; ?></strong></td>
                    <td><?php echo $appointment['patient_phone']; ?></td>
                    <td><?php echo $appointment['vaccine_name']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($appointment['appointment_date'])); ?></td>
                    <td><?php echo date('H:i', strtotime($appointment['appointment_time'])); ?></td>
                    <td>Mũi <?php echo $appointment['dose_number']; ?></td>
                    <td>
                        <span class="status-badge <?php 
                            switch($appointment['status']) {
                                case 'Đã đặt': echo 'status-booked'; break;
                                case 'Đã xác nhận': echo 'status-confirmed'; break;
                                case 'Hoàn thành': echo 'status-completed'; break;
                                case 'Hủy bỏ': echo 'status-cancelled'; break;
                                default: echo 'status-booked';
                            }
                        ?>">
                            <?php echo $appointment['status']; ?>
                        </span>
                    </td>
                    <td><?php echo $appointment['notes'] ? $appointment['notes'] : '<em>Không có</em>'; ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="appointments.php?action=edit&id=<?php echo $appointment['appointment_id']; ?>" 
                               class="btn btn-warning btn-sm" title="Sửa thông tin">
                               <i class="fas fa-edit"></i>
                            </a>
                            
                            <?php if ($appointment['status'] == 'Đã đặt'): ?>
                                <a href="appointments.php?action=confirm&id=<?php echo $appointment['appointment_id']; ?>" 
                                   class="btn btn-success btn-sm" title="Xác nhận lịch hẹn"
                                   onclick="return confirm('Xác nhận lịch hẹn này?')">
                                   <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($appointment['status'] == 'Đã xác nhận'): ?>
                                <a href="appointments.php?action=complete&id=<?php echo $appointment['appointment_id']; ?>" 
                                   class="btn btn-info btn-sm" title="Đánh dấu hoàn thành"
                                   onclick="return confirm('Đánh dấu lịch hẹn này đã hoàn thành?')">
                                   <i class="fas fa-check-double"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if ($appointment['status'] != 'Hoàn thành' && $appointment['status'] != 'Hủy bỏ'): ?>
                                <a href="appointments.php?action=cancel&id=<?php echo $appointment['appointment_id']; ?>" 
                                   class="btn btn-warning btn-sm" title="Hủy lịch hẹn"
                                   onclick="return confirm('Hủy lịch hẹn này?')">
                                   <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                            
                            <a href="appointments.php?action=delete&id=<?php echo $appointment['appointment_id']; ?>" 
                               class="btn btn-danger btn-sm" title="Xóa lịch hẹn"
                               onclick="return confirm('Xóa lịch hẹn này? Thao tác này không thể hoàn tác.')">
                               <i class="fas fa-trash"></i>
                            </a>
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
// Set minimum date to today
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const dateInput = document.getElementById('appointment_date');
    if (dateInput) {
        dateInput.min = today;
    }
});
</script>
</body>
</html>