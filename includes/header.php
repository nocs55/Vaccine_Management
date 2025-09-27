<?php
session_start(); 
require_once(__DIR__ . '/../db/config.php'); 
require_once(BASE_PATH . 'db/dbhelper.php');
require_once(BASE_PATH . 'db/utility.php');

// Truy vấn lấy địa chỉ, hotline, email
$sql = "SELECT title, content FROM footer WHERE title IN ('Địa chỉ', 'Hotline', 'Email')";
$footerItems = executeResult($sql);


$is_logged_in = isset($_SESSION['user_id']);

?>
<script src="assets/js/scripts.js"></script>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <base href="/Vaccine_Management/">
    <!-- reset  css  -->
    <link rel="stylesheet" href="assets/css/reset.css" />
    <!-- font-awesome -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
      integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
      crossorigin="anonymous"
      referrerpolicy="no-referrer"
    />

    <!-- embed fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Sen:wght@400..800&display=swap"
      rel="stylesheet"
    />
    <!-- bootstrap -->
    <!-- style css -->
    <link rel="stylesheet" href="assets/css/style.css" />
    <title>Trung tâm tiêm chủng VacPlus</title>

  </head>
  <body>
    <div class="footer-contact-row">
      <?php foreach ($footerItems as $item): ?>
        <div class="footer-item">
          <?php
            $icon = '';
            $link = '';
            $content = htmlspecialchars($item['content']);

            switch ($item['title']) {
              case 'Địa chỉ':
                $icon = '📍';
                $link = '';
                break;
              case 'Hotline':
                $icon = '☎️';
                $link = 'tel:' . preg_replace('/\s+/', '', $content); // loại bỏ khoảng trắng
                break;
              case 'Email':
                $icon = '✉️';
                $link = 'mailto:' . $content;
                break;
            }
             //  $icon = '';
            // switch ($item['title']) {
            //   case 'Địa chỉ': $icon = ' <i class="fas fa-map-marker-alt"></i>'; break;
            //   case 'Hotline': $icon = '<i class="fas fa-phone"></i>'; break;
            //   case 'Email': $icon = '<i class="fas fa-envelope"></i>'; break;
            // }
          ?>

          <span class="footer-icon"><?= $icon ?></span>

          <?php if ($link): ?>
            <a href="<?= $link ?>" class="footer-link"><?= $content ?></a>
          <?php else: ?>
            <span><?= $content ?></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>  

          
    <header class="header fixed">
      <div class="main-content">
        <div class="body">

          <!-- logo -->
          <!-- <a class="logo" href="page"
            ><img src="assets/images/logo.svg" alt="Logo" width="100"
          /></a> -->

          <a class="logo-text" href="page">
            <span>VACPLUS</span>
          </a>
          <!-- navigation : thanh điều hướng -->
          <button class="menu-button">
            <i class="fa-solid fa-bars"></i>
          </button>
          <nav class="nav">
            <ul>
              <?php
 
              $sql = "SELECT * FROM menu  WHERE is_active = 1 ORDER BY sort_order ";
              $result = executeResult($sql);
              foreach ($result as $row):
              ?>
                <li><a href="<?= $row['url']; ?>"><?= $row['title']; ?></a></li>
              <?php endforeach; ?>
              </ul>

          </nav>

          <!-- button action  -->
          <div class="action">
            <!-- Form tìm kiếm  -->
            <ul>
              <li class="search-container">
                <form action="page/search.php" method="GET">
                  <input
                    type="text"
                    name="keyword"
                    id="keyword"
                    value="<?= htmlspecialchars(getGET('keyword')) ?>"
                    placeholder="Tìm kiếm ..."
                    class="search-input"
                  />
                  <button type="submit" class="search-button" title="Tìm kiếm ">
                    <i class="fas fa-search"></i>
                  </button>
                </form>
              </li>
              
              
              <!-- Đăng nhập -->
              <li>
                <?php if ($is_logged_in): ?>
                    <!-- Hiển thị avatar và menu nếu đã đăng nhập -->
                    <div class="user-profile">
                      
                        <img src="https://web.nvnstatic.net/tp/T0295/img/icon-header-1.png?v=9" alt="Avatar"  onclick="toggleProfileMenu()">
                        <div id="profile-menu" class="profile-menu">
                            <a href="page/profile.php">Xem hồ sơ</a>
                            <a href="page/my_appointments.php">Lịch sử tiêm</a>
                            <?php if($_SESSION['role'] == 'staff' || $_SESSION['role'] == 'admin'):?>
                              <a href="staff/staff_dashboard.php">Lịch hẹn</a>
                            <?php endif;?>
                            <a href="auth/signout.php">Đăng xuất</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Hiển thị nút đăng nhập nếu chưa đăng nhập -->
                    <a class="user" href="auth/signin.php" title="Đăng nhập">
                      <i class="fa-solid fa-user"></i>
                    </a>
                <?php endif; ?>

              </li>
              
            </ul>
          </div>
        </div>
      </div>
    </header>
<!-- <script src="assets/js/scripts.js"></script> -->
