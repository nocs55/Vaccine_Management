<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Xử lý các action
$action = getGET('action');
$message = '';
$messageType = '';

// Xử lý thêm footer mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_footer'])) {
    $type = getPOST('type');
    $section = getPOST('section');
    $title = getPOST('title');
    $content = getPOST('content');
    $url = getPOST('url');
    $sort_order = getPOST('sort_order');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($type)) {
        $message = 'Loại footer không được để trống!';
        $messageType = 'error';
    } else {
        $sql = "INSERT INTO footer (type, section, title, content, url, sort_order, is_active, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP())";
        $result = execute($sql, [$type, $section, $title, $content, $url, $sort_order, $is_active]);
        
        if ($result) {
            $message = 'Thêm footer thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi thêm footer!';
            $messageType = 'error';
        }
    }
}

// Xử lý cập nhật footer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_footer'])) {
    $id = getPOST('id');
    $type = getPOST('type');
    $section = getPOST('section');
    $title = getPOST('title');
    $content = getPOST('content');
    $url = getPOST('url');
    $sort_order = getPOST('sort_order');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($type)) {
        $message = 'Loại footer không được để trống!';
        $messageType = 'error';
    } else {
        $sql = "UPDATE footer SET type = ?, section = ?, title = ?, content = ?, url = ?, sort_order = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP() WHERE id = ?";
        $result = execute($sql, [$type, $section, $title, $content, $url, $sort_order, $is_active, $id]);
        
        if ($result) {
            $message = 'Cập nhật footer thành công!';
            $messageType = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi cập nhật footer!';
            $messageType = 'error';
        }
    }
}

// Xử lý xóa footer
if ($action == 'delete' && isset($_GET['id'])) {
    $id = getGET('id');
    
    $sql = "DELETE FROM footer WHERE id = ?";
    $result = execute($sql, [$id]);
    
    if ($result) {
        $message = 'Xóa footer thành công!';
        $messageType = 'success';
    } else {
        $message = 'Có lỗi xảy ra khi xóa footer!';
        $messageType = 'error';
    }
}

// Lấy danh sách footer
$sql = "SELECT * FROM footer ORDER BY sort_order ASC, id ASC";
$footerList = executeResult($sql);

// Lấy thông tin footer để edit
$editFooter = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $id = getGET('id');
    $editFooter = executeSingleResult("SELECT * FROM footer WHERE id = ?", [$id]);
}

// Hàm lấy tên loại
function getTypeName($type) {
    $types = [
        'config' => 'Cấu hình',
        'item' => 'Mục footer'
    ];
    return $types[$type] ?? $type;
}

// Hàm chuyển đổi HTML thành text thuần túy
function htmlToText($html) {
    // Loại bỏ tất cả các thẻ HTML
    $text = strip_tags($html);
    // Loại bỏ khoảng trắng thừa
    $text = preg_replace('/\s+/', ' ', $text);
    // Loại bỏ khoảng trắng đầu và cuối
    $text = trim($text);
    return $text;
}

