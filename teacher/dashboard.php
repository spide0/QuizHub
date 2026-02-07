<?php
require_once '../php/config.php';
requireRole('teacher');

$conn = getDBConnection();
$teacherId = getUserId();

// Get teacher's statistics
$stats = [];

// My courses
$result = $conn->query("SELECT COUNT(*) as count FROM courses WHERE teacher_id = $teacherId");
$stats['courses'] = $result->fetch_assoc()['count'];

// My quizzes
$result = $conn->query("SELECT COUNT(*) as count FROM quizzes WHERE created_by = $teacherId");
$stats['quizzes'] = $result->fetch_assoc()['count'];

// My materials
$result = $conn->query("SELECT COUNT(*) as count FROM materials WHERE uploaded_by = $teacherId");
$stats['materials'] = $result->fetch_assoc()['count'];

// Total students enrolled
$result = $conn->query("
    SELECT COUNT(DISTINCT e.student_id) as count 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE c.teacher_id = $teacherId
");
$stats['students'] = $result->fetch_assoc()['count'];

// Total quiz attempts
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id 
    WHERE q.created_by = $teacherId
");
$stats['attempts'] = $result->fetch_assoc()['count'];

// Get recent courses
$courses = $conn->query("
    SELECT * FROM courses 
    WHERE teacher_id = $teacherId 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get recent quizzes
$quizzes = $conn->query("
    SELECT q.*, c.course_name 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    WHERE q.created_by = $teacherId 
    ORDER BY q.created_at DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Teacher</a>
            <ul class="navbar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="#recent-courses">Recent Courses</a></li>
                <li><a href="#recent-quizzes">Recent Quizzes</a></li>
                <li><a href="my-courses.php">Add Course</a></li>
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
            <h1>Teacher Dashboard</h1>
            <p class="text-muted">Welcome back, <?php echo getUserName(); ?>!</p>
        </div>

        <div class="dashboard-cards">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h3>My Courses</h3>
                <div class="stat-value"><?php echo $stats['courses']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h3>My Quizzes</h3>
                <div class="stat-value"><?php echo $stats['quizzes']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <h3>Materials Uploaded</h3>
                <div class="stat-value"><?php echo $stats['materials']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍🎓</div>
                <h3>Total Students</h3>
                <div class="stat-value"><?php echo $stats['students']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✍️</div>
                <h3>Quiz Attempts</h3>
                <div class="stat-value"><?php echo $stats['attempts']; ?></div>
            </div>
        </div>

        <div class="d-flex gap-2 mb-3">
            <a href="my-courses.php" class="btn btn-primary">Add Course</a>
            <a href="create-quiz.php" class="btn btn-info">Create Quiz</a>
            <a href="#recent-courses" class="btn btn-secondary">Recent Courses</a>
            <a href="#recent-quizzes" class="btn btn-secondary">Recent Quizzes</a>
        </div>

        <div class="card" id="recent-courses">
            <div class="card-header">
                <h3>Recent Courses</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Description</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($courses) > 0): ?>
                            <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td><?php echo htmlspecialchars(truncateText($course['description'] ?? '', 50)); ?></td>
                                <td><?php echo formatDate($course['created_at']); ?></td>
                                <td>
                                    <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-info btn-sm">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No courses yet. <a href="my-courses.php">Create your first course</a></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3" id="recent-quizzes">
            <div class="card-header">
                <h3>Recent Quizzes</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Quiz Title</th>
                            <th>Course</th>
                            <th>Duration</th>
                            <th>Total Marks</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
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
                                    <span class="badge badge-<?php echo $quiz['is_active'] ? 'success' : 'danger'; ?>">
                                        <?php echo $quiz['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($quiz['created_at']); ?></td>
                                <td>
                                    <a href="quiz-details.php?id=<?php echo $quiz['id']; ?>" class="btn btn-info btn-sm">Manage Questions</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No quizzes yet. <a href="create-quiz.php">Create your first quiz</a></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script>
        function truncateText(text, maxLength) {
            if (text.length <= maxLength) return text;
            return text.substr(0, maxLength) + '...';
        }
    </script>
</body>
</html>
