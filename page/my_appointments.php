<?php
require_once(__DIR__ . '/../includes/header.php');

if (!isset($_SESSION['logged_in'])) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];

$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT a.*, p.full_name AS patient_name, v.vaccine_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN vaccines v ON a.vaccine_id = v.vaccine_id
        WHERE a.booked_by_user_id = ?";

$params = [$user_id];

if ($statusFilter !== '') {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$appointments = executeResult($sql, $params);


?>

<!-- main content -->
<main class="main">
    <div class="main-content">
        <div class="container my_appointment">

          <div class = "breadcrumb"> 
            <a href="page">Trang chủ </a> &#8811; 
            <span>Lịch sử tiêm</span>
          </div>

          <h2>📋 Lịch hẹn bạn đã đặt</h2>

          <form method="GET" style="margin-bottom: 15px;">
            <label for="status">Lọc theo trạng thái:</label>
            <select name="status" id="status" onchange="this.form.submit()">
              <option value="">-- Tất cả --</option>
              <?php
                $statusOptions = ['Đã đặt', 'Đã xác nhận', 'Hoàn thành', 'Hủy bỏ'];
                foreach ($statusOptions as $s) {
                    $selected = ($statusFilter === $s) ? 'selected' : '';
                    echo "<option value=\"$s\" $selected>$s</option>";
                }
              ?>
            </select>
          </form>       
        
          <?php if (empty($appointments)): ?>
            <p>Bạn chưa đặt lịch hẹn nào.</p>
          <?php else: ?>
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Người tiêm</th>
                  <th>Vaccine</th>
                  <th>Ngày</th>
                  <th>Giờ</th>
                  <th>Mũi thứ</th>
                  <th>Trạng thái</th>
                  <th>Hành động</th>
                  <th>Thanh toán</th>
                  <th>Ghi chú</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($appointments as $item): ?>
                  <tr>
                      <td><?= htmlspecialchars($item['patient_name']) ?></td>
                      <td><?= htmlspecialchars($item['vaccine_name']) ?></td>
                      <td><?= date('d/m/Y', strtotime($item['appointment_date'])) ?></td>
                      <td><?= date('H:i', strtotime($item['appointment_time'])) ?></td>
                      <td><?= $item['dose_number'] ?></td>
                      <td><?= $item['status'] ?></td>
                      <td class="btn-det-canc">
                        <a href="page/appointment_detail.php?id=<?= $item['appointment_id'] ?>" class="btn btn-info">Chi tiết</a>
                        <?php if ($item['status'] === 'Đã đặt'): ?>
                          <button onclick="confirmCancel(<?= $item['appointment_id'] ?>)" class="btn btn-danger">Hủy</button>
                        <?php else: ?>
                          <button class="btn" disabled title="Không thể hủy lịch đã xác nhận hoặc hoàn thành">Hủy</button>
                        <?php endif; ?>
                      </td>
                      <td>
                        <div class="bank-info-box" style="margin-top:2px ;font-size:1.2rem;color:#333">
                          <?php if ($item['payment_method'] === 'bank'): ?>
                            <p>Quét mã qr để thanh toán</p>
                            <p>Nội dung vui lòng ghi: <br> <?=$item['patient_name']?> #<?= $item['appointment_id'] ?></p>
                            <img style="width: 100px; height: 100px; border: 1px solid #ddd;" src="assets/images/qr.JPG" alt="QR thanh toán" />
                          <?php else: echo "Thanh toán tại điểm tiêm"?>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td><?= nl2br(htmlspecialchars($item['notes'])) ?></td>
                      
                  </tr>
                
                <?php endforeach; ?>
              </tbody>
            </table>

          <?php endif; ?>
          <div id="cancel-popup" class="popup" style="display:none;">
            <div class="popup-content">
              <p id="popup-text">Bạn có chắc muốn hủy lịch này?</p>
              <button id="popup-confirm-btn" class="btn btn-danger">Xác nhận hủy</button>
              <button onclick="closePopup()" class="btn btn-info">Đóng</button>
            </div>
          </div>

          <div id="cancel-success-box" class="popup" style="display:none;">
            <div class="popup-content">
              <p id="cancel-success-text">Hủy lịch thành công!</p>
              <button onclick="closeSuccessBox()" class="btn btn-info">Đóng</button>
            </div>
          </div>

        </div>
    </div>
</main>

<?php require_once(BASE_PATH . 'includes/footer.php'); ?>

<script>
  let currentId = 0;

function confirmCancel(id) {
  currentId = id;
  document.getElementById('popup-text').innerText = `Bạn có chắc muốn hủy lịch #${id}?`;
  document.getElementById('cancel-popup').style.display = 'flex';

  document.getElementById('popup-confirm-btn').onclick = function () {
    proceedCancel(currentId);
  };
}

function closePopup() {
  document.getElementById('cancel-popup').style.display = 'none';
}


function proceedCancel(id) {
  fetch('page/appointment_cancel.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'appointment_id=' + id
  })
  .then(res => res.text())
  .then(data => {
    document.getElementById('cancel-popup').style.display = 'none';
    document.getElementById('cancel-success-text').innerText = data;
    document.getElementById('cancel-success-box').style.display = 'flex';
  })
  .catch(err => alert("❌ Lỗi khi hủy lịch"));
}

function closeSuccessBox() {
  document.getElementById('cancel-success-box').style.display = 'none';
  location.reload();
}
</script>