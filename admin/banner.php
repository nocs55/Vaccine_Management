<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Function xử lý đường dẫn hình ảnh
function getImagePath($imagePath) {
    if (empty($imagePath)) {
        return '';
    }
    
    // Nếu là đường dẫn tuyệt đối (http/https)
    if (strpos($imagePath, 'http') === 0) {
        return $imagePath;
    }
    
    // Nếu bắt đầu bằng / thì là đường dẫn từ root
    if (strpos($imagePath, '/') === 0) {
        return $imagePath;
    }
    
    // Nếu là đường dẫn tương đối, thêm ../ để lùi về thư mục gốc
    return '../' . $imagePath;
}

// Function xử lý upload file
function handleFileUpload($file, $uploadDir = '../assets/images/banners/') {
    // Tạo thư mục nếu chưa tồn tại
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Kiểm tra lỗi upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Lỗi upload file'];
    }
    
    // Kiểm tra kích thước file (5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File quá lớn (tối đa 5MB)'];
    }
    
    // Kiểm tra định dạng file
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (jpg, png, gif, webp)'];
    }
    
    // Tạo tên file unique
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = 'banner_' . time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
    $filePath = $uploadDir . $fileName;
    
    // Di chuyển file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return ['success' => true, 'path' => 'assets/images/banners/' . $fileName];
    } else {
        return ['success' => false, 'message' => 'Không thể lưu file'];
    }
}

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý thêm banner mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_banner'])) {
    $title = getPOST('title');
    $image_url = getPOST('image_url');
    $link = getPOST('link');
    $sort_order = getPOST('sort_order');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Xử lý upload file nếu có
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = handleFileUpload($_FILES['image_file']);
        if ($uploadResult['success']) {
            $image_url = $uploadResult['path'];
        } else {
            $message = $uploadResult['message'];
            $messageType = 'error';
        }
    }
    
    // Tiếp tục xử lý nếu không có lỗi upload
    if ($messageType !== 'error') {
        // Kiểm tra thứ tự đã tồn tại chưa
        $checkOrder = executeSingleResult("SELECT id FROM banners WHERE sort_order = ?", [$sort_order]);
        if ($checkOrder) {
            $message = 'Thứ tự hiển thị đã tồn tại!';
            $messageType = 'error';
        } else {
            // Nếu không nhập link thì set null
            if (empty($link)) {
                $link = null;
            }
            
            $sql = "INSERT INTO banners (title, image_url, link, sort_order, is_active) VALUES (?, ?, ?, ?, ?)";
            $result = execute($sql, [$title, $image_url, $link, $sort_order, $is_active]);
            
            if ($result) {
                $message = 'Thêm banner thành công!';
                $messageType = 'success';
            } else {
                $message = 'Có lỗi xảy ra khi thêm banner!';
                $messageType = 'error';
            }
        }
    }
}

// Xử lý cập nhật banner
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_banner'])) {
    $banner_id = getPOST('banner_id');
    $title = getPOST('title');
    $image_url = getPOST('image_url');
    $link = getPOST('link');
    $sort_order = getPOST('sort_order');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Xử lý upload file nếu có
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = handleFileUpload($_FILES['image_file']);
        if ($uploadResult['success']) {
            $image_url = $uploadResult['path'];
        } else {
            $message = $uploadResult['message'];
            $messageType = 'error';
        }
    }
    
    // Tiếp tục xử lý nếu không có lỗi upload
    if ($messageType !== 'error') {
        if (empty($link)) {
            $link = null;
        }
        
        // Kiểm tra thứ tự đã tồn tại chưa (trừ banner hiện tại)
        $checkOrder = executeSingleResult("SELECT id FROM banners WHERE sort_order = ? AND id != ?", [$sort_order, $banner_id]);
        if ($checkOrder) {
            $message = 'Thứ tự hiển thị đã tồn tại!';
            $messageType = 'error';
        } else {
            $sql = "UPDATE banners SET title = ?, image_url = ?, link = ?, sort_order = ?, is_active = ? WHERE id = ?";
            $result = execute($sql, [$title, $image_url, $link, $sort_order, $is_active, $banner_id]);
            
            if ($result) {
                $message = 'Cập nhật banner thành công!';
                $messageType = 'success';
            } else {
                $message = 'Có lỗi xảy ra khi cập nhật banner!';
                $messageType = 'error';
            }
        }
    }
}

