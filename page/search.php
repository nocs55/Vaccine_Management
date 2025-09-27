<?php
require_once(__DIR__ . '/../includes/header.php');

$keyword = getGET('keyword');
$where = "v.is_active = 1";

$limit = 9;
$page = intval(getGET('page'));
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$totalSql = "SELECT COUNT(*) AS total
             FROM vaccines v
             WHERE $where";
$totalResult = executeSingleResult($totalSql);
$totalVaccines = $totalResult['total'] ?? 0;
$totalPages = ceil($totalVaccines / $limit);

if (!empty($keyword)) {
  $escaped = addslashes($keyword);
  $where .= " AND (
    v.vaccine_name LIKE '%$escaped%' OR
    EXISTS (
      SELECT 1 FROM vaccine_types t
      WHERE t.type_id = v.type_id AND t.type_name LIKE '%$escaped%'
    )
  )";
}

$sql = "SELECT v.*, COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity
        FROM vaccines v
        LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id
        WHERE $where
        GROUP BY v.vaccine_id
        ORDER BY v.vaccine_name
        LIMIT $limit OFFSET $offset";
$vaccines = executeResult($sql);
?>

<main class="main">
    <div class="main-content">
        <div class="container contact">

            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                <span>Thông tin tìm kiếm</span>
            </div>

            <div class="title">
                <h1><?php if (!empty($keyword)): ?>
                    <p style="margin-bottom:16px;">Kết quả cho từ khóa "<strong><?= htmlspecialchars($keyword) ?></strong>"</p>
                    <?php endif; ?>
                </h1>
            </div>

            <div class="container category">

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
            
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="page/search.php?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>

                <script>
                    // Thêm hiệu ứng click cho card
                    document.querySelectorAll('.vaccine-card').forEach(card => {
                        card.addEventListener('click', function() {
                            const vaccineId = this.getAttribute('data-id');
                            const vaccineName = this.querySelector('.vaccine-name').textContent;
                          
                                window.location.href = 'page/vaccine_detail.php?id=' + vaccineId;
                            
                        });
                    });

            
                </script>
            </div>

        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>

