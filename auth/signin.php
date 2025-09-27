<?php
require_once(__DIR__ . '/../includes/header.php');
require_once(BASE_PATH . 'db/utility.php');

$error_message = '';
$success_message = '';

// Xử lý đăng nhập
if (isset($_POST['login_submit'])) {
    $password = getPOST('password');
    $login_input = getPOST('login_input');
    $role = getPOST('role');

    if (empty($password) || empty($login_input)) {
        $error_message = "Vui lòng nhập đầy đủ thông tin!";
    } else {
        $password_hash = getPwdSecurity($password);
        $sql = "SELECT * FROM users WHERE (email = ? OR phone = ?) AND password_hash = ? AND role = ? AND is_active = 1";
        $data = DatabaseHelper::executeResult($sql, [$login_input, $login_input, $password_hash, $role]);

        if ($data && count($data) > 0) {
            // Tạo session an toàn
            session_regenerate_id(true);

            $_SESSION['logged_in'] = true;

            $_SESSION['user_id'] = $data[0]['user_id'];
            $_SESSION['staff_id'] = $data[0]['staff_id'];
            $_SESSION['user_name'] = $data[0]['username'];
            $_SESSION['role'] = $data[0]['role']; 
            $_SESSION['email'] = $data[0]['email'];
            $_SESSION['login_time'] = time();

            // Cập nhật thời gian đăng nhập cuối
            $update_login_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
            DatabaseHelper::execute($update_login_sql, [$data[0]['user_id']]);

            // Kiểm tra vai trò & chuyển hướng
             if ($data[0]['role'] == 'admin') {
                echo "<script>window.location.href='admin';</script>";
            } else if ($data[0]['role'] == 'staff') {
                echo "<script>window.location.href='page';</script>";
            } else {
                echo "<script>window.location.href='page';</script>";
            }
            die();
        } else {
            $error_message = "Sai email/số điện thoại, mật khẩu hoặc loại tài khoản!";
            
        
            error_log("Failed login attempt for: " . $login_input . " with role: " . $role);
        }
    }
}

// Xử lý đăng ký
if (isset($_POST['register_submit'])) {
    $fullname = trim(getPOST('fullname'));
    $phone = trim(getPOST('phone'));
    $email = trim(getPOST('email'));
    $birthday = getPOST('birthday');
    $gender = getPOST('gender');
    $address = trim(getPOST('address'));
    $password = getPOST('password');
    $confirm_password = getPOST('confirm_password');
    $terms = getPOST('terms');

    // Validation 
    $validation_errors = [];
    
    if (empty($fullname)) {
        $validation_errors[] = "Họ tên không được để trống";
    } elseif (strlen($fullname) < 2 || strlen($fullname) > 100) {
        $validation_errors[] = "Họ tên phải từ 2-100 ký tự";
    }
    
    if (empty($phone)) {
        $validation_errors[] = "Số điện thoại không được để trống";
    } elseif (!preg_match('/^(0[3|5|7|8|9])+([0-9]{8})$/', $phone)) {
        $validation_errors[] = "Số điện thoại không đúng định dạng Việt Nam";
    }
    
    if (empty($email)) {
        $validation_errors[] = "Email không được để trống";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_errors[] = "Email không hợp lệ";
    } elseif (strlen($email) > 255) {
        $validation_errors[] = "Email quá dài";
    }
    
    if (empty($address)) {
        $validation_errors[] = "Địa chỉ không được để trống";
    } elseif (strlen($address) < 10 || strlen($address) > 500) {
        $validation_errors[] = "Địa chỉ phải từ 10-500 ký tự";
    }
    
    if (empty($password)) {
        $validation_errors[] = "Mật khẩu không được để trống";
    } elseif (strlen($password) < 8) {
        $validation_errors[] = "Mật khẩu phải có ít nhất 8 ký tự";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $validation_errors[] = "Mật khẩu phải có ít nhất 1 chữ hoa, 1 chữ thường, 1 số và 1 ký tự đặc biệt";
    }
    
    if ($password !== $confirm_password) {
        $validation_errors[] = "Mật khẩu xác nhận không khớp";
    }
    
    if (!$terms) {
        $validation_errors[] = "Bạn phải đồng ý với điều khoản sử dụng";
    }
    
    // Validate birthday nếu có
    if (!empty($birthday)) {
        $birth_date = DateTime::createFromFormat('Y-m-d', $birthday);
        if (!$birth_date || $birth_date->format('Y-m-d') !== $birthday) {
            $validation_errors[] = "Ngày sinh không hợp lệ";
        } else {
            $age = $birth_date->diff(new DateTime())->y;
            if ($age < 1 || $age > 120) {
                $validation_errors[] = "Tuổi không hợp lệ";
            }
        }
    }
    
    // Validate gender
    if (!empty($gender) && !in_array($gender, ['male', 'female', 'other'])) {
        $validation_errors[] = "Giới tính không hợp lệ";
    }

    if (!empty($validation_errors)) {
        $error_message = implode('<br>', $validation_errors);
    } else {
        // Kiểm tra email và số điện thoại đã tồn tại
        $check_email_sql = "SELECT id FROM users WHERE email = ?";
        $check_phone_sql = "SELECT id FROM users WHERE phone = ?";
        
        $email_exists = DatabaseHelper::executeResult($check_email_sql, [$email]);
        $phone_exists = DatabaseHelper::executeResult($check_phone_sql, [$phone]);
        
        if ($email_exists && count($email_exists) > 0) {
            $error_message = "Email đã được sử dụng!";
        } elseif ($phone_exists && count($phone_exists) > 0) {
            $error_message = "Số điện thoại đã được sử dụng!";
        } else {
            // Tạo username unique từ email
            $username = generateUniqueUsername($email);
            
            // Lưu thông tin tạm thời vào session để xử lý sau khi xác thực OTP
            $_SESSION['pending_user_data'] = [
                'username' => $username,
                'fullname' => $fullname,
                'phone' => $phone,
                'email' => $email,
                'birthday' => $birthday ?: null,
                'gender' => $gender ?: 'other',
                'address' => $address,
                'password' => $password,
                'created_at' => time()
            ];
            
           
            $_SESSION['otp_code'] = generateOTP();
            $_SESSION['otp_expires'] = time() + 300; // 5 phút
            $_SESSION['otp_attempts'] = 0;
            $_SESSION['otp_sent'] = true;
            
            // Log registration attempt
            error_log("Registration OTP sent to: " . $email);
            
            $success_message = "Đăng ký thành công! Vui lòng nhập mã OTP để xác thực tài khoản.<br><strong>Mã OTP demo:</strong> " . $_SESSION['otp_code'];
        }
    }
}

