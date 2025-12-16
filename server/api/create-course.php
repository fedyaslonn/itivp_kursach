<?php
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

$input = json_decode(file_get_contents('php://input'), true);

$user_id = (int)($input['user_id'] ?? 0);
$title = trim($input['title'] ?? '');
$description = trim($input['description'] ?? '');
$topic = trim($input['topic'] ?? 'Общее');
$level = in_array($input['level'], ['beginner', 'intermediate', 'advanced']) 
    ? $input['level'] 
    : 'beginner';

$price = 0;
if (isset($input['price']) && is_numeric($input['price'])) {
    $price = max(0, (float)$input['price']);
}

$currency = $input['currency'] ?? 'RUB';
$allowedCurrencies = ['RUB', 'USD', 'EUR'];
if (!in_array($currency, $allowedCurrencies)) {
    $currency = 'RUB';
}

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Пользователь не авторизован']);
    exit;
}

if (!$title) {
    http_response_code(400);
    echo json_encode(['error' => 'Название курса обязательно']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $authorName = $stmt->fetchColumn();

    if (!$authorName) {
        http_response_code(403);
        echo json_encode(['error' => 'Автор не найден']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO courses (title, description, author, topic, level, price, currency)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $description, $authorName, $topic, $level, $price, $currency]);

    echo json_encode([
        'message' => 'Курс успешно создан',
        'courseId' => $pdo->lastInsertId()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Create course error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось создать курс']);
}