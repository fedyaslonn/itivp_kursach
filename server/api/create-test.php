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

$courseId = $input['courseId'] ?? null;
$title = trim($input['title'] ?? '');
$description = trim($input['description'] ?? '');
$questions = $input['questions'] ?? [];

if (!$courseId || !is_numeric($courseId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID курса']);
    exit;
}

if (!$title) {
    http_response_code(400);
    echo json_encode(['error' => 'Название теста обязательно']);
    exit;
}

if (empty($questions)) {
    http_response_code(400);
    echo json_encode(['error' => 'Тест должен содержать хотя бы один вопрос']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO tests (course_id, title, description) VALUES (?, ?, ?)");
    $stmt->execute([$courseId, $title, $description]);
    $testId = $pdo->lastInsertId();

    foreach ($questions as $q) {
        $qText = trim($q['text'] ?? '');
        $qType = in_array($q['type'], ['single', 'multiple']) ? $q['type'] : 'single';
        $answers = $q['answers'] ?? [];

        if (!$qText || empty($answers)) continue;

        $stmt = $pdo->prepare("INSERT INTO questions (test_id, question_text, question_type) VALUES (?, ?, ?)");
        $stmt->execute([$testId, $qText, $qType]);
        $questionId = $pdo->lastInsertId();

        foreach ($answers as $ans) {
            $ansText = trim($ans['text'] ?? '');
            $isCorrect = !empty($ans['isCorrect']);
            if ($ansText) {
                $stmt = $pdo->prepare("INSERT INTO answers (question_id, answer_text, is_correct) VALUES (?, ?, ?)");
                $stmt->execute([$questionId, $ansText, $isCorrect]);
            }
        }
    }

    $pdo->commit();
    echo json_encode(['message' => 'Тест успешно создан', 'testId' => $testId]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    error_log('Create test error: ' . $e->getMessage());
    echo json_encode(['error' => 'Не удалось создать тест']);
}