// Xử lý xác thực OTP
if (isset($_POST['verify_otp'])) {
    $otp = getPOST('otp');
    
    if (empty($otp)) {
        $error_message = "Vui lòng nhập mã OTP!";
    } elseif (strlen($otp) !== 6 || !preg_match('/^[0-9]{6}$/', $otp)) {
        $error_message = "Mã OTP phải là 6 chữ số!";
    } elseif (!isset($_SESSION['pending_user_data']) || !isset($_SESSION['otp_code'])) {
        $error_message = "Không tìm thấy thông tin đăng ký. Vui lòng đăng ký lại!";
    } elseif (!isset($_SESSION['otp_expires']) || time() > $_SESSION['otp_expires']) {
        $error_message = "Mã OTP đã hết hạn. Vui lòng gửi lại!";
        unset($_SESSION['otp_code'], $_SESSION['otp_expires']);
    } else {
        // Tăng số lần thử
        $_SESSION['otp_attempts'] = ($_SESSION['otp_attempts'] ?? 0) + 1;
        
        if ($_SESSION['otp_attempts'] > 5) {
            $error_message = "Bạn đã nhập sai quá nhiều lần. Vui lòng đăng ký lại!";
            unset($_SESSION['pending_user_data'], $_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['otp_attempts'], $_SESSION['otp_sent']);
        } elseif ($otp === $_SESSION['otp_code']) {
            // OTP đúng, tạo tài khoản
            $userData = $_SESSION['pending_user_data'];
            
            // Kiểm tra thời gian tồn tại của dữ liệu (không quá 30 phút)
            if (time() - $userData['created_at'] > 1800) {
                $error_message = "Phiên đăng ký đã hết hạn. Vui lòng đăng ký lại!";
                unset($_SESSION['pending_user_data'], $_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['otp_attempts'], $_SESSION['otp_sent']);
            } else {
                // Mã hóa mật khẩu
                $password_hash = getPwdSecurity($userData['password']);
                
                // Sử dụng transaction để đảm bảo tính toàn vẹn dữ liệu
                DatabaseHelper::beginTransaction();
                
                try {
                    // Thêm người dùng vào database
                    $sql = "INSERT INTO users (username, phone, email, birthday, gender, address, password_hash, role, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'customer', 1, NOW())";
                    
                    $params = [
                        $userData['username'],
                        $userData['phone'], 
                        $userData['email'], 
                        $userData['birthday'], 
                        $userData['gender'], 
                        $userData['address'], 
                        $password_hash
                    ];
                    
                    $result = DatabaseHelper::execute($sql, $params);
                    
                    if ($result) {
                        $new_user_id = DatabaseHelper::getInsertId();
                        
                        // Log successful registration
                        error_log("New user registered: ID=" . $new_user_id . ", Email=" . $userData['email']);
                        
                        DatabaseHelper::commit();
                        
                        // Xóa dữ liệu tạm thời khỏi session
                        unset($_SESSION['pending_user_data'], $_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['otp_attempts'], $_SESSION['otp_sent']);
                        
                        $success_message = "Xác thực thành công! Tài khoản của bạn đã được tạo và kích hoạt. Bạn có thể đăng nhập ngay bây giờ.";
                    } else {
                        throw new Exception("Không thể tạo tài khoản");
                    }
                    
                } catch (Exception $e) {
                    DatabaseHelper::rollback();
                    error_log("Registration error: " . $e->getMessage());
                    $error_message = "Có lỗi xảy ra khi tạo tài khoản. Vui lòng thử lại!";
                }
            }
        } else {
            $remaining_attempts = 5 - $_SESSION['otp_attempts'];
            $error_message = "Mã OTP không đúng! Bạn còn {$remaining_attempts} lần thử.";
        }
    }
}

