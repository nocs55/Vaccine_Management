
<?php
require_once(__DIR__ . '/../includes/header.php');

// Kiểm tra đăng nhập
if (!isset($_SESSION['logged_in'])) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

// Lấy thông tin user từ database
$user_id = $_SESSION['user_id'];
$user = executeResult("SELECT * FROM users WHERE user_id = $user_id")[0];

// Xử lý update profile
if ($_POST) {
    $username = $_POST['username'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $birthday = $_POST['birthday'];
    $gender = $_POST['gender'];
    $address = $_POST['address'];
    
    executeResult("UPDATE users SET username='$username', phone='$phone', email='$email', birthday='$birthday', gender='$gender', address='$address' WHERE user_id=$user_id");
    $success = "Cập nhật thông tin thành công!";
    $user = executeResult("SELECT * FROM users WHERE user_id = $user_id")[0]; // Refresh data
}
?>

<main class="main">
  <div class="main-content">
    <div class="container profile-page">
        <div class="breadcrumb">
            <a href="page">Trang chủ</a> &#8811;
            <span>Thông tin cá nhân</span>
        </div>

        <div class="title">
            <h1>Hồ sơ cá nhân</h1>
            <p>Chào mừng, <?= htmlspecialchars($user['username']) ?>!</p>
        </div>

        <div class="profile-container">

            <div class="profile-body">
            <?php if (isset($success)): ?>
                <div class="success-msg"><?= $success ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                <label>Tên đăng nhập</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>

                <div class="form-row">
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                </div>
                </div>

                <div class="form-row">
                <div class="form-group">
                    <label>Ngày sinh</label>
                    <input type="date" name="birthday" value="<?= $user['birthday'] ?>">
                </div>
                <div class="form-group">
                    <label>Giới tính</label>
                    <select name="gender">
                    <option value="Nam" <?= $user['gender'] == 'Nam' ? 'selected' : '' ?>>Nam</option>
                    <option value="Nữ" <?= $user['gender'] == 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                    <option value="Khác" <?= $user['gender'] == 'Khác' ? 'selected' : '' ?>>Khác</option>
                    </select>
                </div>
                </div>

                <div class="form-group">
                <label>Địa chỉ</label>
                <input type="text" name="address" value="<?= htmlspecialchars($user['address']) ?>">
                </div>

                <button type="submit" class="btn-update">Cập nhật thông tin</button>
            </form>
            </div>
        </div>

    </div>
  </div>
</main>

<?php require_once(BASE_PATH . 'includes/footer.php'); ?>