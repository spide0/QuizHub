<?php
require_once '../php/config.php';
requireRole('student');

header('Content-Type: application/json');

$conn = getDBConnection();
$studentId = getUserId();

$attemptId = isset($_POST['attempt_id']) ? intval($_POST['attempt_id']) : 0;
$quizId = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
$autoSubmit = isset($_POST['auto_submit']) ? $_POST['auto_submit'] === '1' : false;

if ($attemptId == 0 || $quizId == 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
}

// Verify attempt belongs to student
$stmt = $conn->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND student_id = ? AND quiz_id = ?");
$stmt->bind_param("iii", $attemptId, $studentId, $quizId);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    jsonResponse(['success' => false, 'message' => 'Invalid attempt']);
}

// Calculate score
$stmt = $conn->prepare("
    SELECT 
        SUM(CASE WHEN is_correct = 1 THEN q.marks ELSE 0 END) as score,
        COUNT(*) as answered
    FROM student_answers sa
    JOIN questions q ON sa.question_id = q.id
    WHERE sa.attempt_id = ?
");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

$score = $result['score'] ?? 0;
$totalMarks = $attempt['total_marks'];
$percentage = calculatePercentage($score, $totalMarks);

// Determine status based on cheat detection
$status = 'completed';
$tabSwitchCount = intval($attempt['tab_switch_count'] ?? 0);
$copyPasteCount = intval($attempt['copy_paste_count'] ?? 0);
$warningCount = intval($attempt['warning_count'] ?? 0);

if ($tabSwitchCount > 5 || $copyPasteCount > 3 || $warningCount >= 3) {
    $status = 'flagged';
}

// Update attempt with final stats
$stmt = $conn->prepare("
    UPDATE quiz_attempts 
    SET score = ?, percentage = ?, status = ?, end_time = NOW() 
    WHERE id = ?
");
$stmt->bind_param("idsi", $score, $percentage, $status, $attemptId);
if (!$stmt->execute()) {
    jsonResponse(['success' => false, 'message' => 'Failed to update attempt']);
}
$stmt->close();

// Log activity
logActivity($conn, $studentId, 'quiz_submit', "Submitted quiz ID: $quizId, Score: $score/$totalMarks, Status: $status");

$conn->close();

// Return JSON response
jsonResponse([
    'success' => true,
    'message' => 'Quiz submitted successfully',
    'score' => $score,
    'total_marks' => $totalMarks,
    'percentage' => $percentage,
    'status' => $status
]);
?>
