<?php
require_once(__DIR__ . '/../includes/header.php');

$sql = "SELECT * FROM about_page";
$about = executeSingleResult($sql);
?>


<main class="main">
    <div class="main-content">
        <div class="container introduce">

            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                <span>Giới thiệu</span>
            </div>

            <div class="introduce-content">
                <?= $about['content'] ?>
            </div>

        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>

