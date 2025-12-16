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


if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                r.id,
                r.reporter_id,
                r.target_type,
                r.target_id,
                r.reason,
                r.status,
                r.created_at,
                u.full_name AS reporter_name,
                CASE 
                    WHEN r.target_type = 'course' THEN c.title
                    WHEN r.target_type = 'review' THEN rv.comment
                END AS target_content,
                CASE 
                    WHEN r.target_type = 'course' THEN c.author
                    WHEN r.target_type = 'review' THEN u2.full_name
                END AS target_author
            FROM reports r
            JOIN users u ON r.reporter_id = u.id
            LEFT JOIN courses c ON r.target_type = 'course' AND r.target_id = c.id
            LEFT JOIN reviews rv ON r.target_type = 'review' AND r.target_id = rv.id
            LEFT JOIN users u2 ON rv.user_id = u2.id
            WHERE r.status = 'pending'
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        $reports = $stmt->fetchAll();

        echo json_encode($reports, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        error_log('Admin reports GET error: ' . $e->getMessage());
        echo json_encode(['error' => 'Не удалось загрузить жалобы']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $reportId = $input['reportId'] ?? null;
    $action = $input['action'] ?? null; // 'approve' или 'dismiss'

    if (!$reportId || !in_array($action, ['approve', 'dismiss'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Некорректные данные']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Получаем данные жалобы
        $stmt = $pdo->prepare("SELECT target_type, target_id FROM reports WHERE id = ?");
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if (!$report) {
            throw new Exception('Жалоба не найдена');
        }

        if ($action === 'approve') {
            // Удаляем целевой объект
            if ($report['target_type'] === 'course') {
                $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$report['target_id']]);
            } elseif ($report['target_type'] === 'review') {
                $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$report['target_id']]);
            }
        }

        // Обновляем статус жалобы
        $status = $action === 'approve' ? 'reviewed' : 'dismissed';
        $pdo->prepare("UPDATE reports SET status = ?, reviewed_at = NOW() WHERE id = ?")
             ->execute([$status, $reportId]);

        $pdo->commit();
        echo json_encode(['message' => 'Жалоба обработана']);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        error_log('Admin reports POST error: ' . $e->getMessage());
        echo json_encode(['error' => 'Ошибка при обработке жалобы']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается']);