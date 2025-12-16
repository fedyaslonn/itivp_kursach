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

if (!$user_id || !$course_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные данные']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT author FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();

    if (!$course) {
        http_response_code(404);
        echo json_encode(['error' => 'Курс не найден']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || $user['full_name'] === $course['author']) {
        http_response_code(403);
        echo json_encode(['error' => 'Автор не может записаться на свой курс']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM user_courses WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    if ($stmt->fetch()) {
        echo json_encode(['message' => 'Вы уже записаны на этот курс']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO user_courses (user_id, course_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $course_id]);

    echo json_encode(['message' => 'Вы успешно записались на курс!']);

} catch (Exception $e) {
    http_response_code(500);
    error_log('Enroll error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось записаться на курс']);
}