// Xử lý gửi lại OTP
if (isset($_POST['resend_otp'])) {
    if (!isset($_SESSION['pending_user_data'])) {
        $error_message = "Không tìm thấy thông tin đăng ký. Vui lòng đăng ký lại!";
    } else {
        // Kiểm tra thời gian gửi lại (tránh spam)
        $last_sent = $_SESSION['otp_last_sent'] ?? 0;
        if (time() - $last_sent < 60) { // 1 phút
            $wait_time = 60 - (time() - $last_sent);
            $error_message = "Vui lòng đợi {$wait_time} giây trước khi gửi lại OTP!";
        } else {
            // Tạo OTP mới
            $_SESSION['otp_code'] = generateOTP();
            $_SESSION['otp_expires'] = time() + 300; // 5 phút
            $_SESSION['otp_attempts'] = 0;
            $_SESSION['otp_last_sent'] = time();
            
            $success_message = "Mã OTP mới đã được gửi!<br><strong>Mã OTP demo:</strong> " . $_SESSION['otp_code'];
        }
    }
}

// Xử lý quên mật khẩu
if (isset($_POST['forgot_password'])) {
    $email_or_phone = trim(getPOST('email_or_phone'));
    
    if (empty($email_or_phone)) {
        $error_message = "Vui lòng nhập email hoặc số điện thoại!";
    } else {
        $sql = "SELECT id, email, username FROM users WHERE (email = ? OR phone = ?) AND is_active = 1";
        $result = DatabaseHelper::executeResult($sql, [$email_or_phone, $email_or_phone]);
        
        if ($result && count($result) > 0) {
            $user = $result[0];
            $reset_token = bin2hex(random_bytes(32));
            $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $update_sql = "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?";
            $update_result = DatabaseHelper::execute($update_sql, [$reset_token, $reset_expires, $user['id']]);
            
            if ($update_result) {
                // Trong production, gửi email thực tế
                $reset_link = getCurrentDomain() . "/reset-password.php?token=" . $reset_token;
                
                // Log reset request
                error_log("Password reset requested for user ID: " . $user['id']);
                
                $success_message = "Hướng dẫn khôi phục mật khẩu đã được gửi đến email của bạn.";
            } else {
                $error_message = "Có lỗi xảy ra. Vui lòng thử lại!";
            }
        } else {
            $success_message = "Nếu thông tin này tồn tại trong hệ thống, hướng dẫn khôi phục mật khẩu sẽ được gửi đến email của bạn.";
        }
    }
}

// ============= HELPER FUNCTIONS =============

function generateUniqueUsername($email) {
    $base_username = explode('@', $email)[0];
    $base_username = preg_replace('/[^a-zA-Z0-9_]/', '', $base_username);
    
    $username = $base_username;
    $counter = 1;
    
    while (true) {
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $exists = DatabaseHelper::executeResult($check_sql, [$username]);
        
        if (!$exists || count($exists) == 0) {
            break;
        }
        
        $username = $base_username . $counter;
        $counter++;
    }
    
    return $username;
}