// Hàm rút gọn text
function truncateText($text, $maxLength = 100) {
    if (mb_strlen($text) <= $maxLength) {
        return $text;
    }
    return mb_substr($text, 0, $maxLength) . '...';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Footer - Admin</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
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
            resize: vertical;
            min-height: 80px;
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
        .type-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        .type-config {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        .type-item {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .content-preview {
            max-width: 250px;
            max-height: 60px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            color: #333;
            line-height: 1.4;
        }
        .url-preview {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12px;
            color: #0066cc;
        }
        .filter-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            align-items: end;
        }
        .preview-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .preview-title {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        .preview-content {
            min-height: 100px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .preview-empty {
            color: #999;
            font-style: italic;
            text-align: center;
        }
        .footer-group {
            margin-bottom: 20px;
        }
        .footer-group h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 16px;
        }
        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .footer-link {
            color: #333;
            text-decoration: none;
            padding: 8px 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px solid #ddd;
            transition: all 0.3s;
            font-size: 14px;
        }
        .footer-link:hover {
            background: #e9ecef;
            border-color: #007bff;
            color: #007bff;
        }
        .ckeditor-container {
            margin-bottom: 20px;
        }
        .ckeditor-container label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
        }
        .text-only {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #333;
            line-height: 1.4;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <h1 class="page-title">Quản Lý Footer</h1>
    
    <?php if ($message != ''): ?>
        <div class="alert <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm/sửa footer -->
    <div class="form-container">
        <h2 class="form-title">
            <?php echo $editFooter ? 'Sửa Footer' : 'Thêm Footer Mới'; ?>
        </h2>
        <form method="POST" action="">
            <?php if ($editFooter): ?>
                <input type="hidden" name="id" value="<?php echo $editFooter['id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="type">Loại Footer *</label>
                <select id="type" name="type" required>
                    <option value="">-- Chọn loại --</option>
                    <option value="config" <?php echo ($editFooter && $editFooter['type'] == 'config') ? 'selected' : ''; ?>>Cấu hình</option>
                    <option value="item" <?php echo ($editFooter && $editFooter['type'] == 'item') ? 'selected' : ''; ?>>Mục footer</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="section">Phần</label>
                    <input type="text" id="section" name="section" 
                           value="<?php echo $editFooter ? htmlspecialchars($editFooter['section']) : ''; ?>"
                           placeholder="Ví dụ: company, support, legal...">
                </div>
                
                <div class="form-group">
                    <label for="sort_order">Thứ tự</label>
                    <input type="number" id="sort_order" name="sort_order" value="<?php echo $editFooter ? $editFooter['sort_order'] : '0'; ?>" min="0">
                </div>
            </div>
            
            <div class="form-group">
                <label for="title">Tiêu đề</label>
                <input type="text" id="title" name="title" 
                       value="<?php echo $editFooter ? htmlspecialchars($editFooter['title']) : ''; ?>"
                       placeholder="Tiêu đề footer">
            </div>
            
            <div class="ckeditor-container">
                <label for="content">Nội dung</label>
                <textarea id="content" name="content"><?php echo $editFooter ? htmlspecialchars($editFooter['content']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="url">URL</label>
                <input type="url" id="url" name="url" 
                       value="<?php echo $editFooter ? htmlspecialchars($editFooter['url']) : ''; ?>"
                       placeholder="https://example.com">
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" 
                           <?php echo (!$editFooter || $editFooter['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active">Kích hoạt</label>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" name="<?php echo $editFooter ? 'update_footer' : 'add_footer'; ?>" class="btn btn-primary">
                    <?php echo $editFooter ? 'Cập Nhật' : 'Thêm Mới'; ?>
                </button>
                <?php if ($editFooter): ?>
                    <a href="qli_footer.php" class="btn btn-secondary">Hủy</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bộ lọc -->
    <div class="filter-container">
        <div class="filter-row">
            <div class="form-group">
                <label for="searchInput">Tìm kiếm</label>
                <input type="text" id="searchInput" placeholder="Tìm kiếm theo tiêu đề, nội dung hoặc URL...">
            </div>
            <div class="form-group">
                <label for="typeFilter">Lọc theo loại</label>
                <select id="typeFilter">
                    <option value="">Tất cả loại</option>
                    <option value="config">Cấu hình</option>
                    <option value="item">Mục footer</option>
                </select>
            </div>
            <div class="form-group">
                <label for="sectionFilter">Lọc theo phần</label>
                <select id="sectionFilter">
                    <option value="">Tất cả phần</option>
                    <?php
                    $sections = array_unique(array_filter(array_column($footerList, 'section')));
                    sort($sections);
                    foreach ($sections as $section):
                    ?>
                        <option value="<?php echo htmlspecialchars($section); ?>"><?php echo htmlspecialchars($section); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Xem trước Footer -->
    <div class="preview-container">
        <h3 class="preview-title">Xem Trước Footer</h3>
        <div class="preview-content" id="footer-preview">
            <?php
            $activeFooters = array_filter($footerList, function($f) { return $f['is_active'] == 1; });
            usort($activeFooters, function($a, $b) { return $a['sort_order'] - $b['sort_order']; });
            
            if (empty($activeFooters)) {
                echo '<div class="preview-empty">Chưa có footer nào được kích hoạt</div>';
            } else {
                $groupedFooters = [];
                foreach ($activeFooters as $footer) {
                    $section = $footer['section'] ?: 'other';
                    if (!isset($groupedFooters[$section])) {
                        $groupedFooters[$section] = [];
                    }
                    $groupedFooters[$section][] = $footer;
                }
                
                foreach ($groupedFooters as $section => $footers) {
                    echo '<div class="footer-group">';
                    echo '<h4>' . htmlspecialchars(ucfirst($section)) . '</h4>';
                    echo '<div class="footer-links">';
                    foreach ($footers as $footer) {
                        $displayText = $footer['title'] ?: htmlToText(html_entity_decode($footer['content']));
                        $displayText = truncateText($displayText, 50);
                        if (!empty($footer['url'])) {
                            echo '<a href="' . htmlspecialchars($footer['url']) . '" class="footer-link" target="_blank">' . 
                                 htmlspecialchars($displayText) . '</a>';
                        } else {
                            echo '<span class="footer-link">' . htmlspecialchars($displayText) . '</span>';
                        }
                    }
                    echo '</div>';
                    echo '</div>';
                }
            }
            ?>
        </div>
    </div>

    <!-- Bảng danh sách footer -->
    <div class="table-container">
        <div class="table-header">
            Danh Sách Footer (<?php echo count($footerList); ?> mục)
        </div>
        <table id="footerTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Loại</th>
                    <th>Phần</th>
                    <th>Tiêu đề</th>
                    <th>Nội dung</th>
                    <th>URL</th>
                    <th>Thứ tự</th>
                    <th>Trạng thái</th>
                    <th>Cập nhật</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($footerList as $footer): ?>
                <tr>
                    <td><?php echo $footer['id']; ?></td>
                    <td>
                        <span class="type-badge type-<?php echo $footer['type']; ?>">
                            <?php echo getTypeName($footer['type']); ?>
                        </span>
                    </td>
                    <td><?php echo $footer['section'] ? htmlspecialchars($footer['section']) : '<em>Không có</em>'; ?></td>
                    <td><?php echo $footer['title'] ? htmlspecialchars($footer['title']) : '<em>Không có</em>'; ?></td>
                    <td>
                        <div class="content-preview text-only">
                            <?php 
                            if (!empty($footer['content'])) {
                                echo htmlspecialchars(truncateText(htmlToText(html_entity_decode($footer['content'])), 80));
                            } else {
                                echo '<em>Không có nội dung</em>';
                            }
                            ?>
                        </div>
                    </td>
                    <td>
                        <div class="url-preview">
                            <?php if (!empty($footer['url'])): ?>
                                <a href="<?php echo htmlspecialchars($footer['url']); ?>" target="_blank">
                                    <?php echo htmlspecialchars(truncateText($footer['url'], 30)); ?>
                                </a>
                            <?php else: ?>
                                <em>Không có URL</em>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?php echo $footer['sort_order']; ?></td>
                    <td>
                        <span class="status-badge <?php echo $footer['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo $footer['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?>
                        </span>
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($footer['updated_at'])); ?></td>
                    <td>
                        <div class="action-buttons">
                            <a href="qli_footer.php?action=edit&id=<?php echo $footer['id']; ?>" class="btn btn-warning">Sửa</a>
                            <a href="qli_footer.php?action=delete&id=<?php echo $footer['id']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Bạn có chắc muốn xóa footer này?')">Xóa</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Khởi tạo CKEditor
CKEDITOR.replace('content', {
    height: 150,
    toolbar: [
        { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike'] },
        { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent'] },
        { name: 'links', items: ['Link', 'Unlink'] },
        { name: 'insert', items: ['Image', 'Table', 'HorizontalRule'] },
        { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
        { name: 'colors', items: ['TextColor', 'BGColor'] },
        { name: 'tools', items: ['Maximize', 'ShowBlocks'] },
        { name: 'document', items: ['Source'] }
    ],
    removePlugins: 'elementspath',
    resize_enabled: false
});

// Tìm kiếm và lọc
document.getElementById('searchInput').addEventListener('input', filterTable);
document.getElementById('typeFilter').addEventListener('change', filterTable);
document.getElementById('sectionFilter').addEventListener('change', filterTable);

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const typeFilter = document.getElementById('typeFilter').value;
    const sectionFilter = document.getElementById('sectionFilter').value;
    const table = document.getElementById('footerTable');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        const type = row.cells[1].textContent.toLowerCase();
        const section = row.cells[2].textContent.toLowerCase();
        const title = row.cells[3].textContent.toLowerCase();
        const content = row.cells[4].textContent.toLowerCase();
        const url = row.cells[5].textContent.toLowerCase();
        
        const matchSearch = title.includes(searchTerm) || content.includes(searchTerm) || url.includes(searchTerm);
        const matchType = !typeFilter || type.includes(getTypeName(typeFilter).toLowerCase());
        const matchSection = !sectionFilter || section.includes(sectionFilter.toLowerCase());
        
        if (matchSearch && matchType && matchSection) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}

function getTypeName(type) {
    const types = {
        'config': 'Cấu hình',
        'item': 'Mục footer'
    };
    return types[type] || type;
}

// Xử lý form submit để lấy dữ liệu từ CKEditor
document.querySelector('form').addEventListener('submit', function(e) {
    // Cập nhật dữ liệu từ CKEditor vào textarea
    for (let instanceName in CKEDITOR.instances) {
        CKEDITOR.instances[instanceName].updateElement();
    }
});
</script>
</body>
</html>