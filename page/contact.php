<?php
require_once(__DIR__ . '/../includes/header.php');

if (!isset($_SESSION['logged_in'])) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

$toastType = '';
$toastMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $message = getPOST('message');
  $rating = intval(getPOST('rating'));
  $user_id = $_SESSION['user_id'] ?? null;

  if ($user_id && $message != '' && $rating >= 1 && $rating <= 5) {
    $sql = "INSERT INTO contact (user_id, message, rating)
            VALUES ('$user_id', '$message', '$rating')";
    execute($sql);
    $toastType = 'success';
    $toastMessage = 'Phản hồi đã được gửi. Cảm ơn bạn!';
  } else {
    $toastType = 'error';
    $toastMessage = 'Vui lòng điền đầy đủ nội dung và chọn đánh giá.';
  }
}
?>

<main class="main">
    <div id="toast-container"></div>
    <div class="main-content">
        <div class="container contact">

            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                <span>Liên hệ</span>
            </div>

            <div class="title">
              <h1>Gửi phản hồi cho chúng tôi</h1>
              <p>Mỗi ý kiến của bạn đều là động lực để chúng tôi cải thiện và hoàn thiện dịch vụ hơn mỗi ngày</p>
            </div>

            <form method="POST" action="" class="contact-form">
                <textarea name="message" placeholder="Nội dung phản hồi" required></textarea>

                <label for="rating">Đánh giá:</label>
                <select name="rating" required>
                    <option value="5">⭐⭐⭐⭐⭐ Tuyệt vời</option>
                    <option value="4">⭐⭐⭐⭐ Tốt</option>
                    <option value="3">⭐⭐⭐ Trung bình</option>
                    <option value="2">⭐⭐ Kém</option>
                    <option value="1">⭐ Rất tệ</option>
                </select>

                <button type="submit">Gửi phản hồi</button>
            </form>
            

        </div>
    </div>
</main>
<script>
function showToast(type, message) {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `<i>${type === 'success' ? '✅' : '⚠️'}</i> ${message}`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.remove();
  }, 4000);
}

document.addEventListener('DOMContentLoaded', () => {
  const toastType = '<?= $toastType ?>';
  const toastMessage = '<?= $toastMessage ?>';

  if (toastType && toastMessage) {
    showToast(toastType, toastMessage);
  }
});

</script>
<?php require_once(__DIR__ . '/../includes/footer.php'); ?>

