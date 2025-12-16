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

$userId = $_GET['user_id'] ?? null;
if (!$userId || !is_numeric($userId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID пользователя']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userFullName = $stmt->fetchColumn();

    if (!$userFullName) {
        http_response_code(404);
        echo json_encode(['error' => 'Пользователь не найден']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT DISTINCT
            c.id,
            c.title,
            c.description,
            c.author,
            CASE 
                WHEN c.author = ? THEN 1
                ELSE 0
            END AS is_author,
            COALESCE(progress.completed, 0) AS completed_lessons,
            COALESCE(progress.total, 0) AS total_lessons
        FROM courses c
        LEFT JOIN (
            SELECT 
                l.course_id,
                COUNT(ulp.lesson_id) AS completed,
                (SELECT COUNT(*) FROM lessons WHERE course_id = l.course_id) AS total
            FROM user_lesson_progress ulp
            JOIN lessons l ON ulp.lesson_id = l.id
            WHERE ulp.user_id = ?
            GROUP BY l.course_id
        ) progress ON c.id = progress.course_id
        WHERE c.author = ?
           OR c.id IN (
                SELECT DISTINCT l2.course_id
                FROM user_lesson_progress ulp2
                JOIN lessons l2 ON ulp2.lesson_id = l2.id
                WHERE ulp2.user_id = ?
              )
        ORDER BY c.created_at DESC
    ");

    $stmt->execute([$userFullName, $userId, $userFullName, $userId]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT id, message, is_read, created_at
        FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'courses' => $courses,
        'notifications' => $notifications
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Dashboard error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить данные']);
}