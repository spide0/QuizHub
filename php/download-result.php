<?php
require_once 'config.php';

$attemptId = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : 0;

if ($attemptId == 0) {
    die('Invalid attempt ID');
}

$conn = getDBConnection();

// Get attempt details with all related information
$stmt = $conn->prepare("
    SELECT 
        qa.*,
        q.title as quiz_title,
        q.duration_minutes,
        c.course_name,
        c.course_code,
        u.full_name as student_name,
        u.email as student_email,
        u.username,
        t.full_name as teacher_name
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN courses c ON q.course_id = c.id
    JOIN users u ON qa.student_id = u.id
    JOIN users t ON c.teacher_id = t.id
    WHERE qa.id = ?
");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    die('Attempt not found');
}

// Check authorization
$userId = getUserId();
$userRole = getUserRole();
$authorized = false;

if ($userRole === 'admin') {
    $authorized = true;
} elseif ($userRole === 'teacher' && $attempt['teacher_name']) {
    $authorized = true;
} elseif ($userRole === 'student' && $attempt['student_id'] == $userId) {
    $authorized = true;
}

if (!$authorized) {
    die('You are not authorized to download this result');
}

// Get all questions and answers
$stmt = $conn->prepare("
    SELECT 
        q.question_number,
        q.question_text,
        q.option_a,
        q.option_b,
        q.option_c,
        q.option_d,
        q.correct_answer,
        q.marks,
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

// Generate HTML report
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Quiz Result Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #4A90E2;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #2C3E50;
            margin-bottom: 5px;
        }
        .info-section {
            background: #F8F9FA;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            width: 200px;
        }
        .score-box {
            background: #E3F2FD;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            margin: 20px 0;
        }
        .score-box h2 {
            color: #1976D2;
            font-size: 2.5em;
            margin: 0;
        }
        .question {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            page-break-inside: avoid;
        }
        .question-header {
            font-weight: bold;
            margin-bottom: 10px;
            color: #2C3E50;
        }
        .option {
            padding: 8px;
            margin: 5px 0;
            border-left: 3px solid transparent;
        }
        .option.correct {
            background: #D4EDDA;
            border-left-color: #28A745;
        }
        .option.incorrect {
            background: #F8D7DA;
            border-left-color: #DC3545;
        }
        .option.selected {
            font-weight: bold;
        }
        .cheat-warning {
            background: #FFF3CD;
            border: 2px solid #FFC107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .cheat-log {
            background: #FFE6E6;
            padding: 10px;
            margin: 5px 0;
            border-left: 3px solid #E74C3C;
        }
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 0.9em;
            font-weight: bold;
        }
        .badge-success {
            background: #28A745;
            color: white;
        }
        .badge-danger {
            background: #DC3545;
            color: white;
        }
        .badge-warning {
            background: #FFC107;
            color: black;
        }
        @media print {
            body {
                margin: 20px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎓 QuizHub - Quiz Result Report</h1>
        <p>Anti-Cheating Learning Platform</p>
    </div>

    <div class="info-section">
        <div class="info-row">
            <div class="info-label">Student Name:</div>
            <div>' . htmlspecialchars($attempt['student_name']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Email:</div>
            <div>' . htmlspecialchars($attempt['student_email']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Course:</div>
            <div>' . htmlspecialchars($attempt['course_name']) . ' (' . htmlspecialchars($attempt['course_code']) . ')</div>
        </div>
        <div class="info-row">
            <div class="info-label">Quiz Title:</div>
            <div>' . htmlspecialchars($attempt['quiz_title']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Date Taken:</div>
            <div>' . formatDateTime($attempt['start_time']) . '</div>
        </div>
        <div class="info-row">
            <div class="info-label">Duration:</div>
            <div>' . $attempt['duration_minutes'] . ' minutes</div>
        </div>
    </div>

    <div class="score-box">
        <h2>' . $attempt['score'] . ' / ' . $attempt['total_marks'] . '</h2>
        <p style="font-size: 1.5em; margin: 10px 0;">
            <span class="badge badge-' . ($attempt['percentage'] >= 60 ? 'success' : 'danger') . '">
                ' . number_format($attempt['percentage'], 1) . '%
            </span>
        </p>
        <p>' . ($attempt['percentage'] >= 60 ? '✓ Passed' : '✗ Failed') . '</p>
    </div>
';

// Anti-cheat summary
if ($attempt['tab_switch_count'] > 0 || $attempt['copy_paste_count'] > 0 || $attempt['warning_count'] > 0) {
    $html .= '
    <div class="cheat-warning">
        <h3 style="color: #E74C3C; margin-top: 0;">⚠️ Anti-Cheat Violations Detected</h3>
        <p><strong>Tab Switches:</strong> ' . $attempt['tab_switch_count'] . '</p>
        <p><strong>Copy/Paste Attempts:</strong> ' . $attempt['copy_paste_count'] . '</p>
        <p><strong>Total Warnings:</strong> ' . $attempt['warning_count'] . '</p>
        <p><strong>Status:</strong> <span class="badge badge-warning">' . strtoupper($attempt['status']) . '</span></p>
    </div>
    ';
    
    if (count($cheatLogs) > 0) {
        $html .= '<h3>Detailed Cheat Logs:</h3>';
        foreach ($cheatLogs as $log) {
            $html .= '
            <div class="cheat-log">
                <strong>' . formatDateTime($log['detected_at']) . '</strong> - 
                ' . ucwords(str_replace('_', ' ', $log['cheat_type'])) . '
                ' . ($log['description'] ? ' - ' . htmlspecialchars($log['description']) : '') . '
            </div>
            ';
        }
    }
}

// Questions and answers
$html .= '<h3 style="margin-top: 30px;">Questions and Answers:</h3>';

foreach ($questions as $index => $q) {
    $questionNum = $index + 1;
    $isCorrect = $q['is_correct'] == 1;
    $selected = $q['selected_answer'] ?? 'Not Answered';
    
    $html .= '
    <div class="question">
        <div class="question-header">
            Question ' . $questionNum . ' 
            <span class="badge badge-' . ($isCorrect ? 'success' : 'danger') . '">
                ' . ($isCorrect ? '✓ Correct' : '✗ Incorrect') . ' (' . $q['marks'] . ' marks)
            </span>
        </div>
        <p><strong>' . htmlspecialchars($q['question_text']) . '</strong></p>
        
        <div class="option ' . ($q['correct_answer'] == 'A' ? 'correct' : '') . ' ' . ($selected == 'A' ? 'selected' : '') . '">
            <strong>A.</strong> ' . htmlspecialchars($q['option_a']) . ' ' . ($selected == 'A' ? '(Your Answer)' : '') . '
        </div>
        <div class="option ' . ($q['correct_answer'] == 'B' ? 'correct' : '') . ' ' . ($selected == 'B' ? 'selected' : '') . '">
            <strong>B.</strong> ' . htmlspecialchars($q['option_b']) . ' ' . ($selected == 'B' ? '(Your Answer)' : '') . '
        </div>
        <div class="option ' . ($q['correct_answer'] == 'C' ? 'correct' : '') . ' ' . ($selected == 'C' ? 'selected' : '') . '">
            <strong>C.</strong> ' . htmlspecialchars($q['option_c']) . ' ' . ($selected == 'C' ? '(Your Answer)' : '') . '
        </div>
        <div class="option ' . ($q['correct_answer'] == 'D' ? 'correct' : '') . ' ' . ($selected == 'D' ? 'selected' : '') . '">
            <strong>D.</strong> ' . htmlspecialchars($q['option_d']) . ' ' . ($selected == 'D' ? '(Your Answer)' : '') . '
        </div>
        
        <p style="margin-top: 10px;"><em>Correct Answer: ' . $q['correct_answer'] . '</em></p>
    </div>
    ';
}

$html .= '
    <div style="margin-top: 30px; text-align: center; color: #666;">
        <p>Generated on ' . date('F d, Y h:i A') . '</p>
        <p class="no-print">
            <button onclick="window.print()" style="padding: 10px 20px; background: #4A90E2; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">
                Print / Save as PDF
            </button>
        </p>
    </div>
</body>
</html>
';

// Output the HTML
echo $html;
?>
