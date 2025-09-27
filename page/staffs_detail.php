<?php
require_once(__DIR__ . '/../includes/header.php');

$staff_id = intval($_GET['id'] ?? 0);
$staff = null;

if ($staff_id > 0) {
    $sql = "SELECT * FROM staff WHERE staff_id = ?";
    $staff = executeSingleResult($sql, [$staff_id]);
}

?>

<!-- Main Content -->
<main class="main">
    <div class="main-content">
        <div class="container staff-detail">

            <div class="breadcrumb"> 
                <a href="page">Trang chủ</a>  &#8811; 
                <a href="page/staffs.php">Chuyên gia</a>  &#8811; 
                <span><?= htmlspecialchars($staff['full_name']) ?></span> 
            </div>


            <div class="staff-detail-card">
                <div class="staff-image">
                    <img src="<?= htmlspecialchars($staff['img'] ?? 'default.png') ?>" alt="<?= htmlspecialchars($staff['full_name']) ?>" />
                </div>
                <div class="staff-info">
                    <h2><?= htmlspecialchars($staff['full_name']) ?></h2>
                    <p><strong>Chức vụ:</strong> <?= htmlspecialchars($staff['position']) ?></p>
                    <p><strong>Mã nhân viên:</strong> <?= htmlspecialchars($staff['employee_code']) ?></p>
                    <p><strong>Trình độ:</strong> <?= htmlspecialchars($staff['qualification']) ?></p>
                    <p><strong>Ngày công tác:</strong> <?= date('d/m/Y', strtotime($staff['hire_date'])) ?></p>
                    <p><strong>Email liên hệ:</strong> <?= htmlspecialchars($staff['email']) ?> </p>
                    <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($staff['phone']) ?></p>
                </div>
            </div>

            <div class="staff-bio-section">
                <h2><i class="fa-solid fa-user-doctor"></i> Giới thiệu</h2>
                <p><?= nl2br(htmlspecialchars($staff['introduce'] ?? '')) ?></p>

                <h2>🎓 Kinh nghiệm chuyên môn</h2>
                <p><?= nl2br(htmlspecialchars($staff['experience'] ?? '')) ?></p>
            </div>

            <a href="page" class="btn btn-back"><span>&#10554;</span>Trang chủ</a>
        </div>
    </div>
</main>

<?php require_once(__DIR__ . '/../includes/footer.php'); ?>
