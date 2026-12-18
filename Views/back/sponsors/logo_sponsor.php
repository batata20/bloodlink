<?php
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../Controllers/SponsorC.php';
AuthC::requireRole('admin');

try {
    $logo = (new SponsorC())->getLogo((int) ($_GET['id'] ?? 0), false);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit;
}
if (!$logo || !in_array($logo['logo_mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $logo['logo_mime']);
header('Content-Length: ' . strlen($logo['logo_data']));
header('Cache-Control: private, no-store');
echo $logo['logo_data'];
