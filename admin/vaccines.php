<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Định nghĩa hằng số cho đường dẫn hình ảnh
define('IMAGE_PATH', 'assets/uploads/');
function handleImageUpload($file, $vaccine_name) {
    $target_dir = 'assets/uploads/';
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    // Tạo tên file an toàn
    $safe_name = preg_replace('/[^a-zA-Z0-9\-_]/', '-', $vaccine_name);
    $filename = $safe_name . "." . $imageFileType;
    $relative_path = $target_dir . $filename;

    // Đường dẫn tuyệt đối để upload (file đang nằm trong admin/, đi ra ngoài vào Vaccine_Management/)
    $fullPath = __DIR__ . '/../assets/uploads/' . $filename;

    // Kiểm tra file ảnh
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return array('success' => false, 'message' => 'File không phải là hình ảnh.');
    }

    // Kiểm tra dung lượng ≤ 5MB
    if ($file["size"] > 5000000) {
        return array('success' => false, 'message' => 'File quá lớn. Vui lòng chọn file nhỏ hơn 5MB.');
    }

    // Kiểm tra định dạng
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        return array('success' => false, 'message' => 'Chỉ chấp nhận JPG, JPEG, PNG & GIF.');
    }

    // Tạo thư mục nếu chưa có
    $folderPath = dirname($fullPath);
    if (!file_exists($folderPath)) {
        mkdir($folderPath, 0755, true);
    }

    // Tiến hành upload
    if (move_uploaded_file($file["tmp_name"], $fullPath)) {
        return array('success' => true, 'filename' => $relative_path); // dùng để lưu DB hoặc hiển thị
    } else {
        error_log("Upload failed for file: " . $file["name"] . " to " . $fullPath);
        return array('success' => false, 'message' => 'Có lỗi xảy ra khi upload file.');
    }
}
// Hàm lấy đường dẫn hiển thị ảnh
function getImageDisplayPath($image_path) {
    // Kiểm tra nếu image_path rỗng hoặc null
    if (empty($image_path)) {
        error_log("Image path is empty");
        return null;
    }
    
    // Chuẩn hóa đường dẫn: thay \ thành / và xóa các dấu / thừa
    $image_path = str_replace('\\', '/', $image_path);
    $image_path = preg_replace('#/+#', '/', $image_path);
    $image_path = ltrim($image_path, '/');

    // Đảm bảo đường dẫn bắt đầu từ thư mục gốc của website
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $image_path;
    
    // Kiểm tra sự tồn tại của tệp
    if (!file_exists($full_path)) {
        error_log("Image file does not exist: $full_path");
        return null;
    }
    
    // Tạo đường dẫn tương đối từ thư mục admin/
    $relative_path = '../' . $image_path;
    
    error_log("Generated image URL: $relative_path");
    return $relative_path;
}

// Xử lý các hành động
$action = getGET('action');
$vaccine_id = getGET('id');
$message = '';
$message_type = '';