// Xử lý toggle trạng thái banner
if ($action == 'toggle' && isset($_GET['id'])) {
    $banner_id = getGET('id');
    
    $banner = executeSingleResult("SELECT is_active FROM banners WHERE id = ?", [$banner_id]);
    if ($banner) {
        $new_status = $banner['is_active'] ? 0 : 1;
        $sql = "UPDATE banners SET is_active = ? WHERE id = ?";
        $result = execute($sql, [$new_status, $banner_id]);
        
        if ($result) {
            $message = $new_status ? 'Kích hoạt banner thành công!' : 'Tạm dừng banner thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thay đổi trạng thái banner!';
            $messageType = 'error';
        }
    }
}

// Xử lý xóa banner
if ($action == 'delete' && isset($_GET['id'])) {
    $banner_id = getGET('id');
    
    $sql = "DELETE FROM banners WHERE id = ?";
    $result = execute($sql, [$banner_id]);
    
    if ($result) {
        $message = 'Xóa banner thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi xóa banner!';
        $messageType = 'error';
    }
}

// Lấy danh sách banners
$sql = "SELECT * FROM banners ORDER BY sort_order ASC";
$bannerList = executeResult($sql);

// Lấy thông tin banner để edit
$editBanner = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $banner_id = getGET('id');
    $editBanner = executeSingleResult("SELECT * FROM banners WHERE id = ?", [$banner_id]);
}

// Lấy thứ tự tiếp theo
$nextOrder = executeSingleResult("SELECT MAX(sort_order) + 1 as next_order FROM banners");
$nextOrderValue = $nextOrder ? $nextOrder['next_order'] : 1;

