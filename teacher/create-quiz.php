<?php
require_once '../php/config.php';
requireRole('teacher');

$conn = getDBConnection();
$teacherId = getUserId();
$error = '';
$successMsg = isset($_GET['created']) ? 'Quiz created successfully.' : '';
$selectedQuizId = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : intval($_POST['quiz_id'] ?? 0);

// Fetch courses owned by this teacher
$coursesStmt = $conn->prepare('SELECT id, course_name FROM courses WHERE teacher_id = ? ORDER BY course_name');
$coursesStmt->bind_param('i', $teacherId);
$coursesStmt->execute();
$coursesResult = $coursesStmt->get_result();
$courses = $coursesResult->fetch_all(MYSQLI_ASSOC);
$coursesStmt->close();

$questionsForSelected = [];
$questionError = '';
$questionSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_quiz';

    if ($action === 'add_question') {
        $quizId = intval($_POST['quiz_id'] ?? 0);
        $qNum = intval($_POST['question_number'] ?? 0);
        $qText = trim($_POST['question_text'] ?? '');
        $optA = trim($_POST['option_a'] ?? '');
        $optB = trim($_POST['option_b'] ?? '');
        $optC = trim($_POST['option_c'] ?? '');
        $optD = trim($_POST['option_d'] ?? '');
        $correct = strtoupper(trim($_POST['correct_answer'] ?? ''));
        $marks = intval($_POST['marks'] ?? 1);
        $selectedQuizId = $quizId; // keep context for rendering

        if ($quizId === 0) {
            $questionError = 'Choose a quiz before adding questions.';
        } else {
            // Ensure the quiz belongs to this teacher
            $chkQuiz = $conn->prepare('SELECT id FROM quizzes WHERE id = ? AND created_by = ?');
            $chkQuiz->bind_param('ii', $quizId, $teacherId);
            $chkQuiz->execute();
            $chkQuiz->store_result();
            if ($chkQuiz->num_rows === 0) {
                $questionError = 'Invalid quiz selection.';
            }
            $chkQuiz->close();
        }

        if ($questionError === '' && ($qNum <= 0 || $qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '' || !in_array($correct, ['A','B','C','D']))) {
            $questionError = 'All fields are required and correct answer must be A/B/C/D.';
        }

        if ($questionError === '') {
            // ensure unique question number per quiz
            $chk = $conn->prepare('SELECT id FROM questions WHERE quiz_id = ? AND question_number = ?');
            $chk->bind_param('ii', $quizId, $qNum);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $questionError = 'Question number already exists for this quiz.';
            }
            $chk->close();
        }

        if ($questionError === '') {
            $stmt = $conn->prepare('INSERT INTO questions (quiz_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iissssssi', $quizId, $qNum, $qText, $optA, $optB, $optC, $optD, $correct, $marks);
            if ($stmt->execute()) {
                $questionSuccess = 'Question added to the quiz.';
            } else {
                $questionError = 'Could not add the question. Please try again.';
            }
            $stmt->close();
        }
    } else { // create quiz
        $courseId = intval($_POST['course_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $duration = intval($_POST['duration_minutes'] ?? 0);
        $totalMarks = intval($_POST['total_marks'] ?? 0);
        $passingMarks = intval($_POST['passing_marks'] ?? 0);
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');

        if ($courseId === 0 || $title === '' || $duration <= 0 || $totalMarks <= 0) {
            $error = 'Course, title, duration, and total marks are required.';
        } else {
            // Ensure the course belongs to this teacher
            $check = $conn->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ? LIMIT 1');
            $check->bind_param('ii', $courseId, $teacherId);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $error = 'Invalid course selection.';
            }
            $check->close();
        }

        if ($error === '') {
            if ($passingMarks <= 0 || $passingMarks > $totalMarks) {
                $passingMarks = max(1, (int)ceil($totalMarks * 0.6));
            }

            $startValue = $startTime !== '' ? $startTime : null;
            $endValue = $endTime !== '' ? $endTime : null;

            $stmt = $conn->prepare('INSERT INTO quizzes (course_id, title, description, duration_minutes, total_marks, passing_marks, created_by, is_active, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
            $stmt->bind_param('issiiiiss', $courseId, $title, $description, $duration, $totalMarks, $passingMarks, $teacherId, $startValue, $endValue);

            if ($stmt->execute()) {
                $newQuizId = $stmt->insert_id;
                logActivity($conn, $teacherId, 'create_quiz', 'Created quiz ' . $title);
                header('Location: create-quiz.php?created=1&quiz_id=' . $newQuizId);
                exit();
            } else {
                $error = 'Could not create the quiz. Please try again.';
            }
            $stmt->close();
        }
    }
}

// Fetch teacher quizzes for selection and recent view
$quizStmt = $conn->prepare('SELECT q.*, c.course_name FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.created_by = ? ORDER BY q.created_at DESC');
$quizStmt->bind_param('i', $teacherId);
$quizStmt->execute();
$quizResult = $quizStmt->get_result();
$quizzes = $quizResult->fetch_all(MYSQLI_ASSOC);
$quizStmt->close();

// If quiz id provided, load its questions
if ($selectedQuizId > 0) {
    $qStmt = $conn->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY question_number');
    $qStmt->bind_param('i', $selectedQuizId);
    $qStmt->execute();
    $questionsForSelected = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $qStmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Teacher</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my-courses.php">My Courses</a></li>
            <li><a href="create-quiz.php" class="active">Create Quiz</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-info">👤 <?php echo getUserName(); ?></span>
            <a href="../php/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1>Create Quiz</h1>
        <p class="text-muted">Set up a new quiz for one of your courses.</p>
    </div>

    <?php if ($successMsg !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (count($courses) === 0): ?>
        <div class="card">
            <div class="card-body">
                <p>You need a course before creating a quiz.</p>
                <a href="my-courses.php" class="btn btn-primary">Create a Course</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">
                <h3>New Quiz</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="create_quiz">
                    <div class="form-group">
                        <label for="course_id">Course</label>
                        <select id="course_id" name="course_id" class="form-control" required>
                            <option value="">Select a course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['course_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="title">Quiz Title</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description (optional)</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="duration_minutes">Duration (minutes)</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="total_marks">Total Marks</label>
                        <input type="number" id="total_marks" name="total_marks" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="passing_marks">Passing Marks (optional)</label>
                        <input type="number" id="passing_marks" name="passing_marks" class="form-control" min="1" placeholder="Defaults to 60%">
                    </div>
                    <div class="form-group">
                        <label for="start_time">Start Time (optional)</label>
                        <input type="datetime-local" id="start_time" name="start_time" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="end_time">End Time (optional)</label>
                        <input type="datetime-local" id="end_time" name="end_time" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Create Quiz</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card mt-3">
        <div class="card-header">
            <h3>Add Questions to a Quiz</h3>
        </div>
        <div class="card-body">
            <?php if ($questionSuccess !== ''): ?><div class="alert alert-success"><?php echo htmlspecialchars($questionSuccess); ?></div><?php endif; ?>
            <?php if ($questionError !== ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($questionError); ?></div><?php endif; ?>
            <form method="POST">
                <input type="hidden" name="action" value="add_question">
                <div class="form-group">
                    <label for="quiz_id">Quiz</label>
                    <select id="quiz_id" name="quiz_id" class="form-control" required>
                        <option value="">Select a quiz</option>
                        <?php foreach ($quizzes as $quiz): ?>
                            <option value="<?php echo $quiz['id']; ?>" <?php echo ($quiz['id'] == $selectedQuizId) ? 'selected' : ''; ?>><?php echo htmlspecialchars($quiz['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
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

            <?php if ($selectedQuizId > 0): ?>
                <div class="table-container" style="margin-top:20px;">
                    <h4>Questions in this quiz</h4>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Text</th>
                                <th>Correct</th>
                                <th>Marks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($questionsForSelected) > 0): ?>
                                <?php foreach ($questionsForSelected as $q): ?>
                                    <tr>
                                        <td><?php echo (int)$q['question_number']; ?></td>
                                        <td><?php echo htmlspecialchars($q['question_text']); ?></td>
                                        <td><?php echo htmlspecialchars($q['correct_answer']); ?></td>
                                        <td><?php echo (int)$q['marks']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">No questions yet for this quiz.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3>Your Recent Quizzes</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Duration</th>
                    <th>Total Marks</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
                </thead>
                <tbody>
                <?php if (count($quizzes) > 0): ?>
                    <?php foreach (array_slice($quizzes, 0, 10) as $quiz): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['course_name']); ?></td>
                            <td><?php echo (int)$quiz['duration_minutes']; ?> mins</td>
                            <td><?php echo (int)$quiz['total_marks']; ?></td>
                            <td>
                                <span class="badge badge-<?php echo $quiz['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $quiz['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo formatDate($quiz['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No quizzes yet. Create your first quiz above.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
