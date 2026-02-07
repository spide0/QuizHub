<?php
require_once '../php/config.php';
requireRole('student');

$conn = getDBConnection();
$studentId = getUserId();
$message = '';
$error = '';

// Handle enroll/unenroll actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $courseId = intval($_POST['course_id'] ?? 0);

    // Verify course exists
    $courseStmt = $conn->prepare('SELECT id FROM courses WHERE id = ?');
    $courseStmt->bind_param('i', $courseId);
    $courseStmt->execute();
    $courseStmt->store_result();
    if ($courseStmt->num_rows === 0) {
        $error = 'Course not found.';
    }
    $courseStmt->close();

    if ($error === '' && $courseId > 0) {
        if ($action === 'enroll') {
            // Avoid duplicate enrollments
            $check = $conn->prepare('SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?');
            $check->bind_param('ii', $studentId, $courseId);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $insert = $conn->prepare('INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)');
                $insert->bind_param('ii', $studentId, $courseId);
                if ($insert->execute()) {
                    $message = 'Enrolled successfully.';
                    logActivity($conn, $studentId, 'enroll_course', 'Enrolled in course ID ' . $courseId);
                } else {
                    $error = 'Could not enroll. Please try again.';
                }
                $insert->close();
            } else {
                $message = 'You are already enrolled in this course.';
            }
            $check->close();
        } elseif ($action === 'unenroll') {
            $delete = $conn->prepare('DELETE FROM enrollments WHERE student_id = ? AND course_id = ?');
            $delete->bind_param('ii', $studentId, $courseId);
            if ($delete->execute()) {
                $message = 'Unenrolled successfully.';
                logActivity($conn, $studentId, 'unenroll_course', 'Unenrolled from course ID ' . $courseId);
            } else {
                $error = 'Could not unenroll. Please try again.';
            }
            $delete->close();
        }
    }
}

// Get enrolled course IDs
$enrolledIds = [];
$enrollStmt = $conn->prepare('SELECT course_id FROM enrollments WHERE student_id = ?');
$enrollStmt->bind_param('i', $studentId);
$enrollStmt->execute();
$enrollResult = $enrollStmt->get_result();
while ($row = $enrollResult->fetch_assoc()) {
    $enrolledIds[] = (int)$row['course_id'];
}
$enrollStmt->close();

// Get all courses with teacher info
$coursesStmt = $conn->prepare('SELECT c.*, u.full_name AS teacher_name FROM courses c JOIN users u ON c.teacher_id = u.id ORDER BY c.created_at DESC');
$coursesStmt->execute();
$coursesResult = $coursesStmt->get_result();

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
        <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Student</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my-courses.php" class="active">My Courses</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-info">👤 <?php echo getUserName(); ?></span>
            <a href="../php/logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="dashboard-header">
        <h1>Courses</h1>
        <p class="text-muted">Browse courses and enroll to access quizzes.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php elseif ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>Available Courses</h3>
        </div>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Teacher</th>
                    <th>Description</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($coursesResult->num_rows > 0): ?>
                    <?php while ($course = $coursesResult->fetch_assoc()): ?>
                        <?php $isEnrolled = in_array((int)$course['id'], $enrolledIds, true); ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['teacher_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['description'] ?? ''); ?></td>
                            <td>
                                <form method="POST" style="margin: 0; display: inline;">
                                    <input type="hidden" name="course_id" value="<?php echo (int)$course['id']; ?>">
                                    <?php if ($isEnrolled): ?>
                                        <input type="hidden" name="action" value="unenroll">
                                        <button type="submit" class="btn btn-danger btn-sm">Unenroll</button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="enroll">
                                        <button type="submit" class="btn btn-success btn-sm">Enroll</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No courses available yet.</td>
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
