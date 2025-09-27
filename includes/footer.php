<script src="assets/js/scripts.js"></script>
<?php

// Lấy dữ liệu footer từ bảng `footer`
function getFooterData() {
    $sql = "SELECT * FROM footer WHERE is_active = 1 ORDER BY section, sort_order";
    return executeResult($sql);
}

// Lấy nội dung cấu hình theo section và tiêu đề
function getConfig($footerData, $section, $title) {
    foreach ($footerData as $item) {
        if ($item['type'] === 'config' && $item['section'] === $section && $item['title'] === $title) {
            return $item['content'];
        }
    }
    return '';
}

//  Lấy danh sách item theo section
function getItemsBySection($footerData, $section) {
    return array_filter($footerData, function($item) use ($section) {
        return $item['type'] === 'item' && $item['section'] === $section;
    });
}

//  Gọi dữ liệu footer từ DB
$footerData = getFooterData();

// Lấy cấu hình
$siteName  = getConfig($footerData, 'site', 'site_name') ?: 'Trung Tâm Tiêm Chủng';
$copyright = getConfig($footerData, 'site', 'copyright') ?: '© 2024 Trung Tâm Tiêm Chủng.';

//  Định nghĩa các section cố định
$sections = [
    'about'    => 'Về Chúng Tôi',
    'services' => 'Dịch Vụ',
    'contact'  => 'Liên Hệ',
    'hours'    => 'Giờ Làm Việc'
];

?>

        <!-- footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <?php foreach ($sections as $sectionKey => $sectionTitle): ?>
                    <?php 
                        $items = getItemsBySection($footerData, $sectionKey);
                        if (!empty($items)):
                    ?>
                    <div class="footer-section">
                        <h3><?php echo htmlspecialchars($sectionTitle); ?></h3>
                            
                        <?php if ($sectionKey === 'contact'): ?>
                            <!-- Render contact info với icon -->
                            <?php foreach ($items as $item): ?>
                                <div class="contact-info">
                                    <span>
                                        <?php
                                            switch ($item['title']) {
                                                case 'Địa chỉ':
                                                    echo '📍';
                                                    break;
                                                case 'Hotline':
                                                    echo '📞';
                                                    break;
                                                case 'Email':
                                                    echo '📧';
                                                    break;
                                                default:
                                                    echo '📋';
                                            }
                                        ?>
                                    </span>
                                    <?php if (!empty($item['url'])): ?>
                                        <a href="<?php echo htmlspecialchars($item['url']); ?>">
                                            <?php echo htmlspecialchars($item['content']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span><?php echo htmlspecialchars($item['content']); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                                
                        <?php elseif (($sectionKey === 'hours') ||($sectionKey === 'services') ) :?>
                            <!-- Render giờ làm việc -->
                            <?php foreach ($items as $item): ?>
                                <p <?php echo ($item['title'] === 'Khẩn cấp') ? 'class="emergency"' : ''; ?>>
                                    <?php echo htmlspecialchars($item['title']); ?>
                                    <?php echo htmlspecialchars($item['content']); ?>
                                </p>
                            <?php endforeach; ?>
                                
                        <?php else: ?>
                            <!-- Render links (about, services) -->
                            <ul>
                                <?php foreach ($items as $item): ?>
                                    <li>
                                        <a href="<?php echo htmlspecialchars($item['url']); ?>">
                                            <?php echo htmlspecialchars($item['title']); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>    
            </div>
    
            <div class="footer-bottom">
                <p><?php echo htmlspecialchars($copyright); ?></p>
            </div>
        </div>

    </footer>
  </body>
</html>


