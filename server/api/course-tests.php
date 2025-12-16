<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/db.php';

$course_id = $_GET['course_id'] ?? null;
if (!$course_id || !is_numeric($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid course ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, title FROM tests WHERE course_id = ? ORDER BY id");
    $stmt->execute([$course_id]);
    $tests = $stmt->fetchAll();

    echo json_encode(['tests' => $tests], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load tests']);
}