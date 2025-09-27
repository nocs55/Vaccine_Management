<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý bật/tắt trạng thái tin tức
if ($action == 'toggle_status' && isset($_GET['id'])) {
    $news_id = getGET('id');
    
    // Lấy trạng thái hiện tại
    $currentNews = executeSingleResult("SELECT status FROM news WHERE news_id = ?", [$news_id]);
    if ($currentNews) {
        $newStatus = ($currentNews['status'] == 'active') ? 'inactive' : 'active';
        $sql = "UPDATE news SET status = ?, updated_at = NOW() WHERE news_id = ?";
        $result = execute($sql, [$newStatus, $news_id]);
        
        if ($result) {
            $statusText = ($newStatus == 'active') ? 'kích hoạt' : 'vô hiệu hóa';
            $message = "Đã $statusText tin tức thành công!";
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thay đổi trạng thái!';
            $messageType = 'error';
        }
    } else {
        $message = 'Không tìm thấy tin tức!';
        $messageType = 'error';
    }
}

// Xử lý thêm tin tức mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_news'])) {
    $title = getPOST('title');
    $content = getPOST('content');
    $author = getPOST('author');
    $source = getPOST('source');
    $image = getPOST('image');
    $status = getPOST('status');
    
    // Kiểm tra tiêu đề đã tồn tại chưa
    $checkNews = executeSingleResult("SELECT news_id FROM news WHERE title = ?", [$title]);
    if ($checkNews) {
        $message = 'Tiêu đề tin tức đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "INSERT INTO news (title, content, author, source, image, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $result = execute($sql, [$title, $content, $author, $source, $image, $status]);
        
        if ($result) {
            $message = 'Thêm tin tức thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm tin tức!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật tin tức
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_news'])) {
    $news_id = getPOST('news_id');
    $title = getPOST('title');
    $content = getPOST('content');
    $author = getPOST('author');
    $source = getPOST('source');
    $image = getPOST('image');
    $status = getPOST('status');
    
    // Kiểm tra tiêu đề đã tồn tại chưa (trừ tin tức hiện tại)
    $checkNews = executeSingleResult("SELECT news_id FROM news WHERE title = ? AND news_id != ?", [$title, $news_id]);
    if ($checkNews) {
        $message = 'Tiêu đề tin tức đã tồn tại!';
        $messageType = 'error';
    } else {
        $sql = "UPDATE news SET title = ?, content = ?, author = ?, source = ?, image = ?, status = ?, updated_at = NOW() WHERE news_id = ?";
        $result = execute($sql, [$title, $content, $author, $source, $image, $status, $news_id]);
        
        if ($result) {
            $message = 'Cập nhật tin tức thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật tin tức!';
            $messageType = 'error';
        }
    }
}

// Xử lý xóa tin tức
if ($action == 'delete' && isset($_GET['id'])) {
    $news_id = getGET('id');
    
    $sql = "DELETE FROM news WHERE news_id = ?";
    $result = execute($sql, [$news_id]);
    
    if ($result) {
        $message = 'Xóa tin tức thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi xóa tin tức!';
        $messageType = 'error';
    }
}

// Lấy danh sách tin tức
$sql = "SELECT * FROM news ORDER BY created_at DESC";
$newsList = executeResult($sql);

// Lấy thông tin tin tức để edit
$editNews = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $news_id = getGET('id');
    $editNews = executeSingleResult("SELECT * FROM news WHERE news_id = ?", [$news_id]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Tin Tức - Admin</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ckeditor/4.22.1/ckeditor.js"></script>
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
            height: 120px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-row-3 {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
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
            margin: 0 5px;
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
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        .status-icon {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
        .status-active .status-icon {
            background-color: #28a745;
        }
        .status-inactive .status-icon {
            background-color: #dc3545;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .news-image {
            max-width: 60px;
            height: auto;
            border-radius: 4px;
        }
        .content-preview {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .cke_chrome {
            border: 1px solid #ddd !important;
            border-radius: 5px !important;
        }
        .action-buttons a,
        .action-buttons button {
            padding: 8px 12px;
            font-size: 12px;
            border-radius: 4px;
        }
        .btn-group {
            text-align: center;
            margin-top: 30px;
        }
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 24px;
        }
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }
        input:checked + .toggle-slider {
            background-color: #28a745;
        }
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        .toggle-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>

<div class="content">
    <h1 class="page-title">Quản Lý Tin Tức</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa tin tức -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $editNews ? 'Sửa Tin Tức' : 'Thêm Tin Tức Mới'; ?>
        </h2>
        <form method="POST" action="">
            <?php if ($editNews): ?>
                <input type="hidden" name="news_id" value="<?php echo $editNews['news_id']; ?>">
            <?php endif; ?>
            
            <div class="form-row-3">
                <div class="form-group">
                    <label for="title">Tiêu đề *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo $editNews ? htmlspecialchars($editNews['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="author">Tác giả *</label>
                    <input type="text" id="author" name="author" required 
                           value="<?php echo $editNews ? htmlspecialchars($editNews['author']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Trạng thái</label>
                    <select id="status" name="status">
                        <option value="active" <?php echo ($editNews && $editNews['status'] == 'active') ? 'selected' : ''; ?>>Hoạt động</option>
                        <option value="inactive" <?php echo ($editNews && $editNews['status'] == 'inactive') ? 'selected' : ''; ?>>Không hoạt động</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="source">Nguồn *</label>
                    <input type="text" id="source" name="source" required 
                           value="<?php echo $editNews ? htmlspecialchars($editNews['source']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="image">Đường dẫn hình ảnh</label>
                    <input type="text" id="image" name="image" 
                           value="<?php echo $editNews ? htmlspecialchars($editNews['image']) : ''; ?>"
                           placeholder="assets/images/news/example.jpg">
                </div>
            </div>
            
            <div class="form-group">
                <label for="content">Nội dung *</label>
                <textarea id="content" name="content" required><?php echo $editNews ? htmlspecialchars($editNews['content']) : ''; ?></textarea>
            </div>
            
            <div class="btn-group">
                <button type="submit" name="<?php echo $editNews ? 'update_news' : 'add_news'; ?>" class="btn btn-primary">
                    <?php echo $editNews ? 'Cập Nhật' : 'Thêm Mới'; ?>
                </button>
                <?php if ($editNews): ?>
                    <a href="news.php" class="btn btn-secondary">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách tin tức -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Tin Tức (<?php echo count($newsList); ?> tin tức)
        </div>
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th>Nội dung</th>
                    <th>Tác giả</th>
                    <th>Nguồn</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($newsList)): ?>
                    <tr>
                        <td colspan="9" class="text-center" style="text-align: center; padding: 20px; color: #666;">
                            Không có tin tức nào
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $stt = 1; ?>
                    <?php foreach ($newsList as $news): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td>
                            <?php if ($news['image']): ?>
                                <img src="../<?php echo htmlspecialchars($news['image']); ?>" 
                                     alt="News Image" class="news-image">
                            <?php else: ?>
                                <span style="color: #999;">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($news['title']); ?></strong>
                        </td>
                        <td>
                            <div class="content-preview">
                                <?php echo htmlspecialchars(strip_tags($news['content'])); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($news['author']); ?></td>
                        <td><?php echo htmlspecialchars($news['source']); ?></td>
                        <td>
                            <div class="toggle-container">
                                <span class="status-badge <?php echo $news['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>">
                                    <span class="status-icon"></span>
                                    <?php echo $news['status'] == 'active' ? 'Hoạt động' : 'Không hoạt động'; ?>
                                </span>
                                <div class="toggle-switch">
                                    <input type="checkbox" 
                                           <?php echo $news['status'] == 'active' ? 'checked' : ''; ?> 
                                           onchange="toggleNewsStatus(<?php echo $news['news_id']; ?>)">
                                    <span class="toggle-slider"></span>
                                </div>
                            </div>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($news['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="news.php?action=edit&id=<?php echo $news['news_id']; ?>" class="btn btn-warning">Sửa</a>
                                <a href="news.php?action=delete&id=<?php echo $news['news_id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Bạn có chắc muốn xóa tin tức này?')">Xóa</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Initialize CKEditor
CKEDITOR.replace('content', {
    height: 400,
    filebrowserBrowseUrl: '/ckfinder/ckfinder.html',
    filebrowserImageBrowseUrl: '/ckfinder/ckfinder.html?type=Images',
    filebrowserFlashBrowseUrl: '/ckfinder/ckfinder.html?type=Flash',
    filebrowserUploadUrl: '/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Files',
    filebrowserImageUploadUrl: '/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Images',
    filebrowserFlashUploadUrl: '/ckfinder/core/connector/php/connector.php?command=QuickUpload&type=Flash',
    toolbar: [
        { name: 'document', items: ['Source', '-', 'Save', 'NewPage', 'Preview', 'Print'] },
        { name: 'clipboard', items: ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'] },
        { name: 'editing', items: ['Find', 'Replace', '-', 'SelectAll'] },
        '/',
        { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'RemoveFormat'] },
        { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', 'CreateDiv', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'] },
        { name: 'links', items: ['Link', 'Unlink', 'Anchor'] },
        { name: 'insert', items: ['Image', 'Flash', 'Table', 'HorizontalRule', 'Smiley', 'SpecialChar'] },
        '/',
        { name: 'styles', items: ['Styles', 'Format', 'Font', 'FontSize'] },
        { name: 'colors', items: ['TextColor', 'BGColor'] },
        { name: 'tools', items: ['Maximize', 'ShowBlocks'] }
    ]
});

// Function to toggle news status
function toggleNewsStatus(newsId) {
    if (confirm('Bạn có chắc muốn thay đổi trạng thái tin tức này?')) {
        window.location.href = 'news.php?action=toggle_status&id=' + newsId;
    } else {
        // Revert toggle if user cancels
        window.location.reload();
    }
}

// Function to strip HTML tags for preview
function stripHtmlTags(html) {
    var tmp = document.createElement('div');
    tmp.innerHTML = html;
    return tmp.textContent || tmp.innerText || '';
}
</script>
</body>
</html>