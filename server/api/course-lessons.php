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

$courseId = $_GET['id'] ?? null;
$userId = $_GET['user_id'] ?? null;

if (!$courseId || !is_numeric($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID курса']);
    exit;
}

try {
    // Получаем информацию о курсе
    $stmt = $pdo->prepare("SELECT id, title, description, author, topic, level FROM courses WHERE id = ?");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        http_response_code(404);
        echo json_encode(['error' => 'Курс не найден']);
        exit;
    }

    // Получаем уроки курса
    $stmt = $pdo->prepare("SELECT id, title, content FROM lessons WHERE course_id = ? ORDER BY id");
    $stmt->execute([$courseId]);
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $completedLessonIds = [];
    if ($userId && is_numeric($userId)) {
        $stmt = $pdo->prepare("
            SELECT lesson_id 
            FROM user_lesson_progress 
            WHERE user_id = ? AND lesson_id IN (
                SELECT id FROM lessons WHERE course_id = ?
            )
        ");
        $stmt->execute([$userId, $courseId]);
        $completedLessonIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $completedLessonIds = array_map('intval', $completedLessonIds);
    }

    echo json_encode([
        'course' => $course,
        'lessons' => $lessons,
        'completed_lesson_ids' => $completedLessonIds
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Course lessons error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить уроки']);
}