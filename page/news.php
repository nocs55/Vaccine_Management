<?php
require_once(__DIR__ . '/../includes/header.php');

// phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

// Truy vấn bài viết
$sql = "SELECT news_id, title, image, created_at, content
        FROM news
        WHERE status = 'active'
        ORDER BY created_at DESC
        LIMIT $limit OFFSET $offset";
        
$news_list = DatabaseHelper::executeResult($sql);

// Đếm tổng bài viết
$total_result = DatabaseHelper::executeResult("SELECT COUNT(*) AS total FROM news WHERE status = 'active'");
$total = $total_result[0]['total'];
$total_pages = ceil($total / $limit);

// Hàm cắt ngắn nội dung
function truncateContent($content, $limit = 135) {
    $content = strip_tags($content);
    if (strlen($content) > $limit) {
        return substr($content, 0, $limit) . '...';
    }
    return $content;
}
?>

<main class="main">
    <div id="toast-container"></div>
    <div class="main-content">
        <div class="container news">

            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                <span>Tin tức</span>
            </div>

            <div class="news-page">
                <div class="title">
                  <h1>Tin tức mới nhất</h1>
                  <p>Thông tin quan trọng về lịch tiêm chủng và các chương trình y tế</p>
                </div>
                <div class="news-grid">
                    <?php foreach ($news_list as $index => $item): ?>
                      
                      <?php
                        $rawContent = strip_tags($item['content']);
                        $previewText = mb_substr($rawContent, 0, 200) . '...';
                      ?>
                     
                      <div class="news-card">
                        <a href="page/news_detail.php?id=<?= $item['news_id'] ?>" class="news-link">
                          <img src="<?= !empty($item['image']) ? $item['image'] : 'assets/images/default.jpg' ?>" class="news-thumb" alt="<?= htmlspecialchars($item['title']) ?>">
                          <div class="news-body">
                            <h3 class="news-title"><?= htmlspecialchars($item['title']) ?></h3>
                            <p class="news-date">🕒 <?= date('d/m/Y', strtotime($item['created_at'])) ?></p>
                            <p class="news-preview"><?= truncateContent($item['content']) ?></p>

                          </div>
                        </a>
                      </div>
                    <?php endforeach; ?>
                </div>

                <!-- Phân trang -->
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="page/news.php?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>
