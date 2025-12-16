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
            c.id, c.title, c.description, c.author, c.topic, c.level,
            uc.enrolled_at
        FROM user_courses uc
        INNER JOIN courses c ON uc.course_id = c.id
        WHERE uc.user_id = ?
        ORDER BY uc.enrolled_at DESC
    ");
    $stmt->execute([$userId]);
    $courses = $stmt->fetchAll();

    echo json_encode($courses, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('MyCourses API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить курсы']);
}