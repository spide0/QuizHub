<?php
require_once '../php/config.php';
requireRole('student');

$conn = getDBConnection();
$studentId = getUserId();
$attemptId = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : 0;

if ($attemptId == 0) {
    header('Location: dashboard.php');
    exit();
}

// Get attempt details with quiz and course info
$stmt = $conn->prepare("
    SELECT 
        qa.*,
        q.title as quiz_title,
        q.duration_minutes,
        c.course_name,
        u.full_name as teacher_name
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN courses c ON q.course_id = c.id
    JOIN users u ON c.teacher_id = u.id
    WHERE qa.id = ? AND qa.student_id = ?
");
$stmt->bind_param("ii", $attemptId, $studentId);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    header('Location: dashboard.php');
    exit();
}

// Get question details and student answers
$stmt = $conn->prepare("
    SELECT 
        q.*,
        sa.selected_answer,
        sa.is_correct
    FROM questions q
    LEFT JOIN student_answers sa ON q.id = sa.question_id AND sa.attempt_id = ?
    WHERE q.quiz_id = ?
    ORDER BY q.question_number
");
$stmt->bind_param("ii", $attemptId, $attempt['quiz_id']);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get cheat logs
$stmt = $conn->prepare("
    SELECT * FROM cheat_logs 
    WHERE attempt_id = ? 
    ORDER BY detected_at
");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$cheatLogs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Result - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Student</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my-courses.php">My Courses</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-info">👤 <?php echo getUserName(); ?></span>
            <a href="../php/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1><?php echo htmlspecialchars($attempt['quiz_title']); ?> - Results</h1>
        <p class="text-muted"><?php echo htmlspecialchars($attempt['course_name']); ?> by <?php echo htmlspecialchars($attempt['teacher_name']); ?></p>
    </div>

    <!-- Score Summary -->
    <div class="card">
        <div class="card-header">
            <h3>Your Score</h3>
        </div>
        <div class="card-body">
            <div style="text-align: center; padding: 30px;">
                <h2 style="font-size: 3em; color: #4A90E2; margin: 20px 0;">
                    <?php echo (int)$attempt['score']; ?> / <?php echo (int)$attempt['total_marks']; ?>
                </h2>
                <div style="font-size: 2em; font-weight: bold; color: <?php echo $attempt['percentage'] >= 60 ? '#28A745' : '#DC3545'; ?>; margin: 15px 0;">
                    <?php echo number_format($attempt['percentage'], 1); ?>%
                </div>
                <p style="font-size: 1.1em; margin-top: 20px;">
                    <?php if ($attempt['percentage'] >= 60): ?>
                        <span style="color: #28A745;">✓ PASSED</span>
                    <?php else: ?>
                        <span style="color: #DC3545;">✗ FAILED</span>
                    <?php endif; ?>
                </p>
                <p style="color: #666; margin-top: 10px;">
                    Submitted: <?php echo formatDateTime($attempt['end_time']); ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Anti-Cheat Status -->
    <?php if ($attempt['status'] === 'flagged' || $attempt['tab_switch_count'] > 0 || $attempt['copy_paste_count'] > 0): ?>
    <div class="card mt-3">
        <div class="card-header">
            <h3>⚠️ Anti-Cheat Report</h3>
        </div>
        <div class="card-body">
            <div style="background: #FFF3CD; padding: 15px; border-radius: 8px; border-left: 4px solid #FFC107;">
                <?php if ($attempt['status'] === 'flagged'): ?>
                    <p style="color: #856404; margin: 10px 0;"><strong>Status:</strong> FLAGGED - Suspicious activity detected</p>
                <?php endif; ?>
                <p style="margin: 10px 0;"><strong>Tab Switches:</strong> <?php echo (int)$attempt['tab_switch_count']; ?></p>
                <p style="margin: 10px 0;"><strong>Copy/Paste Attempts:</strong> <?php echo (int)$attempt['copy_paste_count']; ?></p>
                <p style="margin: 10px 0;"><strong>Warnings Issued:</strong> <?php echo (int)$attempt['warning_count']; ?>/3</p>
                
                <?php if (count($cheatLogs) > 0): ?>
                    <hr style="margin: 15px 0;">
                    <h4>Violation Log:</h4>
                    <ul style="margin: 10px 0; padding-left: 20px;">
                        <?php foreach ($cheatLogs as $log): ?>
                            <li style="margin: 8px 0;">
                                <strong><?php echo ucwords(str_replace('_', ' ', htmlspecialchars($log['cheat_type']))); ?></strong>
                                - <?php echo formatDateTime($log['detected_at']); ?>
                                <br><small style="color: #666;">
                                    <?php echo htmlspecialchars($log['description']); ?>
                                </small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Questions Review -->
    <div class="card mt-3">
        <div class="card-header">
            <h3>Answer Review</h3>
        </div>
        <div class="card-body">
            <?php foreach ($questions as $index => $question): ?>
                <div style="border: 1px solid #ddd; padding: 20px; margin-bottom: 15px; border-radius: 8px;">
                    <h4>Question <?php echo $index + 1; ?> (<?php echo (int)$question['marks']; ?> marks)</h4>
                    <p style="margin: 15px 0; font-size: 1.05em;">
                        <?php echo htmlspecialchars($question['question_text']); ?>
                    </p>
                    
                    <div style="margin: 15px 0;">
                        <?php 
                        $options = ['A' => $question['option_a'], 'B' => $question['option_b'], 
                                    'C' => $question['option_c'], 'D' => $question['option_d']];
                        ?>
                        <?php foreach ($options as $key => $value): ?>
                            <div style="padding: 10px; margin: 5px 0; border-left: 4px solid #ddd; 
                                        <?php 
                                        if ($key === $question['correct_answer']) {
                                            echo 'background: #D4EDDA; border-left-color: #28A745;';
                                        } elseif ($key === $question['selected_answer'] && $key !== $question['correct_answer']) {
                                            echo 'background: #F8D7DA; border-left-color: #DC3545;';
                                        }
                                        ?>">
                                <strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($value); ?>
                                
                                <?php if ($key === $question['correct_answer']): ?>
                                    <span style="color: #28A745; font-weight: bold; margin-left: 10px;">✓ Correct Answer</span>
                                <?php elseif ($key === $question['selected_answer']): ?>
                                    <span style="color: #DC3545; font-weight: bold; margin-left: 10px;">✗ Your Answer</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="text-align: center; padding: 30px 0;">
        <a href="dashboard.php" class="btn btn-primary btn-lg">Back to Dashboard</a>
        <a href="../php/download-result.php?attempt_id=<?php echo $attemptId; ?>" class="btn btn-info btn-lg" style="margin-left: 10px;">
            Download Report
        </a>
    </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
