<?php
// Đặt header JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache');

// Chỉ chấp nhận POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => ['message' => 'Phương thức không được phép']]);
    exit;
}

// Kiểm tra file upload
if (!isset($_FILES['upload'])) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'Không có file được tải lên']]);
    exit;
}

$uploadedFile = $_FILES['upload'];

// Kiểm tra lỗi upload
if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'File quá lớn (vượt quá giới hạn PHP)',
        UPLOAD_ERR_FORM_SIZE => 'File quá lớn (vượt quá giới hạn form)',
        UPLOAD_ERR_PARTIAL => 'File chỉ được tải lên một phần',
        UPLOAD_ERR_NO_FILE => 'Không có file được tải lên',
        UPLOAD_ERR_NO_TMP_DIR => 'Thiếu thư mục tạm',
        UPLOAD_ERR_CANT_WRITE => 'Lỗi ghi file',
        UPLOAD_ERR_EXTENSION => 'Extension PHP đã dừng upload'
    ];
    
    $message = isset($errorMessages[$uploadedFile['error']]) 
        ? $errorMessages[$uploadedFile['error']] 
        : 'Lỗi upload không xác định';
    
    http_response_code(400);
    echo json_encode(['error' => ['message' => $message]]);
    exit;
}

$fileName = $uploadedFile['name'];
$fileTmpPath = $uploadedFile['tmp_name'];
$fileSize = $uploadedFile['size'];
$fileType = $uploadedFile['type'];

// Kiểm tra file có tồn tại
if (!file_exists($fileTmpPath)) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'File tạm không tồn tại']]);
    exit;
}

// Kiểm tra định dạng file
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($fileType, $allowedTypes) || !in_array($fileExtension, $allowedExtensions)) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'Định dạng file không hợp lệ. Chỉ chấp nhận JPEG, JPG, PNG, GIF, WEBP.']]);
    exit;
}

// Kiểm tra kích thước file (5MB)
$maxFileSize = 5 * 1024 * 1024;
if ($fileSize > $maxFileSize) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'File quá lớn. Kích thước tối đa là 5MB.']]);
    exit;
}

// Kiểm tra nội dung file có phải là hình ảnh thật
$imageInfo = getimagesize($fileTmpPath);
if ($imageInfo === false) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'File không phải là hình ảnh hợp lệ.']]);
    exit;
}

// Tạo thư mục upload nếu chưa có
$uploadDir = '../uploads/ckeditor/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['error' => ['message' => 'Không thể tạo thư mục upload.']]);
        exit;
    }
}

// Tạo tên file mới để tránh trùng lặp
$newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
$uploadPath = $uploadDir . $newFileName;

// Di chuyển file từ thư mục tạm đến thư mục đích
if (move_uploaded_file($fileTmpPath, $uploadPath)) {
    // Đặt quyền cho file
    chmod($uploadPath, 0644);
    
    // Trả về URL tương đối để CKEditor sử dụng
    $fileUrl = 'uploads/ckeditor/' . $newFileName;
    
    // Trả về response theo format CKEditor 5
    echo json_encode([
        'url' => $fileUrl,
        'uploaded' => true,
        'fileName' => $newFileName,
        'originalName' => $fileName
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => ['message' => 'Lỗi khi lưu file. Vui lòng thử lại.']]);
}
?>