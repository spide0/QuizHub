<?php
require_once '../php/config.php';
requireRole('student');

$conn = getDBConnection();
$studentId = getUserId();

// Get student's statistics
$stats = [];

// Enrolled courses
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$stats['courses'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Available quizzes (for enrolled courses)
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT q.id) as count 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ? AND q.is_active = 1
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$stats['quizzes'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Completed quizzes
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM quiz_attempts 
    WHERE student_id = ? AND status IN ('completed', 'submitted', 'flagged')
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$stats['completed'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Average score
$stmt = $conn->prepare("
    SELECT AVG(percentage) as avg_score 
    FROM quiz_attempts 
    WHERE student_id = ? AND status IN ('completed', 'submitted', 'flagged')
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$avgScore = $stmt->get_result()->fetch_assoc()['avg_score'] ?? 0;
$stats['avg_score'] = number_format($avgScore, 1);
$stmt->close();

// Available materials
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM materials m 
    JOIN courses c ON m.course_id = c.id 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ?
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$stats['materials'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Get enrolled courses
$stmt = $conn->prepare("
    SELECT c.*, u.full_name as teacher_name 
    FROM courses c 
    JOIN users u ON c.teacher_id = u.id 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ? 
    ORDER BY e.enrollment_date DESC
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get available quizzes (with ability to retake)
$stmt = $conn->prepare("
    SELECT 
        q.*,
        c.course_name,
        (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ? AND status IN ('completed', 'submitted')) as completed_count,
        (SELECT MAX(percentage) FROM quiz_attempts WHERE quiz_id = q.id AND student_id = ? AND status IN ('completed', 'submitted')) as best_score
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ? AND q.is_active = 1
    ORDER BY q.created_at DESC
    LIMIT 10
");
$stmt->bind_param("iii", $studentId, $studentId, $studentId);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get recent quiz results (including 'flagged' and 'completed' statuses)
$stmt = $conn->prepare("
    SELECT 
        qa.*,
        q.title as quiz_title,
        c.course_name
    FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id 
    JOIN courses c ON q.course_id = c.id 
    WHERE qa.student_id = ? AND qa.status IN ('completed', 'submitted', 'flagged')
    ORDER BY qa.start_time DESC 
    LIMIT 10
");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Student</a>
            <ul class="navbar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
                <li><a href="#available-quizzes">Available Quizzes</a></li>
            </ul>
            <div class="navbar-user">
                <span class="user-info">👤 <?php echo getUserName(); ?></span>
                <a href="../php/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="dashboard-header">
            <h1>Student Dashboard</h1>
            <p class="text-muted">Welcome back, <?php echo getUserName(); ?>! Enroll in courses to unlock quizzes.</p>
        </div>

        <div class="dashboard-cards">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h3>Enrolled Courses</h3>
                <div class="stat-value"><?php echo $stats['courses']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h3>Available Quizzes</h3>
                <div class="stat-value"><?php echo $stats['quizzes']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <h3>Completed Quizzes</h3>
                <div class="stat-value"><?php echo $stats['completed']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <h3>Average Score</h3>
                <div class="stat-value"><?php echo $stats['avg_score']; ?>%</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <h3>Course Materials</h3>
                <div class="stat-value"><?php echo $stats['materials']; ?></div>
            </div>
        </div>

        <div class="card" id="available-quizzes">
            <div class="card-header">
                <h3>Available Quizzes</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Quiz Title</th>
                            <th>Course</th>
                            <th>Duration</th>
                            <th>Total Marks</th>
                            <th>Attempts</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($quizzes) > 0): ?>
                            <?php foreach ($quizzes as $quiz): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($quiz['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($quiz['course_name']); ?></td>
                                <td><?php echo $quiz['duration_minutes']; ?> mins</td>
                                <td><?php echo $quiz['total_marks']; ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo $quiz['completed_count']; ?> completed
                                    </span>
                                    <?php if ($quiz['best_score']): ?>
                                        <br><span class="badge badge-success" style="margin-top: 5px;">
                                            Best: <?php echo number_format($quiz['best_score'], 1); ?>%
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="take-quiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-primary btn-sm">
                                        <?php echo $quiz['completed_count'] > 0 ? 'Retake' : 'Start'; ?> Quiz
                                    </a>
                                    <?php if ($quiz['completed_count'] > 0): ?>
                                        <a href="#recent-results" class="btn btn-info btn-sm" style="margin-top: 3px;">
                                            View Results
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No quizzes available. Enroll in a course first on <a href="my-courses.php">My Courses</a>.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3" id="recent-results">
            <div class="card-header">
                <h3>Recent Quiz Results</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Course</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $result): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($result['quiz_title']); ?></td>
                                <td><?php echo htmlspecialchars($result['course_name']); ?></td>
                                <td><strong><?php echo $result['score']; ?> / <?php echo $result['total_marks']; ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo $result['percentage'] >= 60 ? 'success' : 'danger'; ?>">
                                        <?php echo number_format($result['percentage'], 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php if ($result['status'] === 'flagged'): ?>
                                        <span class="badge badge-danger">🚩 Flagged</span>
                                    <?php elseif ($result['tab_switch_count'] > 5 || $result['copy_paste_count'] > 3): ?>
                                        <span class="badge badge-warning">⚠️ Suspicious</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">✓ Clean</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDateTime($result['start_time']); ?></td>
                                <td>
                                    <a href="../php/download-result.php?attempt_id=<?php echo $result['id']; ?>" class="btn btn-info btn-sm">
                                        View/Download
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No quiz results yet. Start taking quizzes above!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h3>My Courses</h3>
            </div>
            <div class="dashboard-cards" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                <?php if (count($courses) > 0): ?>
                    <?php foreach ($courses as $course): ?>
                    <div class="card" style="margin-bottom: 0;">
                        <h4><?php echo htmlspecialchars($course['course_name']); ?></h4>
                        <p class="text-muted"><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>
                        <p class="text-muted"><strong>Teacher:</strong> <?php echo htmlspecialchars($course['teacher_name']); ?></p>
                        <p><?php echo htmlspecialchars(substr($course['description'] ?? '', 0, 100)); ?>...</p>
                        <p class="text-muted" style="margin-top: 10px;">Materials are shared in class or via email.</p>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card" style="margin-bottom: 0;">
                        <p class="text-center">You are not enrolled in any courses yet.</p>
                        <a href="my-courses.php" class="btn btn-primary btn-sm">Go to My Courses</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>
