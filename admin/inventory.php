<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Kiểm tra quyền truy cập (có thể tùy chỉnh theo hệ thống của bạn)
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
//     header('Location: ../login.php');
//     exit();
// }

$message = '';
$messageType = '';

// Xử lý các thao tác
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $vaccine_id = $_POST['vaccine_id'];
            $batch_number = $_POST['batch_number'];
            $manufacture_date = $_POST['manufacture_date'];
            $expiry_date = $_POST['expiry_date'];
            $received_date = $_POST['received_date'];
            $quantity_received = $_POST['quantity_received'];
            $supplier = $_POST['supplier'];
            $cost_per_unit = $_POST['cost_per_unit'];
            
            $sql = "INSERT INTO vaccine_inventory (vaccine_id, batch_number, manufacture_date, expiry_date, received_date, quantity_received, quantity_remaining, supplier, cost_per_unit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $result = execute($sql, [$vaccine_id, $batch_number, $manufacture_date, $expiry_date, $received_date, $quantity_received, $quantity_received, $supplier, $cost_per_unit]);
            
            if ($result) {
                $message = "Thêm lô vaccine thành công!";
                $messageType = 'success';
            } else {
                $message = "Có lỗi xảy ra khi thêm lô vaccine!";
                $messageType = 'error';
            }
            break;
            
        case 'update':
            $inventory_id = $_POST['inventory_id'];
            $quantity_remaining = $_POST['quantity_remaining'];
            $is_expired = isset($_POST['is_expired']) ? 1 : 0;
            
            $sql = "UPDATE vaccine_inventory SET quantity_remaining = ?, is_expired = ? WHERE inventory_id = ?";
            $result = execute($sql, [$quantity_remaining, $is_expired, $inventory_id]);
            
            if ($result) {
                $message = "Cập nhật thông tin kho thành công!";
                $messageType = 'success';
            } else {
                $message = "Có lỗi xảy ra khi cập nhật!";
                $messageType = 'error';
            }
            break;
            
        case 'delete':
            $inventory_id = $_POST['inventory_id'];
            
            $sql = "DELETE FROM vaccine_inventory WHERE inventory_id = ?";
            $result = execute($sql, [$inventory_id]);
            
            if ($result) {
                $message = "Xóa lô vaccine thành công!";
                $messageType = 'success';
            } else {
                $message = "Có lỗi xảy ra khi xóa!";
                $messageType = 'error';
            }
            break;
    }
}

// Lấy danh sách vaccine để hiển thị trong dropdown
$vaccines = executeResult("SELECT vaccine_id, vaccine_name FROM vaccines ORDER BY vaccine_name");

// Lấy danh sách kho với thông tin vaccine
$inventory_sql = "
    SELECT vi.*, v.vaccine_name, v.manufacturer
    FROM vaccine_inventory vi
    JOIN vaccines v ON vi.vaccine_id = v.vaccine_id
    ORDER BY vi.expiry_date ASC, vi.batch_number ASC
";
$inventory_list = executeResult($inventory_sql);

// Kiểm tra vaccine sắp hết hạn (30 ngày)
$expiring_soon_sql = "
    SELECT vi.*, v.vaccine_name
    FROM vaccine_inventory vi
    JOIN vaccines v ON vi.vaccine_id = v.vaccine_id
    WHERE vi.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) 
    AND vi.quantity_remaining > 0
    AND vi.is_expired = 0
    ORDER BY vi.expiry_date ASC
";
$expiring_vaccines = executeResult($expiring_soon_sql);

// Thống kê tổng quan
$total_vaccines = executeResult("SELECT COUNT(DISTINCT vaccine_id) as count FROM vaccine_inventory")[0]['count'] ?? 0;
$total_batches = executeResult("SELECT COUNT(*) as count FROM vaccine_inventory")[0]['count'] ?? 0;
$total_quantity = executeResult("SELECT SUM(quantity_remaining) as total FROM vaccine_inventory WHERE is_expired = 0")[0]['total'] ?? 0;
$expired_batches = executeResult("SELECT COUNT(*) as count FROM vaccine_inventory WHERE is_expired = 1 OR expiry_date < CURDATE()")[0]['count'] ?? 0;