// Xử lý POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = getPOST('action');
    
    if ($action == 'add') {
        // Thêm vaccine mới
        $vaccine_name = getPOST('vaccine_name');
        $manufacturer = getPOST('manufacturer');
        $injection_site = getPOST('injection_site');
        $storage_temperature = getPOST('storage_temperature');
        $price = getPOST('price');
        $is_active = getPOST('is_active');
        $contraindications = getPOST('contraindications');
        $side_effects = getPOST('side_effects');
        $description = getPOST('description');
        $precautions = getPOST('precautions');
        $drug_interactions = getPOST('drug_interactions');
        $target_groups = getPOST('target_groups');
        $regimen = getPOST('regimen');
        $type_id = getPOST('type_id');
        $age_codes = getPOST('age_codes');
        
        $image_path = null;
        
        // Xử lý upload hình ảnh
        if (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $upload_result = handleImageUpload($_FILES['image'], $vaccine_name);
                if ($upload_result['success']) {
                    $image_path = $upload_result['filename'];
                } else {
                    $message = $upload_result['message'];
                    $message_type = 'error';
                }
            }
        }
        
        if ($message_type != 'error') {
            $sql = "INSERT INTO vaccines (vaccine_name, image, manufacturer, injection_site, storage_temperature, price, contraindications, side_effects, description, precautions, drug_interactions, target_groups, regimen, is_active, type_id, age_codes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            if (execute($sql, [$vaccine_name, $image_path, $manufacturer, $injection_site, $storage_temperature, $price, $contraindications, $side_effects, $description, $precautions, $drug_interactions, $target_groups, $regimen, $is_active, $type_id, $age_codes])) {
                $message = 'Thêm vaccine thành công!';
                $message_type = 'success';
            } else {
                $message = 'Có lỗi xảy ra khi thêm vaccine!';
                $message_type = 'error';
            }
        }
    }
    
    elseif ($action == 'update') {
        // Cập nhật vaccine
        $vaccine_id = getPOST('vaccine_id');
        $vaccine_name = getPOST('vaccine_name');
        $manufacturer = getPOST('manufacturer');
        $injection_site = getPOST('injection_site');
        $storage_temperature = getPOST('storage_temperature');
        $price = getPOST('price');
        $is_active = getPOST('is_active');
        $contraindications = getPOST('contraindications');
        $side_effects = getPOST('side_effects');
        $description = getPOST('description');
        $precautions = getPOST('precautions');
        $drug_interactions = getPOST('drug_interactions');
        $target_groups = getPOST('target_groups');
        $regimen = getPOST('regimen');
        $type_id = getPOST('type_id');
        $age_codes = getPOST('age_codes');
        
        // Lấy hình ảnh hiện tại
        $current_vaccine = executeSingleResult("SELECT image FROM vaccines WHERE vaccine_id = ?", [$vaccine_id]);
        $image_path = $current_vaccine['image'];
        
        // Xử lý upload hình ảnh mới
        if (isset($_FILES['image']) && $_FILES['image']['error'] != UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $upload_result = handleImageUpload($_FILES['image'], $vaccine_name);
                if ($upload_result['success']) {
                    // Xóa hình ảnh cũ nếu có
                    if ($image_path && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $image_path)) {
                        unlink($_SERVER['DOCUMENT_ROOT'] . '/' . $image_path);
                    }
                    $image_path = $upload_result['filename'];
                } else {
                    $message = $upload_result['message'];
                    $message_type = 'error';
                }
            }
        }
        
        if ($message_type != 'error') {
            $sql = "UPDATE vaccines SET vaccine_name = ?, image = ?, manufacturer = ?, injection_site = ?, storage_temperature = ?, price = ?, contraindications = ?, side_effects = ?, description = ?, precautions = ?, drug_interactions = ?, target_groups = ?, regimen = ?, is_active = ?, type_id = ?, age_codes = ? WHERE vaccine_id = ?";
            
            if (execute($sql, [$vaccine_name, $image_path, $manufacturer, $injection_site, $storage_temperature, $price, $contraindications, $side_effects, $description, $precautions, $drug_interactions, $target_groups, $regimen, $is_active, $type_id, $age_codes, $vaccine_id])) {
                $message = 'Cập nhật vaccine thành công!';
                $message_type = 'success';
            } else {
                $message = 'Có lỗi xảy ra khi cập nhật vaccine!';
                $message_type = 'error';
            }
        }
    }
}

// Xử lý xóa vaccine (soft delete - chỉ đặt is_active = 0)
if ($action == 'delete' && $vaccine_id) {
    $current_vaccine = executeSingleResult("SELECT image FROM vaccines WHERE vaccine_id = ?", [$vaccine_id]);
    $sql = "UPDATE vaccines SET is_active = 0 WHERE vaccine_id = ?";
    if (execute($sql, [$vaccine_id])) {
        // Xóa file hình ảnh nếu tồn tại
        if ($current_vaccine['image'] && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $current_vaccine['image'])) {
            unlink($_SERVER['DOCUMENT_ROOT'] . '/' . $current_vaccine['image']);
        }
        $message = 'Vô hiệu hóa vaccine thành công!';
        $message_type = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi vô hiệu hóa vaccine!';
        $message_type = 'error';
    }
}

// Xử lý khôi phục vaccine
if ($action == 'restore' && $vaccine_id) {
    $sql = "UPDATE vaccines SET is_active = 1 WHERE vaccine_id = ?";
    if (execute($sql, [$vaccine_id])) {
        $message = 'Khôi phục vaccine thành công!';
        $message_type = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi khôi phục vaccine!';
        $message_type = 'error';
    }
}

