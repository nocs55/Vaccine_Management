<?php
require_once(__DIR__ . '/../includes/header.php');

$limit = 12;
$page = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$totalSql = "SELECT COUNT(DISTINCT v.vaccine_id) AS total
             FROM vaccines v
             LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id
             WHERE v.is_active = 1";
$totalResult = executeSingleResult($totalSql);
$totalVaccines = $totalResult['total'] ?? 0;
$totalPages = ceil($totalVaccines / $limit);

// Lọc
$type_id = intval(getGET('type_id'));
$age_group = getGET('age_group');
$sort = getGET('sort');

$where = "v.is_active = 1";
// theo loại
if ($type_id > 0) {
  $where .= " AND v.type_id = $type_id";
}
// Theo độ tuổi
function inferAgeCodes($description) {
  $text = strtolower($description);
  $codes = [];

  if (strpos($text, 'trẻ sơ sinh') !== false || strpos($text, '6 tuần') !== false || strpos($text, '0-1') !== false) {
    $codes[] = '0-1';
  }
  if (strpos($text, 'mẫu giáo') !== false || strpos($text, '2-5') !== false || strpos($text, '2 tuổi') !== false) {
    $codes[] = '2-5';
  }
  if (strpos($text, 'học sinh') !== false || strpos($text, '6 tuổi') !== false) {
    $codes[] = '6-18';
  }
  if (strpos($text, 'người lớn') !== false || strpos($text, '18 tuổi') !== false || strpos($text, 'thành niên') !== false || strpos($text, 'không giới hạn tuổi') !== false) {
    $codes[] = '18+';
  }

  return implode(',', array_unique($codes));
} 

if ($age_group != '') {
  $where .= " AND FIND_IN_SET('$age_group', v.age_codes)";
}

// Theo tên
$orderBy = "ORDER BY v.vaccine_name";
if ($sort === 'desc') {
  $orderBy = "ORDER BY v.vaccine_name DESC";
}
// Lấy danh sách vaccine
$sql = "SELECT v.*, COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity
        FROM vaccines v
        LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id
        WHERE $where
        GROUP BY v.vaccine_id
        $orderBy
        LIMIT $limit OFFSET $offset";


$vaccines = executeResult($sql);


?>

    <!-- main content -->
    <main class="main">
        <div class="main-content">

            

            <!-- Danh mục vaccine -->
            <div class="container category">

                <div class = "breadcrumb"> 
                    <a href="page">Trang chủ </a> &#8811; 
                        <span>Vaccine</span>
                </div>

                <!-- Lọc loại vaccine -->
                <h1 class ="filter"><i class="fa-solid fa-filter"></i>Bộ lọc</h1>

                <form method="GET" action="page/vaccine.php" class="vaccine-filter">
                    <select name="type_id">
                        <option value="">-- Loại vaccine --</option>
                        <?php $typeList = executeResult("SELECT * FROM vaccine_types"); ?>
                        <?php foreach ($typeList as $type): ?>
                        <option value="<?= $type['type_id'] ?>" <?= $type['type_id'] == ($_GET['type_id'] ?? '') ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type['type_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Lọc độ tuổi -->

                    <select name="age_group">
                        <option value="">-- Độ tuổi --</option>
                        <option value="0-1" <?= getGET('age_group') === '0-1' ? 'selected' : '' ?>>Trẻ sơ sinh (0–1)</option>
                        <option value="2-5" <?= getGET('age_group') === '2-5' ? 'selected' : '' ?>>Mẫu giáo (2–5)</option>
                        <option value="6-18" <?= getGET('age_group') === '6-18' ? 'selected' : '' ?>>Học sinh (6–18)</option>
                        <option value="18+" <?= getGET('age_group') === '18+' ? 'selected' : '' ?>>Người lớn (18+)</option>
                    </select>

                    <!-- Lọc theo tên A–Z -->
                    <select name="sort">
                        <option value="">-- Sắp xếp --</option>
                        <option value="asc" <?= ($_GET['sort'] ?? '') == 'asc' ? 'selected' : '' ?>>Tên A–Z</option>
                        <option value="desc" <?= ($_GET['sort'] ?? '') == 'desc' ? 'selected' : '' ?>>Tên Z–A</option>
                    </select>

                    <button type="submit">Lọc</button>
                    </form>
                    
                    
                <!-- Tiêu đề-->
                <div class="title category-title">
                    <h1>Danh Mục Vắc Xin</h1>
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
            
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="page/vaccine.php?page=<?= $i ?>&type_id=<?= $type_id ?>&age_group=<?= $age_group ?>&sort=<?= $sort ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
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


    </main>

    <?php
        require_once(BASE_PATH . 'includes/footer.php');

    ?>