function generateOTP() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function getCurrentDomain() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    return $protocol . $_SERVER['HTTP_HOST'];
}


function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}


?>


<!-- main content -->
<main class="main">
    <div class="main-content">
        <!-- center content -->
        <div class="center-content auth">
            <div class="auth-container">
                <div class="auth-left">
                    <h1>🩺 Trung tâm tiêm chủng VacPLus</h1>
                    <p>Đăng ký tài khoản để đặt lịch tiêm chủng, theo dõi lịch sử và nhận thông báo nhắc nhở.</p>
                </div>
                
                <div class="auth-right">
                    <div class="form-container">
                        <div class="form-tabs">
                            <button class="tab-button <?php echo (!isset($_SESSION['otp_sent']) ? 'active' : ''); ?>" onclick="showTab('login')">Đăng nhập</button>
                            <button class="tab-button <?php echo (isset($_SESSION['otp_sent']) ? '' : ''); ?>" onclick="showTab('register')">Đăng ký</button>
                        </div>

                        <?php if (!empty($error_message)): ?>
                            <div id="error-message" class="error-message" style="display: block;"><?php echo $error_message; ?></div>
                        <?php endif; ?>

                        <?php if (!empty($success_message)): ?>
                            <div id="success-message" class="success-message" style="display: block;"><?php echo $success_message; ?></div>
                        <?php endif; ?>

                        <!-- Form đăng nhập -->
                        <div id="login-form" class="form-section <?php echo (!isset($_SESSION['otp_sent']) ? 'active' : ''); ?>">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="login_input">Email hoặc SĐT <span class="required">*</span></label>
                                    <input type="text" id="login_input" name="login_input" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password">Mật khẩu <span class="required">*</span></label>
                                    <input type="password" id="password" name="password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="role">Loại tài khoản</label>
                                    <select id="role" name="role">
                                        <option value="customer">Khách hàng</option>
                                        <option value="staff">Nhân viên</option>
                                        <option value="admin">Quản trị viên</option>
                                    </select>
                                </div>
                                
                                <button type="submit" name="login_submit" class="auth-button">Đăng nhập</button>
                            </form>
                            
                            <div class="forgot-password">
                                <a href="#" onclick="showForgotPassword()">Quên mật khẩu?</a>
                            </div>
                        </div>

                        <!-- Form đăng ký -->
                        <div id="register-form" class="form-section <?php echo (isset($_SESSION['otp_sent']) ? '' : ''); ?>">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="fullname">Họ và tên <span class="required">*</span></label>
                                    <input type="text" id="fullname" name="fullname" required>
                                </div>
                                
                                <div class="form-group half">
                                    <div>
                                        <label for="phone">Số điện thoại <span class="required">*</span></label>
                                        <input type="tel" id="phone" name="phone" pattern="[0-9]{10,11}" required>
                                    </div>
                                    
                                    <div>
                                        <label for="email">Email <span class="required">*</span></label>
                                        <input type="email" id="email" name="email" required>
                                    </div>
                                </div>
                                
                                <div class="form-group half">
                                    <div>
                                        <label for="birthday">Ngày sinh</label>
                                        <input type="date" id="birthday" name="birthday">
                                    </div>
                                    <div>
                                        <label for="gender">Giới tính</label>
                                        <select id="gender" name="gender">
                                            <option value="male">Nam</option>
                                            <option value="female">Nữ</option>
                                            <option value="other">Khác</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Địa chỉ thường trú <span class="required">*</span></label>
                                    <input type="text" id="address" name="address" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password">Mật khẩu <span class="required">*</span></label>
                                    <input type="password" id="password" name="password" 
                                        pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}"
                                        title="Mật khẩu phải có ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Xác nhận mật khẩu <span class="required">*</span></label>
                                    <input type="password" id="confirm_password" name="confirm_password" required>
                                </div>
                                
                                <div class="form-group policy">
                                    <label>
                                        <input type="checkbox" id="terms" name="terms" required>
                                        Tôi đồng ý với <a href="https://www.facebook.com/legal/terms/update" target="_blank">Điều khoản sử dụng</a> và <a href="https://www.facebook.com/privacy/policy/?entry_point=data_policy_redirect&entry=0" target="_blank">Chính sách bảo mật</a>
                                    </label>
                                </div>
                                
                                <button type="submit" name="register_submit" class="auth-button">Đăng ký</button>
                            </form>
                        </div>

                        <!-- Form xác thực OTP -->
                        <div id="otp-section" class="otp-section <?php echo (isset($_SESSION['otp_sent']) ? 'active' : ''); ?>">
                            <h3>Xác thực OTP</h3>
                            <p>Vui lòng nhập mã OTP để hoàn tất đăng ký</p>
                            
                            <form method="POST" id="otp-form">
                                <div class="otp-input-container">
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                    <input type="text" class="otp-digit" maxlength="1" pattern="[0-9]" required>
                                </div>
                                <input type="hidden" name="otp" id="otp-hidden">
                                
                                <button type="submit" name="verify_otp" class="auth-button">Xác nhận OTP</button>
                            </form>
                            
                            <form method="POST" style="margin-top: 15px;">
                                <button type="submit" name="resend_otp" class="link-button">Gửi lại mã OTP</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> 