// Lấy thông tin để edit
$editItem = null;
$action_get = getGET('action');
if ($action_get == 'edit' && isset($_GET['id'])) {
    $inventory_id = getGET('id');
    $editItem = executeSingleResult("SELECT vi.*, v.vaccine_name FROM vaccine_inventory vi JOIN vaccines v ON vi.vaccine_id = v.vaccine_id WHERE vi.inventory_id = ?", [$inventory_id]);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Kho Vaccine - Admin</title>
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
        .alert.warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-card .icon {
            font-size: 2.5em;
            margin-bottom: 15px;
        }
        .stat-card .icon.primary { color: #3498db; }
        .stat-card .icon.info { color: #17a2b8; }
        .stat-card .icon.success { color: #28a745; }
        .stat-card .icon.danger { color: #dc3545; }
        .stat-card h3 {
            font-size: 2em;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        .stat-card p {
            color: #7f8c8d;
            font-weight: bold;
        }
        
        /* Form Container */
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
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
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
        
        /* Buttons */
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
        
        /* Table */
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
        .expired-row { background-color: #ffebee !important; }
        .expiring-soon-row { background-color: #fff3e0 !important; }
        .low-stock-row { background-color: #f3e5f5 !important; }
        
        /* Badges */
        .badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }
        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        .badge-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        /* Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }
        
        /* Modal */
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
            width: 500px;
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
        
        .required {
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <header>
        <h1>Quản Lý Tiêm Chủng</h1>
    </header>
    
    <?php require_once('sidebar.php'); ?>
    
    <div class="content">
        <h1 class="page-title">Quản Lý Kho Vaccine</h1>
        
        <?php if ($message != ''): ?>
            <div class="alert <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Cảnh báo vaccine sắp hết hạn -->
        <?php if (!empty($expiring_vaccines)): ?>
        <div class="alert warning" role="alert">
            <strong>⚠️ Cảnh Báo: Vaccine Sắp Hết Hạn</strong><br>
            Có <?= count($expiring_vaccines) ?> lô vaccine sẽ hết hạn trong vòng 30 ngày tới. Vui lòng kiểm tra và xử lý kịp thời.
        </div>
        <?php endif; ?>

        <!-- Thống kê tổng quan -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="icon primary">💉</div>
                <h3><?= $total_vaccines ?></h3>
                <p>Tổng Loại Vaccine</p>
            </div>
            <div class="stat-card">
                <div class="icon info">📦</div>
                <h3><?= $total_batches ?></h3>
                <p>Tổng Lô Hàng</p>
            </div>
            <div class="stat-card">
                <div class="icon success">🏪</div>
                <h3><?= number_format($total_quantity) ?></h3>
                <p>Tồn Kho (liều)</p>
            </div>
            <div class="stat-card">
                <div class="icon danger">⚠️</div>
                <h3><?= $expired_batches ?></h3>
                <p>Lô Hết Hạn</p>
            </div>
        </div>

        <div class="main-layout">
            <!-- Form thêm lô vaccine mới -->
            <div class="form-container">
                <h2 class="form-title">
                    <?php echo $editItem ? 'Sửa Thông Tin Lô Vaccine' : 'Thêm Lô Vaccine Mới'; ?>
                </h2>
                <form method="POST">
                    <?php if ($editItem): ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="inventory_id" value="<?php echo $editItem['inventory_id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="add">
                    <?php endif; ?>
                    
                    <?php if (!$editItem): ?>
                    <div class="form-group">
                        <label>Vaccine <span class="required">*</span></label>
                        <select name="vaccine_id" class="form-select" required>
                            <option value="">Chọn vaccine</option>
                            <?php foreach ($vaccines as $vaccine): ?>
                            <option value="<?= $vaccine['vaccine_id'] ?>"><?= $vaccine['vaccine_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Số lô <span class="required">*</span></label>
                        <input type="text" name="batch_number" class="form-control" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ngày sản xuất <span class="required">*</span></label>
                            <input type="date" name="manufacture_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Ngày hết hạn <span class="required">*</span></label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Ngày nhập kho <span class="required">*</span></label>
                        <input type="date" name="received_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Số lượng nhập <span class="required">*</span></label>
                        <input type="number" name="quantity_received" class="form-control" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nhà cung cấp <span class="required">*</span></label>
                        <input type="text" name="supplier" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Giá/liều (VND) <span class="required">*</span></label>
                        <input type="number" name="cost_per_unit" class="form-control" step="0.01" min="0" required>
                    </div>
                    <?php else: ?>
                    <!-- Form sửa -->
                    <div class="form-group">
                        <label>Vaccine</label>
                        <input type="text" value="<?php echo $editItem['vaccine_name']; ?>" class="form-control" readonly style="background-color: #f0f0f0;">
                    </div>
                    
                    <div class="form-group">
                        <label>Số lô</label>
                        <input type="text" value="<?php echo $editItem['batch_number']; ?>" class="form-control" readonly style="background-color: #f0f0f0;">
                    </div>
                    
                    <div class="form-group">
                        <label>Số lượng tồn kho <span class="required">*</span></label>
                        <input type="number" name="quantity_remaining" value="<?php echo $editItem['quantity_remaining']; ?>" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_expired" <?php echo $editItem['is_expired'] ? 'checked' : ''; ?>>
                            <label>Đánh dấu là hết hạn</label>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div style="text-align: center; margin-top: 30px;">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $editItem ? 'Cập Nhật' : 'Thêm Lô Vaccine'; ?>
                        </button>
                        <?php if ($editItem): ?>
                            <a href="vaccine_inventory.php" class="btn btn-secondary">Hủy</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Danh sách kho -->
            <div class="table-container">
                <div class="table-header">
                    Danh Sách Kho (<?= count($inventory_list) ?> lô)
                </div>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Vaccine</th>
                                <th>Số Lô</th>
                                <th>Hạn Sử Dụng</th>
                                <th>Tồn Kho</th>
                                <th>NCC</th>
                                <th>Giá/Liều</th>
                                <th>Trạng Thái</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($inventory_list)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px;">
                                    <div style="color: #7f8c8d;">
                                        <div style="font-size: 3em; margin-bottom: 20px;">📦</div>
                                        <p>Chưa có dữ liệu kho</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $stt = 1; ?>
                            <?php foreach ($inventory_list as $item): 
                                $expiry_date = new DateTime($item['expiry_date']);
                                $today = new DateTime();
                                $days_to_expire = $today->diff($expiry_date)->days;
                                $is_expired = $expiry_date < $today || $item['is_expired'];
                                $is_expiring_soon = $days_to_expire <= 30 && !$is_expired;
                                $is_low_stock = $item['quantity_remaining'] <= 5;
                                
                                $row_class = '';
                                if ($is_expired) $row_class = 'expired-row';
                                elseif ($is_expiring_soon) $row_class = 'expiring-soon-row';
                                elseif ($is_low_stock) $row_class = 'low-stock-row';
                            ?>
                            <tr class="<?= $row_class ?>">
                                <td><?php echo $stt++; ?></td>
                                <td>
                                    <strong><?= $item['vaccine_name'] ?></strong><br>
                                    <small style="color: #7f8c8d;"><?= $item['manufacturer'] ?></small>
                                </td>
                                <td><?= $item['batch_number'] ?></td>
                                <td><?= date('d/m/Y', strtotime($item['expiry_date'])) ?></td>
                                <td>
                                    <span class="badge <?= $item['quantity_remaining'] > 10 ? 'badge-success' : ($item['quantity_remaining'] > 0 ? 'badge-warning' : 'badge-danger') ?>">
                                        <?= $item['quantity_remaining'] ?> liều
                                    </span>
                                </td>
                                <td><?= $item['supplier'] ?></td>
                                <td><?= number_format($item['cost_per_unit']) ?>đ</td>
                                <td>
                                    <?php if ($is_expired): ?>
                                        <span class="badge badge-danger">Hết hạn</span>
                                    <?php elseif ($is_expiring_soon): ?>
                                        <span class="badge badge-warning">Sắp hết hạn</span>
                                    <?php elseif ($is_low_stock): ?>
                                        <span class="badge badge-info">Sắp hết</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Bình thường</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="inventory.php?action=edit&id=<?= $item['inventory_id'] ?>" class="btn btn-warning">Sửa</a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Xóa lô vaccine này?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="inventory_id" value="<?= $item['inventory_id'] ?>">
                                            <button type="submit" class="btn btn-danger">Xóa</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>