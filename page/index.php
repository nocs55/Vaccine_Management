<?php
require_once(__DIR__ . '/../includes/header.php');
require_once(BASE_PATH . 'includes/banner.php');
// Lấy danh sách vaccine

$sql = "SELECT v.*, 
        COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity 
        FROM vaccines v
        LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id
        WHERE v.is_active = 1
        GROUP BY v.vaccine_id
        ORDER BY v.created_at DESC
        LIMIT 8";
$vaccines = executeResult($sql);

$staff_list = DatabaseHelper::executeResult("SELECT * FROM staff WHERE is_active = 1 ORDER BY staff_id LIMIT 6");

$sql = "SELECT c.message, c.rating, c.submitted_at, u.username 
        FROM contact c 
        JOIN users u ON c.user_id = u.user_id 
        ORDER BY c.submitted_at DESC";
$reviews = executeResult($sql);
?>

    <!-- main content -->
    <main class="main">
        <div class="main-content">

            <!-- Giới thiệu -->
             <section class="container highlights-section">
                <div class="title section-title">
                    <h1>TRUNG TÂM TIÊM CHỦNG VACPLUS VN</h1>
                    <p>Cam kết mang đến dịch vụ tiêm chủng chất lượng cao và an toàn nhất</p>
                </div>

                <div class="highlights-grid">
                    <!-- Card 1 -->
                    <div class="highlight-card">
                        <div class="card-icon">👨‍⚕️</div>
                        <h2 class="card-title">Tại sao nên chọn chúng tôi?</h2>
                        <p class="card-description">
                            Đội ngũ chuyên gia hàng đầu với kinh nghiệm lâu năm trong lĩnh vực tiêm chủng
                        </p>
                        <ul class="features-list">
                            <li>Bác sĩ chuyên khoa giàu kinh nghiệm</li>
                            <li>Vắc xin chính hãng từ các hãng uy tín</li>
                            <li>Quy trình tiêm chủng an toàn</li>
                            <li>Trang thiết bị y tế hiện đại</li>
                        </ul>
                    </div>

                    <!-- Card 2: Cam kết chất lượng -->
                    <div class="highlight-card">
                        <div class="card-icon">🏆</div>
                        <h2 class="card-title">Cam kết chất lượng</h2>
                        <p class="card-description">
                            Được cấp phép hoạt động và đạt các chứng nhận chất lượng quốc tế
                        </p>
                        <ul class="features-list">
                            <li>Giấy phép hoạt động của Bộ Y Tế</li>
                            <li>Chứng nhận ISO 9001:2015</li>
                            <li>Thành viên Hiệp hội Y tế Việt Nam</li>
                            <li>Đạt chuẩn GMP trong bảo quản vắc xin</li>
                        </ul>
                    </div>

                    <!-- Card 3: Ưu điểm vượt trội -->
                    <div class="highlight-card">
                        <div class="card-icon">⭐</div>
                        <h2 class="card-title">Ưu điểm vượt trội</h2>
                        <p class="card-description">
                            Trải nghiệm tiêm chủng thoải mái, nhanh chóng và hiệu quả
                        </p>
                        <ul class="features-list">
                            <li>Kỹ thuật tiêm không đau</li>
                            <li>Đặt lịch online, không chờ đợi</li>
                            <li>Theo dõi sức khỏe sau tiêm 24/7</li>
                            <li>Tư vấn miễn phí trước và sau tiêm</li>
                        </ul>
                    </div>
                </div>
            </section>

       
            <div class="container vac-staff-rev">
              
                <!-- Danh mục vaccine -->
                <div class ="category">
                    <div class="title category-title">
                        <h1>Danh Mục Vắc Xin</h1>
                        <a href="page/vaccine.php" class="view-all">Xem tất cả</a>
                    </div>
    
                    <div class="vaccine-grid">
                        <?php if(!empty($vaccines)): ?>
                            <?php foreach($vaccines as $vaccine): ?>
                                <?php
                                    $image_url = htmlspecialchars($vaccine['image']);
                                    $image_path = BASE_PATH . $vaccine['image']; // BASE_PATH là đường dẫn vật lý
                                ?>
                            <div class="vaccine-card" data-id="<?= $vaccine['vaccine_id'] ?>">
                                <div class="vaccine-image">
                                    <?php if(!empty($vaccine['image']) && file_exists($image_path)): ?>
                                        <img src="<?= $image_url ?>" alt="<?= htmlspecialchars($vaccine['vaccine_name']) ?>">
                                    <?php else: ?>
                                        <div class="no-image">Hình ảnh vaccine</div>
                                    <?php endif; ?>
                                </div>
                                
                                <h3 class="vaccine-name"><?= htmlspecialchars($vaccine['vaccine_name']) ?></h3>
                                <p class="vaccine-manufacturer">(<?= htmlspecialchars($vaccine['manufacturer']) ?>)</p>
                                
                                <?php if(!empty($vaccine['price']) && $vaccine['price'] > 0): ?>
                                    <div class="vaccine-price"><?= number_format($vaccine['price'], 0, ',', '.') ?>đ</div>
                                <?php else: ?>
                                    <div class="vaccine-price">Liên hệ để biết giá</div>
                                <?php endif; ?>
                                
                                <span class="vaccine-status 
                                    <?php 
                                        if ($vaccine['total_quantity'] == 0) {
                                            echo 'status-out';
                                        } elseif ($vaccine['total_quantity'] <= 10) {
                                            echo 'status-low';
                                        } else {
                                            echo 'status-available';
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
                                </span>
                             
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="grid-column: 1/-1; text-align: center; color: #666; padding: 50px;">
                                <p>Hiện tại chưa có vaccine nào trong hệ thống.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                  

                <!-- Đội ngũ chuyên gia -->
           
                <div class="staff">
                    
                    <div class="title staff-title">
                        <h1>Đội Ngũ Chuyên Gia</h1>
                        <p>Gặp gỡ các chuyên gia y tế hàng đầu của chúng tôi</p>
                    </div>


                    <?php if (empty($staff_list)): ?>
                        <div class="empty-state">
                            <h3>Chưa có thông tin chuyên gia</h3>
                            <p>Vui lòng thêm dữ liệu vào cơ sở dữ liệu</p>
                        </div>
                    <?php else: ?>
                        <div class="experts-grid">
                            <?php foreach ($staff_list as $index => $staff): ?>

                                
                                <div class="expert-card" staff-id="<?= $staff['staff_id'] ?>">
                                    <div class="avatar">
                                        <?php if(!empty($staff['img']) && file_exists(BASE_PATH . $staff['img'])): ?>
                                            <img class="expert-image" src="<?= htmlspecialchars($staff['img']) ?>" alt="<?= htmlspecialchars($staff['full_name']) ?>">
                                        <?php else: ?>
                                            <div class="no-image">Hình ảnh</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="expert-info">
                                        <h3 class="expert-name"><?php echo htmlspecialchars($staff['full_name']); ?></h3>
                                        <p class="expert-title"><?php echo htmlspecialchars($staff['position']); ?></p>
                                        <p class="expert-department">Mã NV: <?php echo htmlspecialchars($staff['employee_code']); ?></p>
                                        
                                        <div class="expert-meta">
                                            
                                            
                                            <?php if (!empty($staff['qualification'])): ?>
                                                <div class="meta-item">
                                                    <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z"/>
                                                    </svg>
                                                    <?php echo htmlspecialchars($staff['qualification']); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($staff['hire_date'])): ?>
                                                <div class="meta-item">
                                                    <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                                    </svg>
                                                    <?php echo date('d/m/Y', strtotime($staff['hire_date'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="expert-actions">
                                            <?php if (!empty($staff['phone'])): ?>
                                                <a href="tel:<?php echo htmlspecialchars($staff['phone']); ?>" class="btn btn-primary">
                                                    <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"/>
                                                    </svg>
                                                    Gọi điện
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($staff['email'])): ?>
                                                <a href="mailto:<?php echo htmlspecialchars($staff['email']); ?>" class="btn btn-secondary">
                                                    <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                                    </svg>
                                                    Email
                                                </a>
                                            <?php else: ?>
                                                <a href="page/" class="btn btn-secondary">
                                                    <svg class="icon" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                                    </svg>
                                                    Chi tiết
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="see-more"><a href="page/staffs.php" class="view-all">Xem thêm</a></div>

                        
                    <?php endif; ?>

                </div>

                <!-- Các dịch vụ -->

                <!-- Đánh giá -->
                <div class="review">
                    <div class="title review-title">
                        <h1>Đánh Giá Từ Khách Hàng</h1>
                        <p>Chúng tôi luôn nỗ lực để mang đến trải nghiệm tốt nhất</p>
                        <p> Dưới đây là những phản hồi chân thực từ khách hàng đã sử dụng dịch vụ.</p>
                    </div>
                    <?php if (empty($reviews)): ?>
                        <div class="empty-state">
                            <h3>Chưa có đánh giá nào</h3>
                            <p>Hãy là người đầu tiên gửi phản hồi!</p>
                        </div>
                    <?php else: ?>
                        <div class="review-carousel" id="reviewSlider">
                            <?php foreach ($reviews as $item): ?>
                                <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar">👤</div>
                                    <div class="review-info">
                                    <span class="review-name"><?= htmlspecialchars($item['username']) ?></span>
                                    <span class="review-date"><?= date('d/m/Y', strtotime($item['submitted_at'])) ?></span>
                                    </div>
                                </div>

                                <div class="review-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?= $i <= $item['rating'] ? '⭐' : '☆' ?>
                                    <?php endfor; ?>
                                </div>

                                <p class="review-message">“<?= htmlspecialchars($item['message']) ?>”</p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
        
            </div>
    
        </div>

    </main>

    <script>
        let scrollPos = 0;
        const slider = document.querySelector('.review-carousel');
        const cardWidth = 320 + 24; // chiều rộng mỗi card + khoảng cách

        function autoScroll() {
        scrollPos += cardWidth;
        if (scrollPos >= slider.scrollWidth - slider.clientWidth) {
            scrollPos = 0;
        }
        slider.scrollTo({
            left: scrollPos,
            behavior: 'smooth'
        });
        }

        setInterval(autoScroll, 4000); // cuộn mỗi 4 giây
    </script>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>
