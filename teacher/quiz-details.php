<?php
require_once '../php/config.php';
requireRole('teacher');

$conn = getDBConnection();
$teacherId = getUserId();
// Accept quiz id from query or POST fallback so form submissions keep context
$quizId = isset($_GET['id']) ? intval($_GET['id']) : intval($_POST['id'] ?? 0);
$error = '';
$success = '';

// Load quiz
$stmt = $conn->prepare('SELECT q.*, c.course_name FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ? AND q.created_by = ?');
$stmt->bind_param('ii', $quizId, $teacherId);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quiz) {
    header('Location: dashboard.php');
    exit();
}

// Handle add/update/delete question
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $qNum = intval($_POST['question_number'] ?? 0);
    $qText = trim($_POST['question_text'] ?? '');
    $optA = trim($_POST['option_a'] ?? '');
    $optB = trim($_POST['option_b'] ?? '');
    $optC = trim($_POST['option_c'] ?? '');
    $optD = trim($_POST['option_d'] ?? '');
    $correct = $_POST['correct_answer'] ?? '';
    $marks = intval($_POST['marks'] ?? 1);
    $questionId = intval($_POST['question_id'] ?? 0);

    // CSV import handler
    if ($action === 'import_csv') {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload a valid CSV file.';
        } else {
            $file = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($file, 'r');
            if (!$handle) {
                $error = 'Cannot read CSV file.';
            } else {
                $rowNum = 0; $imported = 0; $failed = 0;
                while (($row = fgetcsv($handle)) !== false) {
                    $rowNum++;
                    // Expected columns: question_number,question_text,option_a,option_b,option_c,option_d,correct_answer,marks
                    if (count($row) < 8) { $failed++; continue; }
                    list($cNum,$cText,$cA,$cB,$cC,$cD,$cCorrect,$cMarks) = $row;
                    $cNum = (int)$cNum; $cMarks = (int)$cMarks; $cCorrect = strtoupper(trim($cCorrect));
                    if ($cNum <= 0 || $cText === '' || $cA === '' || $cB === '' || $cC === '' || $cD === '' || !in_array($cCorrect,['A','B','C','D'])) { $failed++; continue; }
                    // Ensure unique question number per quiz
                    $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
                    $chk->bind_param('ii', $quizId, $cNum);
                    $chk->execute(); $chk->store_result();
                    if ($chk->num_rows > 0) { $chk->close(); $failed++; continue; }
                    $chk->close();
                    $stmtI = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmtI->bind_param('iissssssi', $quizId, $cNum, $cText, $cA, $cB, $cC, $cD, $cCorrect, $cMarks);
                    if ($stmtI->execute()) { $imported++; } else { $failed++; }
                    $stmtI->close();
                }
                fclose($handle);
                $success = "Imported $imported question(s). Failed: $failed.";
            }
        }
    }
    // Seed sample questions quickly
    elseif ($action === 'seed_sample') {
        $samples = [
            [1, 'What is 2 + 2?', '2', '3', '4', '5', 'C', 1],
            [2, 'Capital of France?', 'Berlin', 'Paris', 'Madrid', 'Rome', 'B', 1],
            [3, 'Which is a prime number?', '4', '6', '9', '7', 'D', 1],
            [4, 'HTML stands for?', 'Hyper Trainer Marking Language', 'Hyper Text Markup Language', 'Hyper Text Marketing Language', 'Hyperlink Text Mark Language', 'B', 1],
            [5, 'Which language runs in a web browser?', 'Java', 'C', 'Python', 'JavaScript', 'D', 1],
        ];
        $imported = 0; $failed = 0;
        foreach ($samples as $row) {
            list($cNum,$cText,$cA,$cB,$cC,$cD,$cCorrect,$cMarks) = $row;
            $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
            $chk->bind_param('ii', $quizId, $cNum);
            $chk->execute(); $chk->store_result();
            if ($chk->num_rows > 0) { $chk->close(); $failed++; continue; }
            $chk->close();
            $stmtI = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtI->bind_param('iissssssi', $quizId, $cNum, $cText, $cA, $cB, $cC, $cD, $cCorrect, $cMarks);
            if ($stmtI->execute()) { $imported++; } else { $failed++; }
            $stmtI->close();
        }
        $success = "Seeded $imported question(s). Skipped: $failed (duplicates).";
    }
    // Paste bulk handler: one question per line, fields separated by |
    elseif ($action === 'paste_bulk') {
        $raw = trim($_POST['bulk_text'] ?? '');
        if ($raw === '') {
            $error = 'Paste text first.';
        } else {
            $lines = preg_split('/\r?\n/', $raw);
            $imported = 0; $failed = 0; $lineNum = 0;
            foreach ($lines as $line) {
                $lineNum++;
                $parts = array_map('trim', explode('|', $line));
                if (count($parts) < 8) { $failed++; continue; }
                list($cNum,$cText,$cA,$cB,$cC,$cD,$cCorrect,$cMarks) = $parts;
                $cNum = (int)$cNum; $cMarks = (int)$cMarks; $cCorrect = strtoupper($cCorrect);
                if ($cNum <= 0 || $cText === '' || $cA === '' || $cB === '' || $cC === '' || $cD === '' || !in_array($cCorrect,['A','B','C','D'])) { $failed++; continue; }
                $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
                $chk->bind_param('ii', $quizId, $cNum);
                $chk->execute(); $chk->store_result();
                if ($chk->num_rows > 0) { $chk->close(); $failed++; continue; }
                $chk->close();
                $stmtI = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmtI->bind_param('iissssssi', $quizId, $cNum, $cText, $cA, $cB, $cC, $cD, $cCorrect, $cMarks);
                if ($stmtI->execute()) { $imported++; } else { $failed++; }
                $stmtI->close();
            }
            $success = "Imported $imported question(s). Failed: $failed.";
        }
    }
    // Import server-side sample CSV (no upload needed)
    elseif ($action === 'import_sample_csv') {
        $samplePath = __DIR__ . '/sample-questions.csv';
        if (!file_exists($samplePath)) {
            $error = 'Sample CSV not found on server.';
        } else {
            $handle = fopen($samplePath, 'r');
            if (!$handle) {
                $error = 'Cannot read sample CSV.';
            } else {
                $rowNum = 0; $imported = 0; $failed = 0;
                while (($row = fgetcsv($handle)) !== false) {
                    $rowNum++;
                    if ($rowNum === 1 && $row[0] === 'question_number') { continue; } // skip header
                    if (count($row) < 8) { $failed++; continue; }
                    list($cNum,$cText,$cA,$cB,$cC,$cD,$cCorrect,$cMarks) = $row;
                    $cNum = (int)$cNum; $cMarks = (int)$cMarks; $cCorrect = strtoupper(trim($cCorrect));
                    if ($cNum <= 0 || $cText === '' || $cA === '' || $cB === '' || $cC === '' || $cD === '' || !in_array($cCorrect,['A','B','C','D'])) { $failed++; continue; }
                    $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
                    $chk->bind_param('ii', $quizId, $cNum);
                    $chk->execute(); $chk->store_result();
                    if ($chk->num_rows > 0) { $chk->close(); $failed++; continue; }
                    $chk->close();
                    $stmtI = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmtI->bind_param('iissssssi', $quizId, $cNum, $cText, $cA, $cB, $cC, $cD, $cCorrect, $cMarks);
                    if ($stmtI->execute()) { $imported++; } else { $failed++; }
                    $stmtI->close();
                }
                fclose($handle);
                $success = "Imported $imported question(s) from sample CSV. Failed: $failed.";
            }
        }
    }
    // Validation for add/update
    elseif ($action !== 'delete' && ($qNum <= 0 || $qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '' || !in_array($correct, ['A','B','C','D']))) {
        $error = 'All fields are required and correct answer must be A/B/C/D.';
    } else {
        if ($action === 'add') {
            // ensure unique question number
            $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
            $chk->bind_param('ii', $quizId, $qNum);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $error = 'Question number already exists for this quiz.';
            }
            $chk->close();
        }
    }

    if ($error === '') {
        if ($action === 'delete' && $questionId > 0) {
            $stmt = $conn->prepare('DELETE FROM questions WHERE id = ? AND quiz_id = ?');
            $stmt->bind_param('ii', $questionId, $quizId);
            if ($stmt->execute()) {
                $success = 'Question deleted.';
                logActivity($conn, $teacherId, 'delete_question', 'Quiz #' . $quizId . ' QID ' . $questionId);
            } else {
                $error = 'Could not delete question.';
            }
            $stmt->close();
        } elseif ($action === 'update' && $questionId > 0) {
            $stmt = $conn->prepare('UPDATE questions SET question_number = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ?, marks = ? WHERE id = ? AND quiz_id = ?');
            $stmt->bind_param('isssssssii', $qNum, $qText, $optA, $optB, $optC, $optD, $correct, $marks, $questionId, $quizId);
            if ($stmt->execute()) {
                $success = 'Question updated.';
                logActivity($conn, $teacherId, 'update_question', 'Quiz #' . $quizId . ' Q' . $qNum);
            } else {
                $error = 'Could not update question.';
            }
            $stmt->close();
        } else {
            $stmt = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iissssssi', $quizId, $qNum, $qText, $optA, $optB, $optC, $optD, $correct, $marks);
            if ($stmt->execute()) {
                $success = 'Question added.';
                logActivity($conn, $teacherId, 'add_question', 'Quiz #' . $quizId . ' Q' . $qNum);
            } else {
                $error = 'Could not add question.';
            }
            $stmt->close();
        }
    }
}

