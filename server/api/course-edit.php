<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, PUT, OPTIONS");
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
    echo json_encode(['error' => 'Не авторизован']);
    exit;
}

$courseId = $_GET['id'] ?? null;
if (!$courseId || !is_numeric($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID курса']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, title, description, topic, level
        FROM courses
        WHERE id = ? AND author = ?
    ");
    $stmt->execute([$courseId, $authorName]);
    $course = $stmt->fetch();

    if (!$course) {
        http_response_code(404);
        echo json_encode(['error' => 'Курс не найден или недоступен']);
        exit;
    }

    echo json_encode($course, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Course edit GET error: ' . $e->getMessage());
    echo json_encode(['error' => 'Ошибка загрузки курса']);
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    $courseId = $input['id'] ?? null;
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $topic = trim($input['topic'] ?? 'Общее');
    $level = in_array($input['level'], ['beginner', 'intermediate', 'advanced'])
        ? $input['level']
        : 'beginner';

    if (!$courseId || !is_numeric($courseId) || !$title) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректные данные']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND author = ?");
        $stmt->execute([$courseId, $authorName]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Нет доступа к курсу']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE courses
            SET title = ?, description = ?, topic = ?, level = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $description, $topic, $level, $courseId]);

        echo json_encode(['message' => 'Курс успешно обновлён']);
    } catch (Exception $e) {
        http_response_code(500);
        error_log('Course edit PUT error: ' . $e->getMessage());
        echo json_encode(['error' => 'Ошибка сохранения']);
    }
    exit;
}