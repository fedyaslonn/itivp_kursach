<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$topic = $_GET['topic'] ?? null;
$level = $_GET['level'] ?? null;
$is_admin = isset($_GET['is_admin']) && $_GET['is_admin'] === '1';

$sql = "SELECT id, title, description, author, topic, level, price, currency, is_blocked FROM courses WHERE 1=1";
$params = [];

if (!$is_admin) {
    $sql .= " AND is_blocked = 0";
}

if ($topic) {
    $sql .= " AND topic = ?";
    $params[] = $topic;
}

if ($level) {
    $sql .= " AND level = ?";
    $params[] = $level;
}

$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courses as &$course) {
        $course['price'] = (float)$course['price'];
        $course['is_blocked'] = (bool)$course['is_blocked'];
    }

    echo json_encode($courses, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Courses API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить курсы']);
}