<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

error_log("=== submit-test.php запущен ===");
error_log("Метод: " . $_SERVER['REQUEST_METHOD']);
error_log("Данные: " . file_get_contents('php://input'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Метод не поддерживается']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$testId = $input['testId'] ?? null;
$userId = $input['user_id'] ?? null;
$userAnswers = $input['answers'] ?? [];

if (!$testId || !is_numeric($testId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID теста']);
    exit;
}

if (!$userId || !is_numeric($userId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Некорректный ID пользователя']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id FROM test_results WHERE user_id = ? AND test_id = ?");
    $stmt->execute([$userId, $testId]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Вы уже проходили этот тест']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT 
            q.id AS question_id,
            q.question_text,
            q.question_type,
            a.id AS answer_id,
            a.answer_text,
            a.is_correct
        FROM questions q
        LEFT JOIN answers a ON q.id = a.question_id
        WHERE q.test_id = ?
        ORDER BY q.id, a.id
    ");
    $stmt->execute([$testId]);
    $rows = $stmt->fetchAll();

    $questions = [];
    foreach ($rows as $row) {
        $qid = $row['question_id'];
        if (!isset($questions[$qid])) {
            $questions[$qid] = [
                'id' => $qid,
                'text' => $row['question_text'],
                'type' => $row['question_type'],
                'answers' => [],
                'correctAnswerIds' => []
            ];
        }
        if ($row['answer_id']) {
            $questions[$qid]['answers'][] = [
                'id' => $row['answer_id'],
                'text' => $row['answer_text']
            ];
            if ($row['is_correct']) {
                $questions[$qid]['correctAnswerIds'][] = (string)$row['answer_id'];
            }
        }
    }

    $total = count($questions);
    $correct = 0;
    $details = [];

    foreach ($questions as $q) {
        $qid = (string)$q['id'];
        $userAns = isset($userAnswers[$qid]) ? array_map('strval', (array)$userAnswers[$qid]) : [];
        $correctAns = array_map('strval', $q['correctAnswerIds']);

        $isCorrect = false;
        if ($q['type'] === 'single') {
            $isCorrect = count($userAns) === 1 && $userAns[0] === $correctAns[0];
        } else {
            sort($userAns);
            sort($correctAns);
            $isCorrect = $userAns === $correctAns;
        }

        if ($isCorrect) $correct++;

        $details[] = [
            'question' => $q['text'],
            'userAnswers' => $userAns,
            'correctAnswers' => $correctAns,
            'answersList' => $q['answers'],
            'isCorrect' => $isCorrect
        ];
    }

    $percentage = $total > 0 ? round(($correct / $total) * 100) : 0;

    $stmt = $pdo->prepare("
        INSERT INTO test_results (user_id, test_id, score, max_score, percentage, submitted_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$userId, $testId, $correct, $total, $percentage]);

    echo json_encode([
        'score' => $correct,
        'maxScore' => $total,
        'percentage' => $percentage,
        'details' => $details
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Submit test error: ' . $e->getMessage());
    echo json_encode(['error' => 'Ошибка при обработке теста']);
}   