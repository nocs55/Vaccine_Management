<?php
require_once(__DIR__ . '/../includes/header.php');

if (!isset($_SESSION['logged_in'])) {
    echo "<script>window.location.href='auth/signin.php';</script>";
    exit();
}

$vaccine_id = intval(getGET('vaccine_id'));
$vaccine = null;

if ($vaccine_id > 0) {
    $sql = "SELECT v.*, 
            COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity 
            FROM vaccines v 
            LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id 
            WHERE v.vaccine_id = ? 
            GROUP BY v.vaccine_id";
    $vaccine = executeSingleResult($sql, [$vaccine_id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['check_info'])) {
    $customer_name    = trim(getPOST('customer_name'));
    $phone            = trim(getPOST('phone'));
    $email            = trim(getPOST('email'));
    $date_of_birth    = getPOST('date_of_birth');
    $gender           = getPOST('gender');
    $address          = trim(getPOST('address'));
    $citizen_id             = trim(getPOST('citizen_id'));
    $emergency_contact_name = trim(getPOST('emergency_contact_name'));
    $emergency_contact_phone= trim(getPOST('emergency_contact_phone'));
    $medical_history        = trim(getPOST('medical_history'));
    $allergies              = trim(getPOST('allergies'));
    $appointment_date = getPOST('appointment_date');
    $appointment_time = getPOST('appointment_time');
    $notes            = trim(getPOST('notes'));
    $vaccine_id       = intval(getPOST('vaccine_id'));
    $dose_number      = 1; 

    $errors = [];

    // 📋 Kiểm tra dữ liệu đầu vào
    if ($customer_name === '')       $errors[] = "Họ và tên không được để trống";
    if ($phone === '')               $errors[] = "Số điện thoại không được để trống";
    if (!preg_match('/^[0-9]{10,11}$/', $phone)) $errors[] = "Số điện thoại không hợp lệ";
    if ($email === '')               $errors[] = "Email không được để trống";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email không hợp lệ";
    if ($date_of_birth === '')       $errors[] = "Ngày sinh không được để trống";
    if ($gender === '')              $errors[] = "Giới tính không được để trống";
    if ($address === '')             $errors[] = "Địa chỉ không được để trống";
    if ($appointment_date === '')    $errors[] = "Ngày hẹn không được để trống";
    if ($appointment_time === '')    $errors[] = "Giờ hẹn không được để trống";
    if ($vaccine_id <= 0)            $errors[] = "Vui lòng chọn vaccine";

    if ($citizen_id === '') {
        $errors[] = "Số CCCD không được để trống";
    } elseif (!preg_match('/^\d{12}$/', $citizen_id)) {
        $errors[] = "Số CCCD phải gồm đúng 12 chữ số";
    }

    if ($emergency_contact_name === '') $errors[] = "Tên người liên hệ không được để trống";
    if ($emergency_contact_phone === '') {
        $errors[] = "SĐT người liên hệ không được để trống";
    } elseif (!preg_match('/^[0-9]{10,11}$/', $emergency_contact_phone)) {
        $errors[] = "SĐT liên hệ khẩn cấp không hợp lệ";
    }

    $today = new DateTime('today');
    $chosenDate = new DateTime($appointment_date);
    if ($chosenDate < $today) {
        $errors[] = "Ngày hẹn phải từ hôm nay trở đi";
    }

    // 📦 Kiểm tra vaccine còn hàng
    $sql_vac = "SELECT SUM(quantity_remaining) AS total FROM vaccine_inventory WHERE vaccine_id = ?";
    $result = executeSingleResult($sql_vac, [$vaccine_id]);
    $remaining = intval($result['total'] ?? 0);
    if ($remaining <= 0) {
        $errors[] = "Vaccine đã hết hàng";
    }

    // Kiểm tra trùng lịch hẹn
    $sql_check_time = "SELECT COUNT(*) as count FROM appointments 
                       WHERE appointment_date = ? AND appointment_time = ? AND status != 'Đã hủy'";
    $time_check = executeSingleResult($sql_check_time, [$appointment_date, $appointment_time]);
    if ($time_check['count'] > 0) {
        $errors[] = "Khung giờ này đã được đặt. Vui lòng chọn giờ khác.";
    }

    if (empty($errors)) {
        try {
            DatabaseHelper::beginTransaction();

            $payment_method = getPOST('payment_method'); // 'cash' hoặc 'bank'


            // 🧑‍⚕️ Kiểm tra Thêm bệnh nhân ( nếu sdt hoặc email đã tồn tại trong bảng patient thì kh cần thêm bệnh nhân mới,
            //  nhưng nếu trùng email , sdt và khác tên hoặc ngày sinh thì vẫn thêm mới )
            $check_sql = "SELECT patient_id FROM patients 
              WHERE (phone = ? OR email = ?) 
              AND full_name = ? AND date_of_birth = ?";
            $patient = executeSingleResult($check_sql, [$phone, $email, $customer_name, $date_of_birth]);

            // $check_sql = "SELECT patient_id FROM patients WHERE phone = ? OR email = ?";
            // $patient = executeSingleResult($check_sql, [$phone, $email]);

            if ($patient) {
                $patient_id = $patient['patient_id'];
                $update_sql = "UPDATE patients SET full_name = ?, email = ?, date_of_birth = ?, gender = ?, address = ?, citizen_id = ?, emergency_contact_name = ?, emergency_contact_phone = ?, medical_history = ?, allergies = ?, updated_at = NOW() WHERE patient_id = ?";
                execute($update_sql, [$customer_name, $email, $date_of_birth, $gender, $address, $citizen_id, $emergency_contact_name, $emergency_contact_phone, $medical_history, $allergies, $patient_id]);
            } else {
                $insert_sql = "INSERT INTO patients (full_name, phone, email, date_of_birth, gender, address, citizen_id, emergency_contact_name, emergency_contact_phone, medical_history, allergies, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                execute($insert_sql, [$customer_name, $phone, $email, $date_of_birth, $gender, $address, $citizen_id, $emergency_contact_name, $emergency_contact_phone, $medical_history, $allergies]);
                $patient_id = DatabaseHelper::getInsertId();
            }

            // 📅 Đặt lịch
            $booked_by_user_id = $_SESSION['user_id'];

             // 📦 Lấy inventory lô gần hết hạn còn hàng
            $inventory = executeSingleResult("SELECT inventory_id 
                FROM vaccine_inventory 
                WHERE vaccine_id = ? AND quantity_remaining > 0 
                ORDER BY expiry_date ASC LIMIT 1", [$vaccine_id]);

            $inventory_id = $inventory['inventory_id'] ?? null;

            if (!$inventory_id) {
                throw new Exception("Không tìm thấy lô vaccine còn tồn kho");
            }


             // 📅 Đặt lịch và ghi inventory_id
            $insert_sql = "INSERT INTO appointments (
                patient_id, vaccine_id,
                appointment_date, appointment_time,
                status, dose_number, notes,
                inventory_id, payment_method, payment_status,
                created_at, updated_at, booked_by_user_id
            ) VALUES (?, ?, ?, ?, 'Đã đặt', ?, ?, ?, ?, 'Chưa thanh toán', NOW(), NOW(), ?)";

            execute($insert_sql, [
                $patient_id, $vaccine_id, 
                $appointment_date, $appointment_time,
                $dose_number, $notes,
                $inventory_id, $payment_method, $booked_by_user_id
            ]);

            $appointment_id = DatabaseHelper::getInsertId();

            // 🔽 Trừ kho từ inventory đã chọn
            execute("UPDATE vaccine_inventory 
                    SET quantity_remaining = quantity_remaining - 1 
                    WHERE inventory_id = ?", [$inventory_id]);


            DatabaseHelper::commit();

            $booking_success = true;
            $booking_message = "Mã đặt lịch: #$appointment_id. Hẹn gặp bạn ngày $appointment_date lúc $appointment_time";
            
            if ($payment_method === 'bank') {
                $show_qr = true;
            }

        } catch (Exception $e) {
            DatabaseHelper::rollback();
            echo "<div class='error-box'>❌ Lỗi khi đặt lịch: " . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='error-box'>❌ Có lỗi:<br>" . implode('<br>', $errors) . "</div>";
    }
}

$is_selected = isset($vaccine) && isset($vaccine['vaccine_id']);

$dose_number = intval(getPOST('dose_number')) ?: intval(getGET('dose_number')) ?: 1;
$patient_id   = intval(getGET('patient_id'));
$vaccine_id = intval(getPOST('vaccine_id')) ?: intval(getGET('vaccine_id'));

// Xử lý tra cứu thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_info'])) {
    $lookup_phone = trim($_POST['lookup_phone']);
    $lookup_dob = $_POST['lookup_dob'];

    $sql_lookup = "SELECT * FROM patients WHERE phone = ? AND date_of_birth = ?";
    $patient = executeSingleResult($sql_lookup, [$lookup_phone, $lookup_dob]);

    if ($patient) {
        // Gán thông tin để form auto-fill
        $customer_name  = $patient['full_name'];
        $phone          = $patient['phone'];
        $email          = $patient['email'];
        $date_of_birth  = $patient['date_of_birth'];
        $gender         = $patient['gender'];
        $address        = $patient['address'];
        $citizen_id              = $patient['citizen_id'];
        $emergency_contact_name  = $patient['emergency_contact_name'];
        $emergency_contact_phone = $patient['emergency_contact_phone'];
        $medical_history         = $patient['medical_history'];
        $allergies               = $patient['allergies'];
        $patient_id     = $patient['patient_id'];

        echo "<div class='alert alert-success'>✅ Tìm thấy thông tin bệnh nhân. Đã tự động điền vào form!</div>";
        $show_form = true;
    } else {
        echo "<div class='alert alert-warning'>⚠️ Không tìm thấy thông tin phù hợp. Vui lòng nhập đầy đủ!</div>";
        $show_form = true;
    }
}

if (!isset($appointment_date) && $dose_number > 1) {
    $sql_gap = "SELECT recommended_gap_days FROM vaccine_schedule 
                WHERE vaccine_id = ? AND dose_number = ?";
    $gap_info = executeSingleResult($sql_gap, [$vaccine_id, $dose_number]);
    if ($gap_info) {
        $today = new DateTime();
        $appointment_date = $today->modify("+{$gap_info['recommended_gap_days']} days")->format('Y-m-d');
    }
}

// Nếu có sẵn `patient_id`, truy vấn lấy thông tin bệnh nhân để autofill form
if ($patient_id > 0) {
    $sql = "SELECT * FROM patients WHERE patient_id = ?";
    $patient = executeSingleResult($sql, [$patient_id]);
    if ($patient) {
        $customer_name = $patient['full_name'];
        $phone = $patient['phone'];
        $email = $patient['email'];
        $date_of_birth = $patient['date_of_birth'];
        $gender = $patient['gender'];
        $address = $patient['address'];
        $citizen_id = $patient['citizen_id'];
        $emergency_contact_name = $patient['emergency_contact_name'];
        $emergency_contact_phone = $patient['emergency_contact_phone'];
        $medical_history = $patient['medical_history'];
        $allergies = $patient['allergies'];
    }
}
?>

<!-- main content -->
<main class="main">
    <div class="main-content">
        <div class="container book_appointment">
            
            <div class = "breadcrumb"> 
                <a href="page">Trang chủ </a> &#8811; 
                       <span>Đặt lịch tiêm</span>
            </div>

            <div class="title">
                <h1>Đặt lịch tiêm</h1>
            </div>
            <!-- Form tra cứu thông tin -->
            <div class="lookup-section">
                <form method="POST" action="" class="lookup-form">
                    <h4>🔍 Kiểm tra thông tin đã từng tiêm</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Số điện thoại:</label>
                            <input type="text" name="lookup_phone" class="form-control" 
                                   placeholder="Nhập số điện thoại đã đăng ký" required>
                        </div>
                        <div class="form-group">
                            <label>Ngày sinh:</label>
                            <input type="date" name="lookup_dob" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" name="check_info" class="btn btn-info">Tra cứu</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Form đặt lịch chính -->
            <form method="POST" action="" class="appointment-form">

                <!-- Phần chọn vaccine -->
                <div class="vaccine-section">
                    <?php if ($is_selected): ?>
                        <div class="vaccine-info-box selected">
                            <h4>📌 Vaccine đã chọn</h4>
                            <div class="vaccine-details">
                                <p><strong>Tên:</strong> <?= htmlspecialchars($vaccine['vaccine_name']) ?></p>
                                <p><strong>Hãng sản xuất:</strong> <?= htmlspecialchars($vaccine['manufacturer']) ?></p>
                                <p><strong>Giá:</strong> <?= number_format($vaccine['price'], 0, ',', '.') ?> VNĐ</p>
                                <p><strong>Số lượng còn:</strong> 
                                    <span class="<?= $vaccine['total_quantity'] > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $vaccine['total_quantity'] ?> liều
                                    </span>
                                </p>
                            </div>
                            <input type="hidden" name="vaccine_id" value="<?= $vaccine['vaccine_id'] ?>">
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label for="vaccine_id">Chọn vaccine: <span class="required">*</span></label>
                            <select name="vaccine_id" id="vaccine_id" class="form-control" required>
                                <option value="">-- Chọn vaccine --</option>
                                <?php
                                $list = executeResult("SELECT v.vaccine_id, v.vaccine_name, v.manufacturer, v.price, 
                                                     COALESCE(SUM(vi.quantity_remaining), 0) AS total_quantity 
                                                     FROM vaccines v 
                                                     LEFT JOIN vaccine_inventory vi ON v.vaccine_id = vi.vaccine_id 
                                                     WHERE v.is_active = 1 
                                                     GROUP BY v.vaccine_id");
                                foreach ($list as $item) {
                                    $status = $item['total_quantity'] > 0 ? '' : ' (Hết hàng)';
                                    $disabled = $item['total_quantity'] > 0 ? '' : 'disabled';
                                    echo '<option value="' . $item['vaccine_id'] . '" ' . $disabled . '>' 
                                         . htmlspecialchars($item['vaccine_name']) . ' - ' 
                                         . number_format($item['price'], 0, ',', '.') . ' VNĐ' . $status . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Thông tin người tiêm -->
                <div class="form-section">
                    <h4>👤 Thông tin người tiêm</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Họ và tên: <span class="required">*</span></label>
                            <input type="text" name="customer_name" class="form-control" 
                                   value="<?= htmlspecialchars($customer_name ?? '') ?>" required 
                                   <?= ($patient_id > 0) ? 'readonly' : '' ?>>
                        </div>
                        <div class="form-group">
                            <label>Số điện thoại: <span class="required">*</span></label>
                            <input type="text" name="phone" class="form-control" 
                                   value="<?= htmlspecialchars($phone ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email: <span class="required">*</span></label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($email ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Ngày sinh: <span class="required">*</span></label>
                            <input type="date" name="date_of_birth" class="form-control" 
                                   value="<?= htmlspecialchars($date_of_birth ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Giới tính: <span class="required">*</span></label>
                            <select name="gender" class="form-control" required>
                                <option value="">-- Chọn giới tính --</option>
                                <option value="Nam" <?= ($gender ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                <option value="Nữ" <?= ($gender ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                <option value="Khác" <?= ($gender ?? '') === 'Khác' ? 'selected' : '' ?>>Khác</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Số CCCD: <span class="required">*</span></label>
                            <input type="text" name="citizen_id" class="form-control" 
                                   value="<?= htmlspecialchars($citizen_id ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Địa chỉ: <span class="required">*</span></label>
                        <input type="text" name="address" class="form-control" 
                               value="<?= htmlspecialchars($address ?? '') ?>" required>
                    </div>
                </div>

                <!-- Thông tin liên hệ khẩn cấp -->
                <div class="form-section">
                    <h4>🚨 Thông tin liên hệ khẩn cấp</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tên người liên hệ: <span class="required">*</span></label>
                            <input type="text" name="emergency_contact_name" class="form-control"
                                   value="<?= htmlspecialchars($emergency_contact_name ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>SĐT liên hệ khẩn cấp: <span class="required">*</span></label>
                            <input type="text" name="emergency_contact_phone" class="form-control"
                                   value="<?= htmlspecialchars($emergency_contact_phone ?? '') ?>" required>
                        </div>
                    </div>
                </div>

                <!-- Thông tin y tế -->
                <div class="form-section">
                    <h4>🏥 Thông tin y tế</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tiền sử bệnh lý:</label>
                            <textarea name="medical_history" class="form-control" rows="3"><?= htmlspecialchars($medical_history ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Dị ứng:</label>
                            <textarea name="allergies" class="form-control" rows="3"><?= htmlspecialchars($allergies ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Thời gian hẹn -->
                <div class="form-section">
                    <h4>📅 Thời gian hẹn</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ngày hẹn tiêm: <span class="required">*</span></label>
                            <input type="date" name="appointment_date" class="form-control" 
                                   value="<?= $appointment_date ?? '' ?>" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label>Giờ hẹn tiêm: <span class="required">*</span></label>
                            <select name="appointment_time" class="form-control" required>
                                <option value="">-- Chọn giờ --</option>
                                <option value="08:00">08:00</option>
                                <option value="08:30">08:30</option>
                                <option value="09:00">09:00</option>
                                <option value="09:30">09:30</option>
                                <option value="10:00">10:00</option>
                                <option value="10:30">10:30</option>
                                <option value="11:00">11:00</option>
                                <option value="11:30">11:30</option>
                                <option value="14:00">14:00</option>
                                <option value="14:30">14:30</option>
                                <option value="15:00">15:00</option>
                                <option value="15:30">15:30</option>
                                <option value="16:00">16:00</option>
                                <option value="16:30">16:30</option>
                                <option value="17:00">17:00</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="form-group">
                        <label>Ghi chú:</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Thông tin bổ sung (nếu có)"></textarea>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-group">
                        <label for="payment_method">Phương thức thanh toán</label>
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="cash">Thanh toán tại điểm tiêm</option>
                            <option value="bank">Chuyển khoản ngân hàng</option>
                        </select>
                    </div>
                    <div id="bank-details" style="display:none;">
                        <p><strong>Thông tin chuyển khoản:</strong></p>
                        <p>💳 Ngân hàng: Vietcombank- Chi nhánh Hà Nội</p>
                        <p>📌 Số tài khoản: 985 9099 377</p>
                        <p>📌 Tên người nhận: Tiêm Chủng VacPlus</p>
                    </div>

                    <script>
                        document.getElementById('payment_method').addEventListener('change', function () {
                        document.getElementById('bank-details').style.display = this.value === 'bank' ? 'block' : 'none';
                        });
                    </script>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-info" onclick="return confirmBooking()">
                        Xác nhận đặt lịch
                    </button>
                </div>
            </form>

            <!-- Popup thành công -->
            <div id="booking-success-popup" class="popup-overlay" style="display:none;">
                <div class="popup-content">
                    <h3>🎉 Đặt lịch thành công!</h3>
                    <p>Cảm ơn bạn đã đăng ký tiêm vaccine <strong id="popup-vaccine-name"></strong>.</p>
                    <?php if (isset($booking_success)): ?>
                        <div class="success-box">
                            <?= $booking_message ?>
                        </div>
                        <?php if (isset($show_qr) && $show_qr): ?>
                        <div style="margin-top:20px;">
                            <p>Ngân hàng: Vietcombank - Chi nhánh Hà Nội</p>
                            <p>Số tài khoản: <strong>985 9099 377</strong></p>
                            <p>Người nhận: <strong>Tiêm Chủng VacPlus</strong></p>
                            <p>Nội dung: <strong>Appointment #<?= $appointment_id ?></strong></p>
                            <img style="width: 200px; height: 200px; border: 1px solid #ddd;" src="assets/images/qr.JPG" alt="QR thanh toán" />
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <p>Chúng tôi sẽ gọi điện xác nhận trước khi đến ngày hẹn.</p>
                    <button onclick="closePopup()" class="btn btn-success">Đóng</button>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    function confirmBooking() {
        const vaccine = document.querySelector('select[name="vaccine_id"]');
        const vaccineName = vaccine ? vaccine.options[vaccine.selectedIndex].text : document.querySelector('input[name="vaccine_id"]').nextElementSibling.textContent;
        const date = document.querySelector('input[name="appointment_date"]').value;
        const time = document.querySelector('select[name="appointment_time"]').value;
        
        if (!date || !time) {
            alert('Vui lòng chọn đầy đủ ngày và giờ hẹn!');
            return false;
        }
        
        return confirm(`Xác nhận đặt lịch tiêm vaccine vào ngày ${date} lúc ${time}?`);
    }

    function closePopup() {
        document.getElementById("booking-success-popup").style.display = "none";
    }

    <?php if (isset($booking_success)): ?>
        document.addEventListener("DOMContentLoaded", function() {
            document.getElementById("booking-success-popup").style.display = "flex";
            document.getElementById("popup-vaccine-name").textContent = "<?= htmlspecialchars($vaccine['vaccine_name'] ?? 'tại VACPLUS') ?>";
        });
    <?php endif; ?>
</script>

<?php require_once(BASE_PATH . 'includes/footer.php'); ?>