// Lấy danh sách vaccine
$search = getGET('search');
$active_filter = getGET('active_filter');

$sql = "SELECT v.*, vt.type_name FROM vaccines v 
        LEFT JOIN vaccine_types vt ON v.type_id = vt.type_id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (v.vaccine_name LIKE ? OR v.manufacturer LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($active_filter !== '') {
    $sql .= " AND v.is_active = ?";
    $params[] = $active_filter;
}

$sql .= " ORDER BY v.vaccine_id DESC";

$vaccines = executeResult($sql, $params);

// Lấy thông tin vaccine để edit
$vaccine_edit = null;
if ($action == 'edit' && $vaccine_id) {
    $vaccine_edit = executeSingleResult("SELECT * FROM vaccines WHERE vaccine_id = ?", [$vaccine_id]);
}

// Lấy danh sách loại vaccine
$vaccine_types = executeResult("SELECT * FROM vaccine_types ORDER BY type_name");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Vaccine - Admin</title>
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
            height: 80px;
            resize: vertical;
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
        .search-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .search-row {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 15px;
            align-items: end;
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .price-display {
            font-weight: bold;
            color: #27ae60;
        }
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
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .stat-total { color: #3498db; }
        .stat-active { color: #27ae60; }
        .stat-inactive { color: #e74c3c; }
        
        /* Styles cho image upload */
        .image-upload-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .image-preview {
            width: 100px;
            height: 100px;
            border: 2px dashed #ddd;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f8f9fa;
            position: relative;
            overflow: hidden;
        }
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-preview.empty {
            color: #999;
            font-size: 12px;
            text-align: center;
        }
        .file-input-wrapper {
            flex: 1;
        }
        .file-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: white;
            cursor: pointer;
        }
        .vaccine-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ddd;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .no-image {
            width: 80px;
            height: 80px;
            background-color: #f8f9fa;
            border: 2px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-size: 11px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .age-codes-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 5px;
        }
        .age-code-item {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Vaccine</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Thống kê -->
    <?php
    $stats = executeResult("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
        FROM vaccines
    ");
    $stat = $stats[0];
    ?>
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-number stat-total"><?php echo $stat['total']; ?></div>
            <div class="stat-label">Tổng số vaccine</div>
        </div>
        <div class="stat-card">
            <div class="stat-number stat-active"><?php echo $stat['active']; ?></div>
            <div class="stat-label">Đang hoạt động</div>
        </div>
        <div class="stat-card">
            <div class="stat-number stat-inactive"><?php echo $stat['inactive']; ?></div>
            <div class="stat-label">Ngừng hoạt động</div>
        </div>
    </div>

    <!-- Form thêm/sửa vaccine -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $vaccine_edit ? 'Sửa Thông Tin Vaccine' : 'Thêm Vaccine Mới'; ?>
        </h2>
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $vaccine_edit ? 'update' : 'add'; ?>">
            <?php if ($vaccine_edit): ?>
                <input type="hidden" name="vaccine_id" value="<?php echo htmlspecialchars($vaccine_edit['vaccine_id']); ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="vaccine_name">Tên Vaccine *</label>
                    <input type="text" id="vaccine_name" name="vaccine_name" required 
                           value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['vaccine_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="manufacturer">Nhà Sản Xuất *</label>
                    <input type="text" id="manufacturer" name="manufacturer" required
                           value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['manufacturer']) : ''; ?>">
                </div>
            </div>
            
            <!-- Hình ảnh vaccine -->
            <div class="form-group">
                <label for="image">Hình Ảnh Vaccine</label>
                <div class="image-upload-container">
                    <div class="image-preview" id="imagePreview">
                        <?php 
                        $display_path = $vaccine_edit ? getImageDisplayPath($vaccine_edit['image']) : null;
                        if ($vaccine_edit && $display_path && file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $vaccine_edit['image'])): ?>
                            <img src="<?php echo htmlspecialchars($display_path); ?>" alt="Vaccine image">
                        <?php else: ?>
                            <div class="empty">Chưa có hình ảnh</div>
                        <?php endif; ?>
                    </div>
                    <div class="file-input-wrapper">
                        <input type="file" id="image" name="image" accept="image/*" class="file-input" onchange="previewImage(this)">
                        <small style="color: #666; display: block; margin-top: 5px;">
                            Chấp nhận file: JPG, JPEG, PNG, GIF. Kích thước tối đa: 5MB
                        </small>
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="injection_site">Vị Trí Tiêm *</label>
                    <input type="text" id="injection_site" name="injection_site" required
                           value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['injection_site']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="storage_temperature">Nhiệt Độ Bảo Quản *</label>
                    <input type="text" id="storage_temperature" name="storage_temperature" required
                           value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['storage_temperature']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row-3">
                <div class="form-group">
                    <label for="price">Giá (VNĐ) *</label>
                    <input type="number" id="price" name="price" step="0.01" required
                           value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['price']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="is_active">Trạng Thái *</label>
                    <select id="is_active" name="is_active" required>
                        <option value="">Chọn trạng thái</option>
                        <option value="1" <?php echo ($vaccine_edit && $vaccine_edit['is_active'] == 1) ? 'selected' : ''; ?>>Hoạt động</option>
                        <option value="0" <?php echo ($vaccine_edit && $vaccine_edit['is_active'] == 0) ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="type_id">Loại Vaccine</label>
                    <select id="type_id" name="type_id">
                        <option value="">Chọn loại vaccine</option>
                        <?php foreach ($vaccine_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type['type_id']); ?>" 
                                <?php echo ($vaccine_edit && $vaccine_edit['type_id'] == $type['type_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['type_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="age_codes">Mã Nhóm Tuổi</label>
                <input type="text" id="age_codes" name="age_codes" placeholder="Ví dụ: 0-1,2-5,18+"
                       value="<?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['age_codes']) : ''; ?>">
                <small style="color: #666; display: block; margin-top: 5px;">
                    Nhập các mã nhóm tuổi, cách nhau bằng dấu phẩy (ví dụ: 0-1,2-5,18+)
                </small>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="contraindications">Chống Chỉ Định</label>
                    <textarea id="contraindications" name="contraindications"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['contraindications']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="side_effects">Tác Dụng Phụ</label>
                    <textarea id="side_effects" name="side_effects"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['side_effects']) : ''; ?></textarea>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Mô Tả</label>
                <textarea id="description" name="description"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['description']) : ''; ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="target_groups">Nhóm Đối Tượng</label>
                    <textarea id="target_groups" name="target_groups"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['target_groups']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="regimen">Phác đồ, lịch tiêm</label>
                    <textarea id="regimen" name="regimen"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['regimen']) : ''; ?></textarea>
                </div>
            </div>
            
            <div class="form-group">
                <label for="precautions">Thận trọng</label>
                <textarea id="precautions" name="precautions"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['precautions']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="drug_interactions">Tương Tác Thuốc</label>
                <textarea id="drug_interactions" name="drug_interactions"><?php echo $vaccine_edit ? htmlspecialchars($vaccine_edit['drug_interactions']) : ''; ?></textarea>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" class="btn btn-primary">
                    <?php echo $vaccine_edit ? 'Cập Nhật Vaccine' : 'Thêm Vaccine'; ?>
                </button>
                <?php if ($vaccine_edit): ?>
                    <a href="vaccines.php" class="btn btn-secondary" style="margin-left: 10px;">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tìm kiếm và lọc -->
    <div class="search-container">
        <form method="GET" action="">
            <div class="search-row">
                <div class="form-group">
                    <label for="search">Tìm kiếm vaccine</label>
                    <input type="text" id="search" name="search" placeholder="Nhập tên vaccine hoặc nhà sản xuất..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <label for="active_filter">Trạng thái</label>
                    <select id="active_filter" name="active_filter">
                        <option value="">Tất cả</option>
                        <option value="1" <?php echo $active_filter === '1' ? 'selected' : ''; ?>>Hoạt động</option>
                        <option value="0" <?php echo $active_filter === '0' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                    </select>
                </div>
                
                <div>
                    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
                    <a href="vaccines.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Danh sách vaccine -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Vaccine (<?php echo count($vaccines); ?> vaccine)
        </div>
        
        <?php if (count($vaccines) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hình ảnh</th>
                    <th>Tên Vaccine</th>
                    <th>Nhà SX</th>
                    <th>Loại</th>
                    <th>Giá</th>
                    <th>Nhóm tuổi</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vaccines as $vaccine): ?>
                <tr>
                    <td><?php echo htmlspecialchars($vaccine['vaccine_id']); ?></td>
                    <td>
             <img class="vaccine-image"  src="../<?php echo htmlspecialchars($vaccine['image']); ?>" alt="khong co hinh anh">

                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($vaccine['vaccine_name']); ?></strong>
                        <?php if ($vaccine['description']): ?>
                            <br><small style="color: #666;"><?php echo htmlspecialchars(substr($vaccine['description'], 0, 80)) . (strlen($vaccine['description']) > 80 ? '...' : ''); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($vaccine['manufacturer']); ?></td>
                    <td><?php echo htmlspecialchars($vaccine['type_name'] ?: 'Chưa phân loại'); ?></td>
                    <td class="price-display"><?php echo number_format($vaccine['price'], 0, ',', '.'); ?> VNĐ</td>
                    <td>
                        <?php if ($vaccine['age_codes']): ?>
                            <div class="age-codes-container">
                                <?php 
                                $age_codes = explode(',', $vaccine['age_codes']);
                                foreach ($age_codes as $code): 
                                ?>
                                    <span class="age-code-item"><?php echo htmlspecialchars(trim($code)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span style="color: #999;">Chưa xác định</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $vaccine['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo $vaccine['is_active'] ? 'Hoạt động' : 'Ngừng hoạt động'; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <a href="vaccines.php?action=edit&id=<?php echo htmlspecialchars($vaccine['vaccine_id']); ?>" 
                               class="btn btn-warning" style="font-size: 12px; padding: 5px 10px;">Sửa</a>
                            
                            <?php if ($vaccine['is_active']): ?>
                                <a href="vaccines.php?action=delete&id=<?php echo htmlspecialchars($vaccine['vaccine_id']); ?>" 
                                   class="btn btn-danger" style="font-size: 12px; padding: 5px 10px;"
                                   onclick="return confirm('Bạn có chắc muốn vô hiệu hóa vaccine này?')">Vô hiệu hóa</a>
                            <?php else: ?>
                                <a href="vaccines.php?action=restore&id=<?php echo htmlspecialchars($vaccine['vaccine_id']); ?>" 
                                   class="btn btn-success" style="font-size: 12px; padding: 5px 10px;"
                                   onclick="return confirm('Bạn có chắc muốn khôi phục vaccine này?')">Khôi phục</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <p>Không tìm thấy vaccine nào.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Preview image khi upload
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.innerHTML = '<div class="empty">Chưa có hình ảnh</div>';
    }
}

// Scroll to top khi có thông báo
<?php if ($message != ''): ?>
window.scrollTo({ top: 0, behavior: 'smooth' });
<?php endif; ?>

// Auto hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(function() {
            alert.remove();
        }, 500);
    });
}, 5000);

// Format price input
document.getElementById('price').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value) {
        e.target.value = parseInt(value);
    }
});

// Validate form before submit
document.querySelector('form').addEventListener('submit', function(e) {
    const requiredFields = ['vaccine_name', 'manufacturer', 'injection_site', 'storage_temperature', 'price', 'is_active'];
    let isValid = true;
    
    requiredFields.forEach(function(fieldName) {
        const field = document.getElementById(fieldName);
        if (!field.value.trim()) {
            field.style.borderColor = '#e74c3c';
            isValid = false;
        } else {
            field.style.borderColor = '#ddd';
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Vui lòng điền đầy đủ các trường bắt buộc (*)');
        return false;
    }
    
    // Validate price
    const price = parseFloat(document.getElementById('price').value);
    if (price <= 0) {
        e.preventDefault();
        alert('Giá vaccine phải lớn hơn 0');
        document.getElementById('price').focus();
        return false;
    }
    
    return true;
});

// Enable tooltips for long text
document.addEventListener('DOMContentLoaded', function() {
    const cells = document.querySelectorAll('td');
    cells.forEach(function(cell) {
        if (cell.scrollWidth > cell.clientWidth) {
            cell.title = cell.textContent;
        }
    });
});
</script>
</body>
</html>