<?php
require_once '../config.php';
requireRole('student');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$attemptId = isset($data['attempt_id']) ? intval($data['attempt_id']) : 0;
$questionId = isset($data['question_id']) ? intval($data['question_id']) : 0;
$answer = isset($data['answer']) ? $data['answer'] : '';

if ($attemptId == 0 || $questionId == 0 || empty($answer)) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
}

$conn = getDBConnection();

// Verify attempt belongs to student
$stmt = $conn->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND student_id = ? AND status = 'in_progress'");
$stmt->bind_param("ii", $attemptId, getUserId());
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    $conn->close();
    jsonResponse(['success' => false, 'message' => 'Invalid attempt']);
}

// Get correct answer
$stmt = $conn->prepare("SELECT correct_answer FROM questions WHERE id = ?");
$stmt->bind_param("i", $questionId);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();
$stmt->close();

$isCorrect = ($answer == $question['correct_answer']) ? 1 : 0;

// Check if answer already exists
$stmt = $conn->prepare("SELECT * FROM student_answers WHERE attempt_id = ? AND question_id = ?");
$stmt->bind_param("ii", $attemptId, $questionId);
$stmt->execute();
$existingAnswer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingAnswer) {
    // Update existing answer
    $stmt = $conn->prepare("UPDATE student_answers SET selected_answer = ?, is_correct = ? WHERE id = ?");
    $stmt->bind_param("sii", $answer, $isCorrect, $existingAnswer['id']);
    $stmt->execute();
    $stmt->close();
} else {
    // Insert new answer
    $stmt = $conn->prepare("INSERT INTO student_answers (attempt_id, question_id, selected_answer, is_correct) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iisi", $attemptId, $questionId, $answer, $isCorrect);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

jsonResponse(['success' => true, 'message' => 'Answer saved']);
?>
