<?php
$cssContent = '';
$projectRoot = realpath(__DIR__ . '/../'); // Lùi 1 cấp nếu đang ở /admin
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot));

foreach ($rii as $file) {
    if ($file->isDir()) continue;

    $filePath = $file->getPathname();
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);

    if ($ext === 'php') {
        echo "🔍 Đang kiểm tra file: $filePath<br>";

        $html = @file_get_contents($filePath);
        if ($html === false) {
            echo "<span style='color:red'>⚠️ Không thể đọc file: $filePath</span><br>";
            continue;
        }

        // Tìm CSS trong <style>...</style>
        if (preg_match_all('/<style.*?>(.*?)<\/style>/is', $html, $matches)) {
            foreach ($matches[1] as $css) {
                $cssContent .= "\n/* CSS từ: $filePath */\n" . $css . "\n";
            }
        }

        // Tìm file CSS được link
        if (preg_match_all('/<link.*?href=["\'](.*?\.css)["\'].*?>/i', $html, $matches)) {
            foreach ($matches[1] as $cssPath) {
                $fullCssPath = realpath($projectRoot . '/' . $cssPath);
                if ($fullCssPath && file_exists($fullCssPath)) {
                    echo "✅ Đang gộp file CSS ngoài: $cssPath<br>";
                    $cssContent .= "\n/* Gộp từ file: $cssPath */\n" . file_get_contents($fullCssPath) . "\n";
                } else {
                    echo "<span style='color:orange'>⚠️ Không tìm thấy CSS ngoài: $cssPath</span><br>";
                }
            }
        }
    }
}

file_put_contents(__DIR__ . '/all_styles.css', $cssContent);
echo "<br><strong style='color:green'>✅ Đã gom toàn bộ CSS vào all_styles.css</strong>";
?>
