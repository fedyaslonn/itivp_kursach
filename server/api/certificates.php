<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

$userId = 1;
try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.issued_at,
            c.certificate_code,
            crs.title AS course_title,
            crs.description AS course_description
        FROM certificates c
        INNER JOIN courses crs ON c.course_id = crs.id
        WHERE c.user_id = ?
        ORDER BY c.issued_at DESC
    ");
    $stmt->execute([$userId]);
    $certificates = $stmt->fetchAll();

    echo json_encode($certificates, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Certificates API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить сертификаты']);
}