// ĐẶT TÊN FILE CHÍNH XÁC Ở ĐÂY
$currentFile = basename($_SERVER['PHP_SELF']); // Tự động lấy tên file hiện tại
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Banner - Admin</title>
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
        
        /* Styles cho image upload */
        .image-upload-container {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background-color: #f9f9f9;
            transition: all 0.3s ease;
        }
        .image-upload-container:hover {
            border-color: #3498db;
            background-color: #f0f8ff;
        }
        .image-upload-container.dragover {
            border-color: #3498db;
            background-color: #e3f2fd;
        }
        .upload-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .upload-tab {
            flex: 1;
            padding: 10px;
            background: #f8f9fa;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .upload-tab.active {
            background: #3498db;
            color: white;
        }
        .upload-tab:hover {
            background: #2980b9;
            color: white;
        }
        .upload-content {
            display: none;
        }
        .upload-content.active {
            display: block;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        .file-input-label {
            display: inline-block;
            padding: 12px 25px;
            background: #3498db;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }
        .file-input-label:hover {
            background: #2980b9;
        }
        .file-info {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }
        .selected-file {
            margin-top: 10px;
            padding: 8px;
            background: #e8f5e8;
            border-radius: 4px;
            font-size: 14px;
            color: #2d6a2d;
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
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .banner-preview {
            width: 80px;
            height: 50px;
            border-radius: 5px;
            object-fit: cover;
            border: 1px solid #ddd;
        }
        .banner-preview-placeholder {
            width: 80px;
            height: 50px;
            border-radius: 5px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            font-size: 12px;
            border: 1px solid #ddd;
        }
        .image-preview {
            max-width: 200px;
            max-height: 100px;
            border-radius: 5px;
            margin-top: 10px;
            display: none;
            border: 1px solid #ddd;
        }
        .form-help {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 90px 10px 20px 10px;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .action-buttons {
                flex-direction: column;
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
    <h1 class="page-title">Quản Lý Banner</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa banner -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $editBanner ? 'Sửa Thông Tin Banner' : 'Thêm Banner Mới'; ?>
        </h2>
        <form method="POST" action="" enctype="multipart/form-data">
            <?php if ($editBanner): ?>
                <input type="hidden" name="banner_id" value="<?php echo $editBanner['id']; ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Tiêu đề banner *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo $editBanner ? htmlspecialchars($editBanner['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="sort_order">Thứ tự hiển thị *</label>
                    <input type="number" id="sort_order" name="sort_order" min="1" required 
                           value="<?php echo $editBanner ? $editBanner['sort_order'] : $nextOrderValue; ?>">
                    <div class="form-help">Số thứ tự hiển thị banner (1 = đầu tiên)</div>
                </div>
            </div>
            
            <div class="form-group">
                <label>Hình ảnh banner *</label>
                <div class="image-upload-container">
                    <div class="upload-tabs">
                        <button type="button" class="upload-tab active" onclick="switchTab('url')">Nhập URL</button>
                        <button type="button" class="upload-tab" onclick="switchTab('file')">Chọn File</button>
                    </div>
                    
                    <div id="url-content" class="upload-content active">
                        <input type="text" id="image_url" name="image_url" 
                               value="<?php echo $editBanner ? htmlspecialchars($editBanner['image_url']) : ''; ?>"
                               placeholder="assets/images/banner.jpg hoặc https://example.com/image.jpg"
                               onchange="previewImage()" onkeyup="previewImage()">
                        <div class="form-help">Nhập đường dẫn tới file hình ảnh (jpg, png, webp)</div>
                    </div>
                    
                    <div id="file-content" class="upload-content">
                        <div class="file-input-wrapper">
                            <input type="file" id="image_file" name="image_file" accept="image/*" onchange="handleFileSelect(this)">
                            <label for="image_file" class="file-input-label">
                                📁 Chọn File Hình Ảnh
                            </label>
                        </div>
                        <div class="file-info">
                            Chấp nhận: JPG, PNG, GIF, WebP (Tối đa 5MB)
                        </div>
                        <div id="selected-file" class="selected-file" style="display: none;"></div>
                    </div>
                </div>
                <img id="imagePreview" class="image-preview" alt="Preview">
            </div>
            
            <div class="form-group">
                <label for="link">Liên kết</label>
                <input type="text" id="link" name="link" 
                       value="<?php echo $editBanner ? htmlspecialchars($editBanner['link']) : ''; ?>"
                       placeholder="https://example.com hoặc /page.php">
                <div class="form-help">Để trống nếu không muốn liên kết đến trang nào</div>
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" 
                           <?php echo (!$editBanner || $editBanner['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active">Kích hoạt banner</label>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="<?php echo $editBanner ? 'update_banner' : 'add_banner'; ?>" class="btn btn-primary">
                    <?php echo $editBanner ? 'Cập Nhật' : 'Thêm Mới'; ?>
                </button>
                <?php if ($editBanner): ?>
                    <a href="<?php echo $currentFile; ?>" class="btn btn-secondary">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách banner -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Banner (<?php echo count($bannerList); ?> banner)
        </div>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th>Liên kết</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($bannerList) > 0): ?>
                    <?php $stt = 1; ?>
                    <?php foreach ($bannerList as $banner): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td>
                            <?php if ($banner['image_url']): ?>
                                <img src="<?php echo getImagePath($banner['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($banner['title']); ?>" 
                                     class="banner-preview"
                                     onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'banner-preview-placeholder\'>No Image</div>'">
                            <?php else: ?>
                                <div class="banner-preview-placeholder">No Image</div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($banner['title']); ?></strong></td>
                        <td>
                            <?php if ($banner['link']): ?>
                                <a href="<?php echo htmlspecialchars($banner['link']); ?>" target="_blank" style="color: #3498db;">
                                    <?php echo strlen($banner['link']) > 30 ? substr($banner['link'], 0, 30) . '...' : htmlspecialchars($banner['link']); ?>
                                </a>
                            <?php else: ?>
                                <em>Không có</em>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo $banner['sort_order']; ?></strong></td>
                        <td>
                            <span class="status-badge <?php echo $banner['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $banner['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($banner['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="<?php echo $currentFile; ?>?action=edit&id=<?php echo $banner['id']; ?>" class="btn btn-warning">Sửa</a>
                                <a href="<?php echo $currentFile; ?>?action=toggle&id=<?php echo $banner['id']; ?>" 
                                   class="btn btn-<?php echo $banner['is_active'] ? 'danger' : 'success'; ?>"
                                   onclick="return confirm('Bạn có chắc muốn <?php echo $banner['is_active'] ? 'tạm dừng' : 'kích hoạt'; ?> banner này?')">
                                    <?php echo $banner['is_active'] ? 'Tắt' : 'Bật'; ?>
                                </a>
                                <a href="<?php echo $currentFile; ?>?action=delete&id=<?php echo $banner['id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Bạn có chắc muốn xóa banner này?')">Xóa</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px;">
                            <em>Chưa có banner nào</em>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Chuyển đổi tab upload
function switchTab(tabName) {
    // Xóa class active khỏi tất cả tabs
    document.querySelectorAll('.upload-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.upload-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Thêm class active vào tab được chọn
    event.target.classList.add('active');
    document.getElementById(tabName + '-content').classList.add('active');
    
    // Reset các input
    if (tabName === 'url') {
        document.getElementById('image_file').value = '';
        document.getElementById('selected-file').style.display = 'none';
    } else {
        document.getElementById('image_url').value = '';
    }
    
    // Ẩn preview khi chuyển tab
    document.getElementById('imagePreview').style.display = 'none';
}

// Xử lý khi chọn file
function handleFileSelect(input) {
    const fileInfo = document.getElementById('selected-file');
    const preview = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const fileName = file.name;
        const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
        
        // Hiển thị thông tin file
        fileInfo.innerHTML = `
            <strong>Đã chọn:</strong> ${fileName}<br>
            <strong>Kích thước:</strong> ${fileSize} MB
        `;
        fileInfo.style.display = 'block';
        
        // Hiển thị preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
        
        // Xóa URL input
        document.getElementById('image_url').value = '';
    } else {
        fileInfo.style.display = 'none';
        preview.style.display = 'none';
    }
}

// Preview hình ảnh từ URL
function previewImage() {
    const urlInput = document.getElementById('image_url');
    const preview = document.getElementById('imagePreview');
    const fileInput = document.getElementById('image_file');
    
    if (urlInput.value.trim() !== '') {
        // Xóa file input
        fileInput.value = '';
        document.getElementById('selected-file').style.display = 'none';
        
        // Hiển thị preview
        preview.src = urlInput.value;
        preview.style.display = 'block';
        
        // Xử lý lỗi load hình
        preview.onerror = function() {
            this.style.display = 'none';
        };
    } else {
        preview.style.display = 'none';
    }
}

// Drag and drop cho file upload
document.addEventListener('DOMContentLoaded', function() {
    const uploadContainer = document.querySelector('.image-upload-container');
    const fileInput = document.getElementById('image_file');
    
    // Ngăn chặn default drag behaviors
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadContainer.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    // Highlight khi drag over
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadContainer.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        uploadContainer.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight(e) {
        uploadContainer.classList.add('dragover');
    }
    
    function unhighlight(e) {
        uploadContainer.classList.remove('dragover');
    }
    
    // Xử lý drop files
    uploadContainer.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length > 0) {
            // Chuyển sang tab file nếu đang ở tab URL
            if (document.getElementById('url-content').classList.contains('active')) {
                switchTab('file');
            }
            
            // Gán file vào input
            fileInput.files = files;
            handleFileSelect(fileInput);
        }
    }
    
    // Preview hình ảnh ban đầu nếu có
    if (document.getElementById('image_url').value.trim() !== '') {
        previewImage();
    }
});

// Confirm trước khi xóa
function confirmDelete(bannerId, bannerTitle) {
    if (confirm(`Bạn có chắc muốn xóa banner "${bannerTitle}"?\nHành động này không thể hoàn tác!`)) {
        window.location.href = `${window.location.pathname}?action=delete&id=${bannerId}`;
    }
}

// Confirm trước khi toggle status
function confirmToggle(bannerId, currentStatus, bannerTitle) {
    const action = currentStatus ? 'tạm dừng' : 'kích hoạt';
    if (confirm(`Bạn có chắc muốn ${action} banner "${bannerTitle}"?`)) {
        window.location.href = `${window.location.pathname}?action=toggle&id=${bannerId}`;
    }
}

// Tự động ẩn thông báo sau 5 giây
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });
});

// Kiểm tra form trước khi submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const imageUrl = document.getElementById('image_url').value.trim();
            const imageFile = document.getElementById('image_file').files[0];
            
            // Kiểm tra phải có ít nhất một trong hai: URL hoặc file
            if (!imageUrl && !imageFile) {
                e.preventDefault();
                alert('Vui lòng chọn hình ảnh bằng cách nhập URL hoặc chọn file!');
                return false;
            }
            
            // Kiểm tra sort_order không được trống
            const sortOrder = document.getElementById('sort_order').value;
            if (!sortOrder || sortOrder < 1) {
                e.preventDefault();
                alert('Vui lòng nhập thứ tự hiển thị (số nguyên dương)!');
                return false;
            }
            
            // Kiểm tra title không được trống
            const title = document.getElementById('title').value.trim();
            if (!title) {
                e.preventDefault();
                alert('Vui lòng nhập tiêu đề banner!');
                return false;
            }
            
            return true;
        });
    }
});
</script>

</body>
</html>