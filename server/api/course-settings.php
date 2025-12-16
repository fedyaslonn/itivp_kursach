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

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $courseId = $_GET['id'] ?? null;

    if (!$courseId || !is_numeric($courseId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректный ID курса']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT 
                is_public,
                price,
                currency
            FROM courses
            WHERE id = ?
        ");
        $stmt->execute([$courseId]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$course) {
            http_response_code(404);
            echo json_encode(['error' => 'Курс не найден']);
            exit;
        }

        $course['price'] = (float)$course['price'];

        echo json_encode($course, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        error_log('Course settings GET error: ' . $e->getMessage());
        echo json_encode(['error' => 'Не удалось загрузить настройки']);
    }
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Неверный формат данных']);
        exit;
    }

    $courseId = $input['id'] ?? null;
    if (!$courseId || !is_numeric($courseId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректный ID курса']);
        exit;
    }

    $is_public = isset($input['is_public']) ? (bool)$input['is_public'] : true;
    
    $price = 0;
    if (isset($input['price']) && is_numeric($input['price'])) {
        $price = max(0, (float)$input['price']);
    }

    $currency = $input['currency'] ?? 'RUB';
    $allowedCurrencies = ['RUB', 'USD', 'EUR'];
    if (!in_array($currency, $allowedCurrencies)) {
        $currency = 'RUB';
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE courses
            SET 
                is_public = ?,
                price = ?,
                currency = ?
            WHERE id = ?
        ");
        $result = $stmt->execute([$is_public, $price, $currency, $courseId]);

        if ($result) {
            echo json_encode(['message' => 'Настройки курса успешно сохранены']);
        } else {
            throw new Exception('Ошибка выполнения запроса');
        }
    } catch (Exception $e) {
        http_response_code(500);
        error_log('Course settings UPDATE error: ' . $e->getMessage());
        echo json_encode(['error' => 'Не удалось сохранить настройки']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается']);