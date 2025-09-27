<?php
require_once(__DIR__ . '/../includes/header.php');

// Lấy ID tin tức từ URL
$news_id = getGET('id');


// Lấy chi tiết tin tức
$sql = "SELECT * FROM news WHERE news_id = ? AND status = 'active'";
$newsDetail = executeSingleResult($sql, [$news_id]);


// Lấy tin tức liên quan (3 tin mới nhất, loại trừ tin hiện tại)
$sql_related = "SELECT * FROM news WHERE news_id != ? AND status = 'active' ORDER BY created_at DESC LIMIT 3";
$relatedNews = executeResult($sql_related, [$news_id]);

// Hàm format ngày tháng
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

// Hàm cắt ngắn nội dung
function truncateContent($content, $limit = 100) {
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
            
            <div class="breadcrumb">
                <a href="page">Trang chủ </a> &#8811;
                <a href="page/news.php">Tin tức </a> &#8811;
                <span><?php echo htmlspecialchars($newsDetail['title']); ?></span>
            </div>
            
            <div class="news-page">
                
                <div class="title source-news-detail">
                    <h1><?= htmlspecialchars($newsDetail['title']) ?></h1>
                    <p>🕒 <?= formatDate($newsDetail['created_at']) ?></p>
                    <p>✍️ Tác giả: <?= htmlspecialchars($newsDetail['author']) ?> | 📰 Nguồn: <?= htmlspecialchars($newsDetail['source']) ?></p>
                </div>

                <div class="news-detail">
                    
                    <div class="news-detail-content">
                        <div class="news-image">
                            <?php 
                            $imagePath = $newsDetail['image'];
                            if ($imagePath): ?>
                                <img src="<?php echo htmlspecialchars($imagePath); ?>" 
                                     alt="<?php echo htmlspecialchars($newsDetail['title']); ?>">
                            <?php else: ?>
                                <img src="assets/images/news/default.jpg" alt="<?php echo htmlspecialchars($newsDetail['title']); ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="news-meta">
                            <?php if ($newsDetail['updated_at'] != $newsDetail['created_at']): ?>
                                <p> Cập nhật: <?php echo formatDate($newsDetail['updated_at']); ?></p>
                            <?php endif; ?>  
                        </div>
                        
                        <div class="news-detail-body">
                            <?php echo $newsDetail['content']; ?>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($relatedNews)): ?>
                <div class="related-news">
                    <h2>Tin tức liên quan</h2>
                    <div class="news-grid">
                        <?php foreach ($relatedNews as $related): ?>
                            <div class="news-card">
                                <a href="page/news_detail.php?id=<?php echo $related['news_id']; ?>" class="news-link">
                                    <?php 
                                    $relatedImagePath = $related['image'];
                                    ?>
                                    <img src="<?= !empty($relatedImagePath) ? htmlspecialchars($relatedImagePath) : 'assets/images/default.jpg' ?>" 
                                         class="news-thumb" alt="<?= htmlspecialchars($related['title']) ?>">
                                    <div class="news-body">
                                        <h3 class="news-title"><?= htmlspecialchars($related['title']) ?></h3>
                                        <p class="news-date">🕒 <?= date('d/m/Y', strtotime($related['created_at'])) ?></p>
                                        <p class="news-preview"><?= truncateContent($related['content']) ?></p>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>