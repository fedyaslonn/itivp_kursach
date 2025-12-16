<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

try {
    $users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $courses = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    
    $pendingReviews = 0;
    try {
        $pendingReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    } catch (Exception $e) {
        $pendingReviews = 0;
    }

    $stmt = $pdo->query("SELECT id, full_name, email, created_at, is_blocked FROM users ORDER BY created_at DESC LIMIT 10");
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT id, title, author, created_at 
        FROM courses 
        WHERE title LIKE '%Тест%' OR author = '' OR author IS NULL
        ORDER BY created_at DESC
    ");
    $flaggedCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pendingReviewsList = [];
    try {
        $stmt = $pdo->prepare("
            SELECT r.id, r.comment, r.created_at, u.full_name AS user_name, c.title AS course_title
            FROM reviews r
            JOIN users u ON r.user_id = u.id
            JOIN courses c ON r.course_id = c.id
            WHERE r.is_approved = 0
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        $pendingReviewsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $pendingReviewsList = [];
    }

    echo json_encode([
        'stats' => [
            'users' => $users,
            'courses' => $courses,
            'pendingReviews' => $pendingReviews
        ],
        'recentUsers' => $recentUsers,
        'flaggedCourses' => $flaggedCourses,
        'pendingReviews' => $pendingReviewsList
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Admin dashboard error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось загрузить панель администратора']);
}