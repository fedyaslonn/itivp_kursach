<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';
$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');

if (!$email) {
    http_response_code(400);
    echo json_encode(['error' => 'Email обязателен']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный email']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['message' => 'Если указанный email зарегистрирован, вы получите инструкции по восстановлению пароля.']);
        exit;
    }

    echo json_encode(['message' => 'Если указанный email зарегистрирован, вы получите инструкции по восстановлению пароля.']);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Forgot password error: ' . $e->getMessage());
    echo json_encode(['error' => 'Произошла ошибка. Попробуйте позже.']);
}