// Load questions
// Export CSV if requested
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=quiz_'.$quizId.'_questions.csv');
    $out = fopen('php://output', 'w');
    // header row
    fputcsv($out, ['question_number','question_text','option_a','option_b','option_c','option_d','correct_answer','marks']);
    $stmtE = $conn->prepare('SELECT question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks FROM questions WHERE quiz_id = ? ORDER BY question_number');
    $stmtE->bind_param('i', $quizId);
    $stmtE->execute();
    $resE = $stmtE->get_result();
    while ($row = $resE->fetch_assoc()) {
        fputcsv($out, $row);
    }
    $stmtE->close();
    fclose($out);
    exit();
}

$stmt = $conn->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY question_number');
$stmt->bind_param('i', $quizId);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Details - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Teacher</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my-courses.php">My Courses</a></li>
            <li><a href="create-quiz.php">Create Quiz</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-info">👤 <?php echo getUserName(); ?></span>
            <a href="../php/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1><?php echo htmlspecialchars($quiz['title']); ?></h1>
        <p class="text-muted">Course: <?php echo htmlspecialchars($quiz['course_name']); ?> • Duration: <?php echo (int)$quiz['duration_minutes']; ?> mins • Total: <?php echo (int)$quiz['total_marks']; ?></p>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card">
        <div class="card-header"><h3>Add Question</h3></div>
        <div class="card-body">
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="question_number">Question Number</label>
                        <input type="number" id="question_number" name="question_number" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="marks">Marks</label>
                        <input type="number" id="marks" name="marks" class="form-control" min="1" value="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="question_text">Question Text</label>
                    <textarea id="question_text" name="question_text" class="form-control" rows="3" required></textarea>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label for="option_a">Option A</label><input type="text" id="option_a" name="option_a" class="form-control" required></div>
                    <div class="form-group"><label for="option_b">Option B</label><input type="text" id="option_b" name="option_b" class="form-control" required></div>
                    <div class="form-group"><label for="option_c">Option C</label><input type="text" id="option_c" name="option_c" class="form-control" required></div>
                    <div class="form-group"><label for="option_d">Option D</label><input type="text" id="option_d" name="option_d" class="form-control" required></div>
                </div>
                <div class="form-group">
                    <label for="correct_answer">Correct Answer</label>
                    <select id="correct_answer" name="correct_answer" class="form-control" required>
                        <option value="">Select</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Add Question</button>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h3>Bulk Import/Export</h3></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="action" value="import_csv">
                <input type="hidden" name="id" value="<?php echo $quizId; ?>">
                <input type="file" name="csv_file" accept=".csv" class="form-control" required>
                <button type="submit" class="btn btn-primary">Import CSV</button>
                <a href="quiz-details.php?id=<?php echo $quizId; ?>&export=csv" class="btn btn-secondary">Export CSV</a>
            </form>
            <p class="text-muted" style="margin-top:8px;">CSV columns: question_number,question_text,option_a,option_b,option_c,option_d,correct_answer(A/B/C/D),marks</p>
            <form method="POST" style="margin-top:10px;">
                <input type="hidden" name="action" value="paste_bulk">
                <input type="hidden" name="id" value="<?php echo $quizId; ?>">
                <label for="bulk_text" class="form-label">Paste questions (one per line, use | between fields: number|text|A|B|C|D|Correct(A/B/C/D)|marks)</label>
                <textarea id="bulk_text" name="bulk_text" class="form-control" rows="4" placeholder="1|What is 2+2?|2|3|4|5|C|1"></textarea>
                <div class="d-flex gap-2" style="margin-top:8px;">
                    <button type="submit" class="btn btn-success">Import from Pasted Text</button>
                    <a href="/QuizHub/teacher/sample-questions.csv" class="btn btn-link">Download sample CSV</a>
                </div>
            </form>
            <form method="POST" style="margin-top:10px;">
                <input type="hidden" name="action" value="import_sample_csv">
                <input type="hidden" name="id" value="<?php echo $quizId; ?>">
                <button type="submit" class="btn btn-outline-primary">Import Server Sample CSV (no upload)</button>
                <span class="text-muted" style="margin-left:8px;">Uses teacher/sample-questions.csv bundled with the app.</span>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h3>Questions</h3></div>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>#</th>
                    <th>Text</th>
                    <th>Options</th>
                    <th>Correct</th>
                    <th>Marks</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($questions) > 0): ?>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td><?php echo (int)$q['question_number']; ?></td>
                            <td><?php echo htmlspecialchars($q['question_text']); ?></td>
                            <td>
                                <strong>A:</strong> <?php echo htmlspecialchars($q['option_a']); ?>
                                <br><strong>B:</strong> <?php echo htmlspecialchars($q['option_b']); ?>
                                <br><strong>C:</strong> <?php echo htmlspecialchars($q['option_c']); ?>
                                <br><strong>D:</strong> <?php echo htmlspecialchars($q['option_d']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($q['correct_answer']); ?></td>
                            <td><?php echo (int)$q['marks']; ?></td>
                            <td>
                                <details>
                                    <summary class="btn btn-sm">Edit</summary>
                                    <form method="POST" style="margin-top: 8px;">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                        <div class="form-grid">
                                            <div class="form-group">
                                                <label>Number</label>
                                                <input type="number" name="question_number" class="form-control" min="1" value="<?php echo (int)$q['question_number']; ?>" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Marks</label>
                                                <input type="number" name="marks" class="form-control" min="1" value="<?php echo (int)$q['marks']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>Text</label>
                                            <textarea name="question_text" class="form-control" rows="2" required><?php echo htmlspecialchars($q['question_text']); ?></textarea>
                                        </div>
                                        <div class="form-grid">
                                            <div class="form-group"><label>Option A</label><input type="text" name="option_a" class="form-control" value="<?php echo htmlspecialchars($q['option_a']); ?>" required></div>
                                            <div class="form-group"><label>Option B</label><input type="text" name="option_b" class="form-control" value="<?php echo htmlspecialchars($q['option_b']); ?>" required></div>
                                            <div class="form-group"><label>Option C</label><input type="text" name="option_c" class="form-control" value="<?php echo htmlspecialchars($q['option_c']); ?>" required></div>
                                            <div class="form-group"><label>Option D</label><input type="text" name="option_d" class="form-control" value="<?php echo htmlspecialchars($q['option_d']); ?>" required></div>
                                        </div>
                                        <div class="form-group">
                                            <label>Correct</label>
                                            <select name="correct_answer" class="form-control" required>
                                                <?php foreach(['A','B','C','D'] as $opt): ?>
                                                    <option value="<?php echo $opt; ?>" <?php echo $q['correct_answer']===$opt?'selected':''; ?>><?php echo $opt; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                    <form method="POST" style="margin-top: 8px;" onsubmit="return confirm('Delete this question?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">No questions yet. Use the form above to add.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
