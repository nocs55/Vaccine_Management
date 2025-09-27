<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/signin.php');
    exit;
}
// Lấy thống kê từ database
try {
    // Đếm số người dùng
    $userCount = executeSingleResult("SELECT COUNT(*) as count FROM users");
    $totalUsers = $userCount['count'] ?? 0;
    
    // Đếm số bệnh nhân
    $patientCount = executeSingleResult("SELECT COUNT(*) as count FROM patients");
    $totalPatients = $patientCount['count'] ?? 0;
    
    // Đếm số vaccine
    $vaccineCount = executeSingleResult("SELECT COUNT(*) as count FROM vaccines");
    $totalVaccines = $vaccineCount['count'] ?? 0;
    
    // Đếm số lịch hẹn
    $appointmentCount = executeSingleResult("SELECT COUNT(*) as count FROM appointments");
    $totalAppointments = $appointmentCount['count'] ?? 0;
    
    // Đếm lịch hẹn hôm nay
    $todayAppointments = executeSingleResult("SELECT COUNT(*) as count FROM appointments WHERE DATE(appointment_date) = CURDATE()");
    $totalTodayAppointments = $todayAppointments['count'] ?? 0;
    
    // Đếm lịch hẹn chờ xác nhận
    $pendingAppointments = executeSingleResult("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
    $totalPendingAppointments = $pendingAppointments['count'] ?? 0;
    
} catch (Exception $e) {
    // Nếu có lỗi, set giá trị mặc định
    $totalUsers = 0;
    $totalPatients = 0;
    $totalVaccines = 0;
    $totalAppointments = 0;
    $totalTodayAppointments = 0;
    $totalPendingAppointments = 0;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Quản Trị Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-title {
            font-size: 32px;
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.users {
            border-top: 4px solid #3498db;
        }
        .stat-card.patients {
            border-top: 4px solid #e74c3c;
        }
        .stat-card.vaccines {
            border-top: 4px solid #2ecc71;
        }
        .stat-card.appointments {
            border-top: 4px solid #f39c12;
        }
        .stat-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .stat-card.users .stat-icon {
            color: #3498db;
        }
        .stat-card.patients .stat-icon {
            color: #e74c3c;
        }
        .stat-card.vaccines .stat-icon {
            color: #2ecc71;
        }
        .stat-card.appointments .stat-icon {
            color: #f39c12;
        }
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .stat-label {
            font-size: 16px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        .quick-stat {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .quick-stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        .quick-stat-label {
            font-size: 14px;
            color: #7f8c8d;
            margin-top: 5px;
        }
        .section-title {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 20px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .welcome-message {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .welcome-message h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .welcome-message p {
            font-size: 16px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
<header>
    <h1>Quản Lý Tiêm Chủng</h1>
</header>
<?php require_once('sidebar.php'); ?>
<div class="content">
    <div class="welcome-message">
        <h2>Chào mừng đến với hệ thống quản lý của Nhóm 2</h2>
        <p>Tổng quan về hệ thống quản lý tiêm chủng</p>
    </div>

    <h2 class="section-title">Thống Kê Tổng Quan</h2>
    <div class="stats-grid">
        <div class="stat-card users">
            <div class="stat-icon">👥</div>
            <div class="stat-number"><?php echo number_format($totalUsers); ?></div>
            <div class="stat-label">Người Dùng</div>
        </div>
        
        <div class="stat-card patients">
            <div class="stat-icon">🏥</div>
            <div class="stat-number"><?php echo number_format($totalPatients); ?></div>
            <div class="stat-label">Bệnh Nhân</div>
        </div>
        
        <div class="stat-card vaccines">
            <div class="stat-icon">💉</div>
            <div class="stat-number"><?php echo number_format($totalVaccines); ?></div>
            <div class="stat-label">Loại Vaccine</div>
        </div>
        
        <div class="stat-card appointments">
            <div class="stat-icon">📅</div>
            <div class="stat-number"><?php echo number_format($totalAppointments); ?></div>
            <div class="stat-label">Lịch Hẹn</div>
        </div>
    </div>

    <h2 class="section-title">Thống Kê Chi Tiết</h2>
    <div class="quick-stats">
        <div class="quick-stat">
            <div class="quick-stat-number"><?php echo number_format($totalTodayAppointments); ?></div>
            <div class="quick-stat-label">Lịch Hẹn Hôm Nay</div>
        </div>
        
        <div class="quick-stat">
            <div class="quick-stat-number"><?php echo number_format($totalPendingAppointments); ?></div>
            <div class="quick-stat-label">Chờ Xác Nhận</div>
        </div>
        
        <div class="quick-stat">
            <div class="quick-stat-number"><?php echo date('d/m/Y'); ?></div>
            <div class="quick-stat-label">Ngày Hôm Nay</div>
        </div>
        
        <div class="quick-stat">
            <div class="quick-stat-number"><?php echo date('H:i'); ?></div>
            <div class="quick-stat-label">Thời Gian Hiện Tại</div>
        </div>
    </div>
</div>
</body>
</html>