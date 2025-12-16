<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';

$testId = $_GET['testId'] ?? null;
if (!$testId || !is_numeric($testId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid test ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, title FROM tests WHERE id = ?");
    $stmt->execute([$testId]);
    $test = $stmt->fetch();

    if (!$test) {
        http_response_code(404);
        echo json_encode(['error' => 'Test not found']);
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
                $questions[$qid]['correctAnswerIds'][] = $row['answer_id'];
            }
        }
    }

    $userAnswers = [
        1 => ['1'],       
        2 => ['4', '5']   
    ];

    $total = count($questions);
    $correct = 0;
    $detailed = [];

    foreach ($questions as $q) {
        $qid = $q['id'];
        $userAns = $userAnswers[$qid] ?? [];
        $correctAns = array_map('strval', $q['correctAnswerIds']); // string IDs

        $isCorrect = false;
        if ($q['type'] === 'single') {
            $isCorrect = !empty($userAns) && $userAns[0] === $correctAns[0];
        } else {
            sort($userAns);
            sort($correctAns);
            $isCorrect = $userAns === $correctAns;
        }

        if ($isCorrect) $correct++;

        $detailed[] = [
            'question' => $q['text'],
            'userAnswers' => $userAns,
            'correctAnswers' => $correctAns,
            'answersList' => $q['answers'],
            'isCorrect' => $isCorrect
        ];
    }

    echo json_encode([
        'test' => $test,
        'score' => $correct,
        'maxScore' => $total,
        'percentage' => round(($correct / $total) * 100),
        'details' => $detailed
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    error_log('Test result API error: ' . $e->getMessage());
    echo json_encode(['error' => 'Failed to load results']);
}   