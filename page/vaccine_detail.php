<?php
require_once(__DIR__ . '/../includes/header.php');
// require_once(BASE_PATH . 'includes/banner.php');

$vaccine_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Truy vấn vaccine & tổng số liều còn lại
$sql = "SELECT v.*, 
        COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity 
        FROM vaccines v 
        LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id 
        WHERE v.vaccine_id = ? 
        GROUP BY v.vaccine_id";

$vaccine = DatabaseHelper::executeSingleResult($sql, [$vaccine_id]);

if (!$vaccine) {
    echo "<p>Không tìm thấy thông tin vaccine.</p>";
    exit;
}

?>
    <!-- main content -->
    <main class="main">
        <div class="main-content">

            

            <!-- Chi tiết vaccine -->
            <div class="container category">
                
                <div class = "breadcrumb"> 
                    <a href="page">Trang chủ</a> &#8811; 
                    <a href="page/vaccine.php">Vaccine </a> &#8811; 
                    <span><?php echo htmlspecialchars($vaccine['vaccine_name']); ?></span>
                </div>
        
                <div class="title title-detail">
                    <h1><?php echo htmlspecialchars($vaccine['vaccine_name']); ?></h1>
                    <div class="manufacturer">Hãng sản xuất: <?php echo htmlspecialchars($vaccine['manufacturer']); ?></div>
                </div>

                <div class="content-detail">
                    <!-- Thông tin vaccine -->
                    <div class="info-card">
                        <h2>Thông tin vaccine</h2>
                        <div class="info-content">
                            <?php if ($vaccine['image']): ?>
                                <img src="<?php echo htmlspecialchars($vaccine['image']); ?>" alt="Vaccine Image" class="vaccine-image-detail">
                            <?php endif; ?>
                            
                            <p class="strong">Mô tả:</p>
                            <p><?php echo nl2br(htmlspecialchars($vaccine['description'])); ?></p>
                            
                            <p class="strong">Đường tiêm: </p> 
                            <p> <?php echo htmlspecialchars($vaccine['injection_site']); ?></p>

                            <p class="strong">Chống chỉ định:</p>
                            <p><?php echo nl2br(htmlspecialchars($vaccine['contraindications'])); ?></p>
                            
                            <div class="price">
                                Giá: <?php echo number_format($vaccine['price'], 0, ',', '.'); ?> VNĐ
                            </div>
                            
                            <div class="status-badge 
                                <?php 
                                    if ($vaccine['total_quantity'] == 0) {
                                        echo 'out-of-stock';
                                    } elseif ($vaccine['total_quantity'] <= 10) {
                                        echo 'low-stock';
                                    } else {
                                        echo 'in-stock';
                                    }
                                ?>">
                                <?php 
                                    if ($vaccine['total_quantity'] == 0) {
                                        echo 'Hết hàng';
                                    } elseif ($vaccine['total_quantity'] <= 10) {
                                        echo 'Sắp hết';
                                    } else {
                                        echo 'Còn hàng';
                                    }
                                ?>
                                <?php if ($vaccine['total_quantity'] > 0): ?>
                                    (Còn lại: <?php echo $vaccine['total_quantity']; ?> liều)
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Thận trọng khi sử dụng -->
                    <div class="info-card">
                        <h2>Thận trọng khi sử dụng</h2>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($vaccine['precautions'])); ?>
                        </div>
                    </div>

                    <!-- Tương tác thuốc -->
                    <div class="info-card">
                        <h2>Tương tác thuốc</h2>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($vaccine['drug_interactions'])); ?>
                        </div>
                    </div>

                    <!-- Đối tượng chỉ định -->
                    <div class="info-card">
                        <h2>Đối tượng chỉ định</h2>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($vaccine['target_groups'])); ?>
                        </div>
                    </div>

                    <!-- Phác đồ, lịch tiêm -->
                    <div class="info-card">
                        <h2>Phác đồ, lịch tiêm</h2>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($vaccine['regimen'])); ?>
                        </div>
                    </div>

                    <!-- Tác dụng phụ -->
                    <div class="info-card">
                        <h2>Tác dụng phụ</h2>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($vaccine['side_effects'])); ?>
                        </div>
                    </div>

                    <!-- Bảo quản -->
                    <div class="info-card full-width">
                        <h2>Điều kiện bảo quản</h2>
                        <div class="info-content">
                            <p><strong>Nhiệt độ bảo quản:</strong> <?php echo htmlspecialchars($vaccine['storage_temperature']); ?></p>
                            <div class="highlight">
                                <strong>Lưu ý:</strong> Vaccine cần được bảo quản đúng nhiệt độ để đảm bảo hiệu quả. 
                                Không sử dụng vaccine đã bị đông lạnh hoặc để ở nhiệt độ cao.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Đặt lịch tiêm -->
                <div class="appointment-section">
                    <h2>Đặt lịch tiêm ngay</h2>
                    <p>Để được tư vấn và đặt lịch tiêm vaccine trực tiếp, vui lòng liên hệ với chúng tôi</p>
                    <button class="appointment-btn" onclick="bookAppointment()">
                        📅 Đặt lịch tiêm
                    </button>
                </div>
              

               

                
        
            </div>
    
        </div>

        <script>
            function bookAppointment() {
                const vaccineId = <?php echo $vaccine_id; ?>;
                const vaccineName = "<?php echo htmlspecialchars($vaccine['vaccine_name']); ?>";
                const isAvailable = <?php echo ($vaccine['total_quantity'] > 0) ? 'true' : 'false'; ?>;
                if (!isAvailable) {
                    alert('Rất tiếc, vaccine này hiện đang hết hàng. Vui lòng chọn vaccine khác hoặc liên hệ để được tư vấn.');
                    return;
                }
                
        
                window.location.href = `page/book_appointment.php?vaccine_id=${vaccineId}&vaccine_name=${encodeURIComponent(vaccineName)}`;
            }
        </script>

    </main>

    <?php
        require_once(BASE_PATH . 'includes/footer.php');

    ?>

