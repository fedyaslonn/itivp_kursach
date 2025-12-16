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

$stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = 1");
$stmt->execute();
$authorName = $stmt->fetchColumn();

if (!$authorName) {
    http_response_code(403);
    echo json_encode(['error' => 'Автор не найден']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, title, description, topic, level, created_at
        FROM courses
        WHERE author = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$authorName]);
    $courses = $stmt->fetchAll();

    echo json_encode($courses, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Author courses API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить курсы']);
}