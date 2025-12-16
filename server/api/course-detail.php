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

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid course ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, title, description, author, topic, level FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $course = $stmt->fetch();

    if (!$course) {
        http_response_code(404);
        echo json_encode(['error' => 'Course not found']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT title, content FROM lessons WHERE course_id = ? ORDER BY order_num");
    $stmt->execute([$id]);
    $lessons = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT author_name, rating, comment, created_at FROM reviews WHERE course_id = ? ORDER BY created_at DESC");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll();

    $is_enrolled = false;
    $user_id = $_GET['user_id'] ?? null;
    if ($user_id && is_numeric($user_id)) {
        $stmt = $pdo->prepare("SELECT 1 FROM user_courses WHERE user_id = ? AND course_id = ?");
        $stmt->execute([(int)$user_id, (int)$id]);
        $is_enrolled = (bool)$stmt->fetch();
    }

    $tests = [];
    $stmt = $pdo->prepare("
        SELECT 
            t.id, 
            t.title,
            tr.score, 
            tr.max_score, 
            tr.percentage,
            CASE WHEN tr.id IS NOT NULL THEN 1 ELSE 0 END as has_result
        FROM tests t
        LEFT JOIN test_results tr 
            ON t.id = tr.test_id AND tr.user_id = ?
        WHERE t.course_id = ?
        ORDER BY t.id
    ");
    $stmt->execute([$user_id ?? 0, (int)$id]);
    $rawTests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rawTests as $t) {
        $test = [
            'id' => (int)$t['id'],
            'title' => $t['title'],
            'has_result' => false
        ];

        if ($t['has_result']) {
            $test['has_result'] = true;
            $test['score'] = (int)$t['score'];
            $test['maxScore'] = (int)$t['max_score'];
            $test['percentage'] = (int)$t['percentage'];
            $test['passed'] = $test['percentage'] >= 70;
        }

        $tests[] = $test;
    }

    echo json_encode([
        'course' => $course,
        'lessons' => $lessons,
        'tests' => $tests,
        'reviews' => $reviews,
        'is_enrolled' => $is_enrolled
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    error_log('Course detail API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch course details']);
}