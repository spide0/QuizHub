<?php
require_once '../config.php';
requireRole('student');

$conn = getDBConnection();
$studentId = getUserId();

$attemptId = isset($_POST['attempt_id']) ? intval($_POST['attempt_id']) : 0;
$quizId = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0;
$autoSubmit = isset($_POST['auto_submit']) ? true : false;

if ($attemptId == 0 || $quizId == 0) {
    if ($autoSubmit) {
        jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
    } else {
        header('Location: ../dashboard.php');
        exit();
    }
}

// Verify attempt belongs to student
$stmt = $conn->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND student_id = ? AND quiz_id = ?");
$stmt->bind_param("iii", $attemptId, $studentId, $quizId);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    if ($autoSubmit) {
        jsonResponse(['success' => false, 'message' => 'Invalid attempt']);
    } else {
        header('Location: ../dashboard.php');
        exit();
    }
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
if ($attempt['tab_switch_count'] > 5 || $attempt['copy_paste_count'] > 3 || $attempt['warning_count'] >= 3) {
    $status = 'flagged';
}

// Update attempt
$stmt = $conn->prepare("
    UPDATE quiz_attempts 
    SET score = ?, percentage = ?, status = ?, end_time = NOW() 
    WHERE id = ?
");
$stmt->bind_param("idsi", $score, $percentage, $status, $attemptId);
$stmt->execute();
$stmt->close();

// Log activity
logActivity($conn, $studentId, 'quiz_submit', "Submitted quiz ID: $quizId, Score: $score/$totalMarks");

$conn->close();

if ($autoSubmit) {
    jsonResponse([
        'success' => true,
        'message' => 'Quiz submitted successfully',
        'score' => $score,
        'total_marks' => $totalMarks,
        'percentage' => $percentage
    ]);
} else {
    header('Location: quiz-result.php?attempt_id=' . $attemptId);
    exit();
}
?>
