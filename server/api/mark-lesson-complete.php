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

$input = json_decode(file_get_contents('php://input'), true);

$user_id = (int)($input['user_id'] ?? 0);
$course_id = (int)($input['course_id'] ?? 0);
$lesson_id = (int)($input['lesson_id'] ?? 0);

if (!$user_id || !$course_id || !$lesson_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные данные']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM lessons WHERE id = ? AND course_id = ?");
    $stmt->execute([$lesson_id, $course_id]);
    if (!$stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'Урок не найден']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO user_lesson_progress (user_id, lesson_id)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE completed_at = CURRENT_TIMESTAMP
    ");
    $stmt->execute([$user_id, $lesson_id]);

    echo json_encode(['message' => 'Урок отмечен как пройденный']);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Mark lesson error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось сохранить прогресс']);
}