</main>

<script>
function showTab(tabName) {
    // Ẩn tất cả form
    document.querySelectorAll('.form-section').forEach(section => {
        section.classList.remove('active');
    });
    
    // Ẩn OTP section
    document.getElementById('otp-section').classList.remove('active');
    
    // Hiển thị form được chọn
    document.getElementById(tabName + '-form').classList.add('active');
    
    // Cập nhật tab active
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Xóa thông báo lỗi
    hideMessages();
}

function showForgotPassword() {
    const email = prompt('Nhập email hoặc số điện thoại để khôi phục mật khẩu:');
    if (email) {
        // Gửi request reset password
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'email_or_phone';
        input.value = email;
        
        const submit = document.createElement('input');
        submit.type = 'hidden';
        submit.name = 'forgot_password';
        submit.value = '1';
        
        form.appendChild(input);
        form.appendChild(submit);
        document.body.appendChild(form);
        form.submit();
    }
}

function hideMessages() {
    const errorMsg = document.getElementById('error-message');
    const successMsg = document.getElementById('success-message');
    if (errorMsg) errorMsg.style.display = 'none';
    if (successMsg) successMsg.style.display = 'none';
}

// Validation khi nhập
document.addEventListener('DOMContentLoaded', function() {
    const phoneInput = document.getElementById('phone');
    const otpInputs = document.querySelectorAll('.otp-digit');
    const otpForm = document.getElementById('otp-form');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }
    
    // Xử lý OTP inputs
    if (otpInputs.length > 0) {
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function(e) {
                const value = e.target.value;
                
                // Chỉ cho phép nhập số
                if (!/^[0-9]$/.test(value)) {
                    e.target.value = '';
                    return;
                }
                
                // Tự động chuyển sang ô tiếp theo
                if (value && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
                
                // Cập nhật hidden input
                updateOtpValue();
            });
            
            // Xử lý phím Backspace
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    otpInputs[index - 1].focus();
                    otpInputs[index - 1].value = '';
                    updateOtpValue();
                }
            });
            
            // Xử lý paste
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pasteData = e.clipboardData.getData('text');
                const numbers = pasteData.match(/\d/g);
                
                if (numbers) {
                    numbers.slice(0, 6).forEach((num, i) => {
                        if (otpInputs[i]) {
                            otpInputs[i].value = num;
                        }
                    });
                    updateOtpValue();
                    
                    // Focus vào ô cuối cùng được điền
                    const lastIndex = Math.min(numbers.length - 1, 5);
                    otpInputs[lastIndex].focus();
                }
            });
        });
        
        // Cập nhật giá trị hidden input
        function updateOtpValue() {
            const otpValue = Array.from(otpInputs).map(input => input.value).join('');
            document.getElementById('otp-hidden').value = otpValue;
        }
        
        // Focus vào ô đầu tiên khi form OTP được hiển thị
        const otpSection = document.getElementById('otp-section');
        if (otpSection && otpSection.classList.contains('active')) {
            otpInputs[0].focus();
        }
    }
    
    // Xử lý submit form OTP
    if (otpForm) {
        otpForm.addEventListener('submit', function(e) {
            const otpValue = document.getElementById('otp-hidden').value;
            if (otpValue.length !== 6) {
                e.preventDefault();
                alert('Vui lòng nhập đầy đủ 6 chữ số OTP!');
                return false;
            }
        });
    }
});
</script>

<?php
    require_once(BASE_PATH . 'includes/footer.php');
?>