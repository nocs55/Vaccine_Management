<?php
// Lấy danh sách banner từ database
$sql = "SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order";
$result = executeResult($sql);

?>

<div class="banner-container">
    <div class="banner">
        <?php foreach ($result as $banner): ?>
            <!-- <a href="<?= $banner['link']; ?>"> -->
                <img src="<?= $banner['image_url']; ?>" class="slide" alt="<?= $banner['title']; ?>" />
            <!-- </a> -->
        <?php endforeach; ?>
    </div>
    <button class="prev" onclick="changeSlide(-1)">❮</button>
    <button class="next" onclick="changeSlide(1)">❯</button>
</div>
<!-- <script src="assets/js/scripts.js"></script> -->