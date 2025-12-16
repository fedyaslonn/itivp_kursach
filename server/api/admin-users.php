<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';


if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("
            SELECT id, full_name, email, created_at
            FROM users
            ORDER BY created_at DESC
        ");
        $users = $stmt->fetchAll();
        echo json_encode($users, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Не удалось загрузить пользователей']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = $input['id'] ?? null;

    if (!$userId || !is_numeric($userId) || $userId == 1) {
        http_response_code(403);
        echo json_encode(['error' => 'Нельзя удалить этого пользователя']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        echo json_encode(['message' => 'Пользователь удалён']);
    } catch (Exception $e) {
        http_response_code(500);
        error_log('Admin delete user error: ' . $e->getMessage());
        echo json_encode(['error' => 'Не удалось удалить пользователя']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается']);