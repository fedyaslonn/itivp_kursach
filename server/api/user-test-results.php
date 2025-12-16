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

$user_id = $_GET['user_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$user_id || !is_numeric($user_id) || !$course_id || !is_numeric($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные параметры']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT tr.test_id, tr.score, tr.max_score, tr.percentage
        FROM test_results tr
        JOIN tests t ON tr.test_id = t.id
        WHERE tr.user_id = ? AND t.course_id = ?
    ");
    $stmt->execute([$user_id, $course_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('User test results error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить результаты']);
}