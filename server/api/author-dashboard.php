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
        SELECT 
            c.id,
            c.title,
            c.description,
            COUNT(DISTINCT uc.user_id) AS enrolled_count,
            COUNT(DISTINCT CASE WHEN ucp.completed_lessons >= ucp.total_lessons THEN ucp.user_id END) AS completed_count,
            AVG(CASE WHEN ucp.total_lessons > 0 THEN (ucp.completed_lessons / ucp.total_lessons) ELSE 0 END) AS avg_progress
        FROM courses c
        LEFT JOIN user_courses uc ON c.id = uc.course_id
        LEFT JOIN user_course_progress ucp ON c.id = ucp.course_id AND uc.user_id = ucp.user_id
        WHERE c.author = ?
        GROUP BY c.id, c.title, c.description
        ORDER BY c.id DESC
    ");
    $stmt->execute([$authorName]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courses as &$course) {
        $course['avg_progress'] = $course['avg_progress'] ? round($course['avg_progress'] * 100, 1) : 0;
        $course['enrolled_count'] = (int)$course['enrolled_count'];
        $course['completed_count'] = (int)$course['completed_count'];
    }

    echo json_encode([
        'author' => $authorName,
        'courses' => $courses
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Author dashboard error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить панель автора']);
}