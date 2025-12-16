<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$courseId = $input['course_id'] ?? null;

if (!$courseId || !is_numeric($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID курса']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT is_blocked FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    $current = $stmt->fetchColumn();

    if ($current === false) {
        http_response_code(404);
        echo json_encode(['error' => 'Курс не найден']);
        exit;
    }

    $newStatus = ((int)$current === 1) ? 0 : 1;

    $stmt = $pdo->prepare("UPDATE courses SET is_blocked = ? WHERE id = ?");
    $stmt->execute([$newStatus, $courseId]);

    echo json_encode([
        'success' => true,
        'is_blocked' => (bool)$newStatus
    ]);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Toggle course block error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось изменить статус курса']);
}