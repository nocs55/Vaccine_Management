<?php
require_once('../db/config.php');
require_once('../db/dbhelper.php');
require_once('../db/utility.php');
session_start();

// Lấy thống kê tổng quan
function getGeneralStats() {
    // Tổng số bệnh nhân
    $totalPatients = DatabaseHelper::executeSingleResult("SELECT COUNT(*) as total FROM patients");
    
    // Tổng số mũi tiêm
    $totalVaccinations = DatabaseHelper::executeSingleResult("SELECT COUNT(*) as total FROM vaccination_records");
    
    // Tổng doanh thu (từ bảng vaccination_records JOIN với vaccines)
    $totalRevenue = DatabaseHelper::executeSingleResult("
        SELECT SUM(v.price) as total_revenue 
        FROM vaccination_records vr 
        JOIN vaccines v ON vr.vaccine_id = v.vaccine_id
    ");
    
    // Số lượng vaccine khác nhau đã tiêm
    $uniqueVaccines = DatabaseHelper::executeSingleResult("
        SELECT COUNT(DISTINCT vaccine_id) as total 
        FROM vaccination_records
    ");
    
    return [
        'total_patients' => $totalPatients['total'] ?? 0,
        'total_vaccinations' => $totalVaccinations['total'] ?? 0,
        'total_revenue' => $totalRevenue['total_revenue'] ?? 0,
        'unique_vaccines' => $uniqueVaccines['total'] ?? 0
    ];
}

// Lấy thống kê theo tháng
function getMonthlyStats($year = null) {
    if (!$year) {
        $year = date('Y');
    }
    
    $sql = "
        SELECT 
            MONTH(vr.vaccination_date) as month,
            COUNT(*) as total_shots,
            COUNT(DISTINCT vr.patient_id) as unique_patients,
            SUM(v.price) as monthly_revenue
        FROM vaccination_records vr
        JOIN vaccines v ON vr.vaccine_id = v.vaccine_id
        WHERE YEAR(vr.vaccination_date) = ?
        GROUP BY MONTH(vr.vaccination_date)
        ORDER BY month
    ";
    
    return DatabaseHelper::executeResult($sql, [$year]);
}

// Lấy thống kê theo vaccine
function getVaccineStats() {
    $sql = "
        SELECT 
            v.vaccine_name,
            v.manufacturer,
            v.price,
            COUNT(vr.record_id) as total_shots,
            COUNT(DISTINCT vr.patient_id) as unique_patients,
            SUM(v.price) as total_revenue
        FROM vaccines v
        LEFT JOIN vaccination_records vr ON v.vaccine_id = vr.vaccine_id
        GROUP BY v.vaccine_id, v.vaccine_name, v.manufacturer, v.price
        ORDER BY total_shots DESC
    ";
    
    return DatabaseHelper::executeResult($sql);
}

// Lấy thống kê theo nhân viên
function getStaffStats() {
    $sql = "
        SELECT 
            s.full_name,
            s.position,
            COUNT(vr.record_id) as total_shots,
            COUNT(DISTINCT vr.patient_id) as unique_patients,
            SUM(v.price) as total_revenue
        FROM staff s
        LEFT JOIN vaccination_records vr ON s.staff_id = vr.staff_id
        LEFT JOIN vaccines v ON vr.vaccine_id = v.vaccine_id
        WHERE s.is_active = 1
        GROUP BY s.staff_id, s.full_name, s.position
        ORDER BY total_shots DESC
    ";
    
    return DatabaseHelper::executeResult($sql);
}

// Lấy thống kê theo ngày gần đây
function getRecentDailyStats($days = 30) {
    $sql = "
        SELECT 
            DATE(vr.vaccination_date) as date,
            COUNT(*) as total_shots,
            COUNT(DISTINCT vr.patient_id) as unique_patients,
            SUM(v.price) as daily_revenue
        FROM vaccination_records vr
        JOIN vaccines v ON vr.vaccine_id = v.vaccine_id
        WHERE vr.vaccination_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        GROUP BY DATE(vr.vaccination_date)
        ORDER BY date DESC
    ";
    
    return DatabaseHelper::executeResult($sql, [$days]);
}

// Xử lý request
$action = $_GET['action'] ?? 'overview';
$year = $_GET['year'] ?? date('Y');

$generalStats = getGeneralStats();
$monthlyStats = getMonthlyStats($year);
$vaccineStats = getVaccineStats();
$staffStats = getStaffStats();
$recentStats = getRecentDailyStats(30);

// Chuẩn bị dữ liệu cho biểu đồ
$monthlyData = [];
$monthlyLabels = [];
$monthlyRevenue = [];
$monthlyShots = [];

for ($i = 1; $i <= 12; $i++) {
    $monthlyLabels[] = "Tháng $i";
    $found = false;
    
    foreach ($monthlyStats as $stat) {
        if ($stat['month'] == $i) {
            $monthlyRevenue[] = (float)$stat['monthly_revenue'];
            $monthlyShots[] = (int)$stat['total_shots'];
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $monthlyRevenue[] = 0;
        $monthlyShots[] = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê doanh thu và tiêm chủng</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Content area với margin cho sidebar */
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

        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #3498db;
        }
        
        .stats-card-revenue {
            border-left-color: #e74c3c;
        }
        
        .stats-card-patients {
            border-left-color: #3498db;
        }
        
        .stats-card-shots {
            border-left-color: #27ae60;
        }
        
        .stats-card-vaccines {
            border-left-color: #f39c12;
        }
        
        .stats-card h6 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .stats-card h3 {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 0;
        }
        
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.3;
            color: #2c3e50;
        }
        
        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .chart-container h5 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .table-container h5 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        
        .year-selector {
            margin-bottom: 20px;
        }
        
        .year-selector select {
            width: 200px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            background: white;
        }

        .year-selector select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        /* Tabs styling */
        .nav-tabs {
            border-bottom: 2px solid #3498db;
            margin-bottom: 20px;
        }

        .nav-tabs .nav-item {
            margin-bottom: -2px;
        }

        .nav-tabs .nav-link {
            border: none;
            padding: 12px 20px;
            color: #7f8c8d;
            background: #f8f9fa;
            border-radius: 5px 5px 0 0;
            margin-right: 5px;
            transition: all 0.3s;
        }

        .nav-tabs .nav-link:hover {
            color: #2c3e50;
            background: #e9ecef;
        }

        .nav-tabs .nav-link.active {
            background: #3498db;
            color: white;
            border: none;
        }

        .tab-content {
            margin-top: 20px;
        }

        /* Table styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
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

        /* Grid layout */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .col-md-3 {
            flex: 0 0 25%;
            max-width: 25%;
            padding: 0 10px;
        }

        .col-md-6 {
            flex: 0 0 50%;
            max-width: 50%;
            padding: 0 10px;
        }

        .d-flex {
            display: flex;
        }

        .justify-content-between {
            justify-content: space-between;
        }

        .align-items-center {
            align-items: center;
        }

        .text-center {
            text-align: center;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-4 {
            margin-bottom: 30px;
        }

        .mt-4 {
            margin-top: 30px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        /* Responsive cho mobile */
        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 20px;
            }
            
            .col-md-3, .col-md-6 {
                flex: 0 0 100%;
                max-width: 100%;
            }

            .row {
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
        <h1 class="page-title">Thống kê doanh thu và tiêm chủng</h1>

        <!-- Thống kê tổng quan -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card stats-card-revenue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Tổng doanh thu</h6>
                            <h3 class="mb-0"><?= number_format($generalStats['total_revenue']) ?> VNĐ</h3>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card stats-card-patients">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Tổng bệnh nhân</h6>
                            <h3 class="mb-0"><?= number_format($generalStats['total_patients']) ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card stats-card-shots">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Tổng mũi tiêm</h6>
                            <h3 class="mb-0"><?= number_format($generalStats['total_vaccinations']) ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-syringe"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stats-card stats-card-vaccines">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6>Loại vaccine</h6>
                            <h3 class="mb-0"><?= number_format($generalStats['unique_vaccines']) ?></h3>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-vial"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chọn năm -->
        <div class="year-selector">
            <label for="year-select" style="margin-right: 10px; font-weight: bold; color: #2c3e50;">Chọn năm:</label>
            <select id="year-select" onchange="window.location.href='?year='+this.value">
                <?php for($i = 2020; $i <= date('Y'); $i++): ?>
                    <option value="<?= $i ?>" <?= ($i == $year) ? 'selected' : '' ?>>
                        Năm <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs" id="statsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="monthly-tab" data-bs-toggle="tab" data-bs-target="#monthly" type="button" role="tab" onclick="showTab('monthly')">
                    <i class="fas fa-calendar-alt" style="margin-right: 8px;"></i>Theo tháng
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="vaccines-tab" data-bs-toggle="tab" data-bs-target="#vaccines" type="button" role="tab" onclick="showTab('vaccines')">
                    <i class="fas fa-vial" style="margin-right: 8px;"></i>Theo vaccine
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="staff-tab" data-bs-toggle="tab" data-bs-target="#staff" type="button" role="tab" onclick="showTab('staff')">
                    <i class="fas fa-user-md" style="margin-right: 8px;"></i>Theo nhân viên
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="recent-tab" data-bs-toggle="tab" data-bs-target="#recent" type="button" role="tab" onclick="showTab('recent')">
                    <i class="fas fa-clock" style="margin-right: 8px;"></i>30 ngày gần đây
                </button>
            </li>
        </ul>

        <div class="tab-content" id="statsTabContent">
            <!-- Tab thống kê theo tháng -->
            <div class="tab-pane fade show active" id="monthly" role="tabpanel">
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-bar" style="margin-right: 8px;"></i>Doanh thu theo tháng năm <?= $year ?></h5>
                            <canvas id="monthlyRevenueChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-line" style="margin-right: 8px;"></i>Số mũi tiêm theo tháng năm <?= $year ?></h5>
                            <canvas id="monthlyShotsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <h5><i class="fas fa-table" style="margin-right: 8px;"></i>Chi tiết theo tháng</h5>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tháng</th>
                                    <th>Số mũi tiêm</th>
                                    <th>Số bệnh nhân</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($monthlyStats as $stat): ?>
                                <tr>
                                    <td>Tháng <?= $stat['month'] ?></td>
                                    <td><?= number_format($stat['total_shots']) ?></td>
                                    <td><?= number_format($stat['unique_patients']) ?></td>
                                    <td><?= number_format($stat['monthly_revenue']) ?> VNĐ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab thống kê theo vaccine -->
            <div class="tab-pane fade" id="vaccines" role="tabpanel" style="display: none;">
                <div class="table-container mt-4">
                    <h5><i class="fas fa-vial" style="margin-right: 8px;"></i>Thống kê theo loại vaccine</h5>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tên vaccine</th>
                                    <th>Hãng sản xuất</th>
                                    <th>Giá</th>
                                    <th>Số mũi tiêm</th>
                                    <th>Số bệnh nhân</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($vaccineStats as $stat): ?>
                                <tr>
                                    <td><?= htmlspecialchars($stat['vaccine_name']) ?></td>
                                    <td><?= htmlspecialchars($stat['manufacturer']) ?></td>
                                    <td><?= number_format($stat['price']) ?> VNĐ</td>
                                    <td><?= number_format($stat['total_shots']) ?></td>
                                    <td><?= number_format($stat['unique_patients']) ?></td>
                                    <td><?= number_format($stat['total_revenue']) ?> VNĐ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab thống kê theo nhân viên -->
            <div class="tab-pane fade" id="staff" role="tabpanel" style="display: none;">
                <div class="table-container mt-4">
                    <h5><i class="fas fa-user-md" style="margin-right: 8px;"></i>Thống kê theo nhân viên</h5>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Họ tên</th>
                                    <th>Chức vụ</th>
                                    <th>Số mũi tiêm</th>
                                    <th>Số bệnh nhân</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($staffStats as $stat): ?>
                                <tr>
                                    <td><?= htmlspecialchars($stat['full_name']) ?></td>
                                    <td><?= htmlspecialchars($stat['position']) ?></td>
                                    <td><?= number_format($stat['total_shots']) ?></td>
                                    <td><?= number_format($stat['unique_patients']) ?></td>
                                    <td><?= number_format($stat['total_revenue']) ?> VNĐ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab thống kê 30 ngày gần đây -->
            <div class="tab-pane fade" id="recent" role="tabpanel" style="display: none;">
                <div class="table-container mt-4">
                    <h5><i class="fas fa-clock" style="margin-right: 8px;"></i>Thống kê 30 ngày gần đây</h5>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Số mũi tiêm</th>
                                    <th>Số bệnh nhân</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentStats as $stat): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($stat['date'])) ?></td>
                                    <td><?= number_format($stat['total_shots']) ?></td>
                                    <td><?= number_format($stat['unique_patients']) ?></td>
                                    <td><?= number_format($stat['daily_revenue']) ?> VNĐ</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        function showTab(tabId) {
            // Hide all tabs
            const tabs = document.querySelectorAll('.tab-pane');
            tabs.forEach(tab => {
                tab.style.display = 'none';
                tab.classList.remove('show', 'active');
            });
            
            // Remove active class from all nav links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabId).style.display = 'block';
            document.getElementById(tabId).classList.add('show', 'active');
            
            // Add active class to clicked nav link
            document.getElementById(tabId + '-tab').classList.add('active');
        }

        // Biểu đồ doanh thu theo tháng
        const monthlyRevenueCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
        const monthlyRevenueChart = new Chart(monthlyRevenueCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlyLabels) ?>,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: <?= json_encode($monthlyRevenue) ?>,
                    backgroundColor: 'rgba(52, 152, 219, 0.8)',
                    borderColor: 'rgba(52, 152, 219, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' VNĐ';
                            }
                        }
                    }
                }
            }
        });

        // Biểu đồ số mũi tiêm theo tháng
        const monthlyShotsCtx = document.getElementById('monthlyShotsChart').getContext('2d');
        const monthlyShotsChart = new Chart(monthlyShotsCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthlyLabels) ?>,
                datasets: [{
                    label: 'Số mũi tiêm',
                    data: <?= json_encode($monthlyShots) ?>,
                    backgroundColor: 'rgba(39, 174, 96, 0.2)',
                    borderColor: 'rgba(39, 174, 96, 1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>