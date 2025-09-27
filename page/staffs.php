<?php
require_once(__DIR__ . '/../includes/header.php');

$limit = 6;
$page = intval(getGet('page') ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Truy vấn tổng số chuyên gia
$totalSql = "SELECT COUNT(*) AS total FROM staff WHERE is_active = 1";
$totalResult = DatabaseHelper::executeSingleResult($totalSql);
$totalStaff = $totalResult['total'] ?? 0;
$totalPages = ceil($totalStaff / $limit);

// Truy vấn danh sách chuyên gia theo trang
$sql = "SELECT * FROM staff 
        WHERE is_active = 1 
        ORDER BY staff_id 
        LIMIT $limit OFFSET $offset";

$staff_list = DatabaseHelper::executeResult($sql);

?>

<!-- Main Content -->
<main class="main">
    <div class="main-content">
         <div class="container staff">

            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                <span>Chuyên gia</span>
            </div>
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

                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <a href="page/staffs.php?page=<?= $i ?>" class="<?= ($i == $page) ? 'active' : '' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>

                    <?php endif; ?>

                </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>
