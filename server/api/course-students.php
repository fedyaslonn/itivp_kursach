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

$courseId = $_GET['courseId'] ?? null;
if (!$courseId || !is_numeric($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid course ID']);
    exit;
}


try {
    $stmt = $pdo->prepare("
        SELECT 
            u.id AS user_id,
            u.full_name,
            u.email,
            uc.enrolled_at,
            COALESCE(ucp.completed_lessons, 0) AS completed_lessons,
            COALESCE(ucp.total_lessons, 0) AS total_lessons
        FROM user_courses uc
        INNER JOIN users u ON uc.user_id = u.id
        LEFT JOIN user_course_progress ucp ON uc.user_id = ucp.user_id AND uc.course_id = ucp.course_id
        WHERE uc.course_id = ?
        ORDER BY uc.enrolled_at DESC
    ");
    $stmt->execute([$courseId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $studentIds = array_column($students, 'user_id');
    $studentMap = [];

    foreach ($students as &$student) {
        $student['progress_percent'] = $student['total_lessons'] > 0
            ? round(($student['completed_lessons'] / $student['total_lessons']) * 100, 1)
            : 0;
        $student['test_results'] = [];
        $studentMap[$student['user_id']] = &$student;
    }

    if (!empty($studentIds)) {
        $placeholders = str_repeat('?,', count($studentIds) - 1) . '?';
        $stmt = $pdo->prepare("
            SELECT 
                tr.user_id,
                tr.score,
                tr.max_score,
                tr.submitted_at,
                t.title AS test_title
            FROM test_results tr
            INNER JOIN tests t ON tr.test_id = t.id
            WHERE tr.user_id IN ($placeholders) AND t.course_id = ?
            ORDER BY tr.submitted_at DESC
        ");
        $params = array_merge($studentIds, [$courseId]);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $res) {
            $studentMap[$res['user_id']]['test_results'][] = [
                'test_title' => $res['test_title'],
                'score' => (int)$res['score'],
                'max_score' => (int)$res['max_score'],
                'percentage' => round(($res['score'] / $res['max_score']) * 100, 1),
                'submitted_at' => $res['submitted_at']
            ];
        }
    }

    echo json_encode($students, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Course students API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить статистику студентов']);
}