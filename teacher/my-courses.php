<?php
require_once '../php/config.php';
requireRole('teacher');

$conn = getDBConnection();
$teacherId = getUserId();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseCode = trim($_POST['course_code'] ?? '');
    $courseName = trim($_POST['course_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($courseCode === '' || $courseName === '') {
        $error = 'Course code and course name are required.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM courses WHERE course_code = ? LIMIT 1');
        $stmt->bind_param('s', $courseCode);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Course code is already in use.';
        }
        $stmt->close();
    }

    if ($error === '') {
        $stmt = $conn->prepare('INSERT INTO courses (course_code, course_name, description, teacher_id) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('sssi', $courseCode, $courseName, $description, $teacherId);
        if ($stmt->execute()) {
            logActivity($conn, $teacherId, 'create_course', 'Created course ' . $courseCode);
            header('Location: my-courses.php?created=1');
            exit();
        } else {
            $error = 'Could not save the course. Please try again.';
        }
        $stmt->close();
    }
}

$courses = $conn->prepare('SELECT * FROM courses WHERE teacher_id = ? ORDER BY created_at DESC');
$courses->bind_param('i', $teacherId);
$courses->execute();
$coursesResult = $courses->get_result();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-content">
        <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Teacher</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my-courses.php" class="active">My Courses</a></li>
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
        <h1>My Courses</h1>
        <p class="text-muted">Create and manage your courses.</p>
    </div>

    <?php if (isset($_GET['created'])): ?>
        <div class="alert alert-success">Course created successfully.</div>
    <?php elseif ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>Add New Course</h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-group">
                    <label for="course_code">Course Code</label>
                    <input type="text" id="course_code" name="course_code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="course_name">Course Name</label>
                    <input type="text" id="course_name" name="course_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="description">Description (optional)</label>
                    <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Course</button>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h3>Your Courses</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Created</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($coursesResult->num_rows > 0): ?>
                    <?php while ($course = $coursesResult->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['description'] ?? ''); ?></td>
                            <td><?php echo formatDate($course['created_at']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">No courses yet. Create your first course above.</td>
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
