<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/db.php';

$user_id = $_GET['user_id'] ?? null;
$test_id = $_GET['test_id'] ?? null;

if (!$user_id || !is_numeric($user_id) || !$test_id || !is_numeric($test_id)) {
    echo json_encode(['alreadyPassed' => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT score, max_score, percentage
        FROM test_results
        WHERE user_id = ? AND test_id = ?
    ");
    $stmt->execute([(int)$user_id, (int)$test_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo json_encode([
            'alreadyPassed' => true,
            'score' => (int)$result['score'],
            'maxScore' => (int)$result['max_score'],
            'percentage' => (int)$result['percentage']
        ]);
    } else {
        echo json_encode(['alreadyPassed' => false]);
    }
} catch (Exception $e) {
    error_log('User test result check error: ' . $e->getMessage());
    echo json_encode(['alreadyPassed' => false]);
}