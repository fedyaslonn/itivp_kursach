<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

$input = json_decode(file_get_contents('php://input'), true);

$user_id = null;
$courseId = null;

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
    case 'PUT':
        $user_id = (int)($input['user_id'] ?? 0);
        $courseId = (int)($input['courseId'] ?? 0);
        break;

    case 'GET':
    case 'DELETE':
        $user_id = (int)($_GET['user_id'] ?? 0);
        $courseId = (int)($_GET['courseId'] ?? $_GET['lessonId'] ?? 0);
        break;
}

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

$stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$authorName = $stmt->fetchColumn();

if (!$authorName) {
    http_response_code(403);
    echo json_encode(['error' => 'Пользователь не найден']);
    exit;
}

function isCourseOwnedByAuthor($pdo, $courseId, $authorName) {
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND author = ?");
    $stmt->execute([$courseId, $authorName]);
    return (bool)$stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$courseId || !is_numeric($courseId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректный ID курса']);
        exit;
    }

    if (!isCourseOwnedByAuthor($pdo, $courseId, $authorName)) {
        http_response_code(403);
        echo json_encode(['error' => 'Курс не найден или недоступен']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, title, content, order_num
            FROM lessons
            WHERE course_id = ?
            ORDER BY order_num, id
        ");
        $stmt->execute([$courseId]);
        $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($lessons, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка загрузки уроков']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if (!$courseId || !$title) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректные данные: courseId и title обязательны']);
        exit;
    }

    if (!isCourseOwnedByAuthor($pdo, $courseId, $authorName)) {
        http_response_code(403);
        echo json_encode(['error' => 'Нет доступа к курсу']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT MAX(order_num) as max_order FROM lessons WHERE course_id = ?");
        $stmt->execute([$courseId]);
        $maxOrder = (int)$stmt->fetchColumn();
        $newOrder = $maxOrder + 1;

        $stmt = $pdo->prepare("
            INSERT INTO lessons (course_id, title, content, order_num)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$courseId, $title, $content, $newOrder]);

        echo json_encode([
            'message' => 'Урок добавлен',
            'lesson' => [
                'id' => $pdo->lastInsertId(),
                'title' => $title,
                'content' => $content,
                'order_num' => $newOrder
            ]
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка добавления урока']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $lessonId = (int)($input['id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if (!$lessonId || !$title) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректные данные: id и title обязательны']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT l.id
            FROM lessons l
            JOIN courses c ON l.course_id = c.id
            WHERE l.id = ? AND c.author = ?
        ");
        $stmt->execute([$lessonId, $authorName]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Урок не найден или недоступен']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE lessons
            SET title = ?, content = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $content, $lessonId]);

        echo json_encode(['message' => 'Урок обновлён']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка обновления урока']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $lessonId = (int)($_GET['lessonId'] ?? 0);

    if (!$lessonId) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректный ID урока']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT l.id
            FROM lessons l
            JOIN courses c ON l.course_id = c.id
            WHERE l.id = ? AND c.author = ?
        ");
        $stmt->execute([$lessonId, $authorName]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['error' => 'Урок не найден или недоступен']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ?");
        $stmt->execute([$lessonId]);

        echo json_encode(['message' => 'Урок удалён']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка удаления урока']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается']);