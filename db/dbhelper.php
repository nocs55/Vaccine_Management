<?php
require_once('config.php');

/**
 * Lớp DatabaseHelper - Quản lý kết nối và truy vấn database
 */
class DatabaseHelper {
    private static $connection = null;

    private static function getConnection() {
        if (self::$connection == null) {
            try {
                self::$connection = new mysqli(HOST, USERNAME, PASSWORD, DATABASE);
                
                // Kiểm tra lỗi kết nối
                if (self::$connection->connect_error) {
                    throw new Exception("Kết nối database thất bại: " . self::$connection->connect_error);
                }
                
                // Set charset UTF-8
                self::$connection->set_charset('utf8mb4');
                
            } catch (Exception $e) {
                error_log("Database connection error: " . $e->getMessage());
                die("Lỗi kết nối database. Vui lòng thử lại sau.");
            }
        }
        return self::$connection;
    }
    
    /**
     * Thực hiện các lệnh INSERT/UPDATE/DELETE
     * @param string $sql - Câu lệnh SQL
     * @param array $params - Tham số để bind (tùy chọn)
     * @return bool - True nếu thành công
     */
    public static function execute($sql, $params = []) {
        try {
            $conn = self::getConnection();
            
            if (!empty($params)) {
                // Sử dụng prepared statement để tránh SQL injection
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Prepare statement failed: " . $conn->error);
                }
                
                // Bind parameters
                if (!empty($params)) {
                    $types = str_repeat('s', count($params)); // Mặc định tất cả là string
                    $stmt->bind_param($types, ...$params);
                }
                
                $result = $stmt->execute();
                $stmt->close();
                return $result;
            } else {
                // Thực hiện truy vấn thông thường (chỉ dùng khi không có tham số)
                return $conn->query($sql);
            }
            
        } catch (Exception $e) {
            error_log("Execute query error: " . $e->getMessage() . " | SQL: " . $sql);
            return false;
        }
    }
    
    /**
     * Thực hiện lệnh SELECT và trả về nhiều bản ghi
     * @param string $sql - Câu lệnh SQL
     * @param array $params - Tham số để bind (tùy chọn)
     * @return array - Mảng kết quả
     */
    public static function executeResult($sql, $params = []) {
        $data = [];
        
        try {
            $conn = self::getConnection();
            
            if (!empty($params)) {
                // Sử dụng prepared statement
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Prepare statement failed: " . $conn->error);
                }
                
                // Bind parameters
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $data[] = $row;
                }
                
                $stmt->close();
            } else {
                // Truy vấn thông thường
                $result = $conn->query($sql);
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $data[] = $row;
                    }
                }
            }
            
        } catch (Exception $e) {
            error_log("ExecuteResult query error: " . $e->getMessage() . " | SQL: " . $sql);
        }
        
        return $data;
    }
    
    /**
     * Thực hiện lệnh SELECT và trả về 1 bản ghi duy nhất
     * @param string $sql - Câu lệnh SQL
     * @param array $params - Tham số để bind (tùy chọn)
     * @return array|null - Bản ghi hoặc null nếu không tìm thấy
     */
    public static function executeSingleResult($sql, $params = []) {
        $data = null;
        
        try {
            $conn = self::getConnection();
            
            if (!empty($params)) {
                // Sử dụng prepared statement
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Prepare statement failed: " . $conn->error);
                }
                
                // Bind parameters
                $types = str_repeat('s', count($params));
                $stmt->bind_param($types, ...$params);
                
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    $data = $row;
                }
                
                $stmt->close();
            } else {
                // Truy vấn thông thường
                $result = $conn->query($sql);
                if ($result && $row = $result->fetch_assoc()) {
                    $data = $row;
                }
            }
            
        } catch (Exception $e) {
            error_log("ExecuteSingleResult query error: " . $e->getMessage() . " | SQL: " . $sql);
        }
        
        return $data;
    }
    
    /**
     * Lấy ID của bản ghi vừa được insert
     * @return int - ID vừa insert
     */
    public static function getInsertId() {
        $conn = self::getConnection();
        return $conn->insert_id;
    }
    
    /**
     * Đếm số bản ghi bị ảnh hưởng
     * @return int - Số bản ghi affected
     */
    public static function getAffectedRows() {
        $conn = self::getConnection();
        return $conn->affected_rows;
    }
    
    /**
     * Escape string để tránh SQL injection (dự phòng)
     * @param string $str - Chuỗi cần escape
     * @return string - Chuỗi đã escape
     */
    public static function escapeString($str) {
        $conn = self::getConnection();
        return $conn->real_escape_string($str);
    }
    
    /**
     * Bắt đầu transaction
     */
    public static function beginTransaction() {
        $conn = self::getConnection();
        $conn->autocommit(false);
    }
    
    /**
     * Commit transaction
     */
    public static function commit() {
        $conn = self::getConnection();
        $conn->commit();
        $conn->autocommit(true);
    }
    
    /**
     * Rollback transaction
     */
    public static function rollback() {
        $conn = self::getConnection();
        $conn->rollback();
        $conn->autocommit(true);
    }
    
    /**
     * Đóng kết nối database
     */
    public static function closeConnection() {
        if (self::$connection != null) {
            self::$connection->close();
            self::$connection = null;
        }
    }
}

// ============= HÀM WRAPPER ĐỂ TƯƠNG THÍCH NGƯỢC =============
// Giữ lại các hàm cũ để không phá vỡ code hiện tại

/**
 * Hàm execute cũ - wrapper cho DatabaseHelper::execute()
 */
function execute($sql, $params = []) {
    return DatabaseHelper::execute($sql, $params);
}

/**
 * Hàm executeResult cũ - wrapper cho DatabaseHelper::executeResult()
 */
function executeResult($sql, $params = []) {
    return DatabaseHelper::executeResult($sql, $params);
}

/**
 * Hàm executeSingleResult cũ - wrapper cho DatabaseHelper::executeSingleResult()
 */
function executeSingleResult($sql, $params = []) {
    return DatabaseHelper::executeSingleResult($sql, $params);
}

