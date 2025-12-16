<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

$input = file_get_contents('php://input');
error_log("Raw input: " . $input);

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON decode error: " . json_last_error_msg());
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный JSON', 'debug' => json_last_error_msg()]);
    exit;
}

$course_id = $data['course_id'] ?? null;
$author_id = $data['author_id'] ?? null; 
$rating = $data['rating'] ?? 5;
$comment = trim($data['comment'] ?? '');

error_log("Parsed data: course_id=$course_id, author_id=$author_id, rating=$rating");

if (!$course_id || !is_numeric($course_id) || !$author_id || !is_numeric($author_id)) {
    error_log("Validation failed: course_id or author_id invalid");
    http_response_code(400);
    echo json_encode(['error' => 'Некорректные данные', 'debug' => ['course_id' => $course_id, 'author_id' => $author_id]]);
    exit;
}

if (empty($comment) || strlen($comment) < 5) {
    error_log("Validation failed: comment too short");
    http_response_code(400);
    echo json_encode(['error' => 'Комментарий слишком короткий (минимум 5 символов)']);
    exit;
}

if (!in_array((int)$rating, [1,2,3,4,5])) {
    $rating = 5;
}

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    error_log("Checking user with ID: $author_id");
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ?");
    $stmt->execute([$author_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        error_log("User not found with ID: $author_id");
        http_response_code(404);
        echo json_encode(['error' => 'Пользователь не найден', 'debug' => ['author_id' => $author_id]]);
        exit;
    }

    error_log("Found user: " . json_encode($user));

    $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    if (!$stmt->fetch()) {
        error_log("Course not found with ID: $course_id");
        http_response_code(404);
        echo json_encode(['error' => 'Курс не найден']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE course_id = ? AND author_id = ?");
    $stmt->execute([$course_id, $author_id]);
    if ($stmt->fetch()) {
        error_log("User $author_id already reviewed course $course_id");
        http_response_code(409);
        echo json_encode(['error' => 'Вы уже оставляли отзыв на этот курс']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO reviews (course_id, author_id, author_name, rating, comment, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $result = $stmt->execute([
        $course_id, 
        $author_id,           
        $user['full_name'], 
        $rating, 
        $comment
    ]);

    if ($result) {
        $review_id = $pdo->lastInsertId();
        error_log("Review added successfully with ID: $review_id");
        echo json_encode([
            'message' => 'Отзыв успешно добавлен',
            'review_id' => $review_id
        ]);
    } else {
        throw new Exception("Failed to execute insert statement");
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Ошибка базы данных',
        'debug' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Ошибка сервера',
        'debug' => $e->getMessage()
    ]);
}