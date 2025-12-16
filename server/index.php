<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($uri === '/api/courses' && $method === 'GET') {
    $courses = [
        ['id' => 1, 'title' => 'Введение в программирование', 'description' => 'Основы Python и алгоритмов', 'author' => 'Иван Петров'],
        ['id' => 2, 'title' => 'Веб-разработка с React', 'description' => 'Создание SPA-приложений', 'author' => 'Мария Сидорова']
    ];
    echo json_encode($courses, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Endpoint not found']);
