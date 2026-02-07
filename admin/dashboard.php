<?php
require_once '../php/config.php';
requireRole('admin');

$conn = getDBConnection();

// Get statistics
$stats = [];

// Total users
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'");
$stats['total_users'] = $result->fetch_assoc()['count'];

// Teachers
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
$stats['teachers'] = $result->fetch_assoc()['count'];

// Students
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$stats['students'] = $result->fetch_assoc()['count'];

// Total quizzes
$result = $conn->query("SELECT COUNT(*) as count FROM quizzes");
$stats['quizzes'] = $result->fetch_assoc()['count'];

// Total courses
$result = $conn->query("SELECT COUNT(*) as count FROM courses");
$stats['courses'] = $result->fetch_assoc()['count'];

// Total quiz attempts
$result = $conn->query("SELECT COUNT(*) as count FROM quiz_attempts");
$stats['attempts'] = $result->fetch_assoc()['count'];

// Recent activity
$recentActivity = $conn->query("
    SELECT sl.*, u.full_name, u.username 
    FROM system_logs sl 
    LEFT JOIN users u ON sl.user_id = u.id 
    ORDER BY sl.created_at DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="dashboard.php" class="navbar-brand">🎓 QuizHub Admin</a>
            <ul class="navbar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage-users.php">Manage Users</a></li>
                <li><a href="view-reports.php">Reports</a></li>
            </ul>
            <div class="navbar-user">
                <span class="user-info">👤 <?php echo getUserName(); ?></span>
                <a href="../php/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <p class="text-muted">Welcome back, <?php echo getUserName(); ?>! Here's an overview of the platform.</p>
        </div>

        <div class="dashboard-cards">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <h3>Total Users</h3>
                <div class="stat-value"><?php echo $stats['total_users']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍🏫</div>
                <h3>Teachers</h3>
                <div class="stat-value"><?php echo $stats['teachers']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍🎓</div>
                <h3>Students</h3>
                <div class="stat-value"><?php echo $stats['students']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h3>Courses</h3>
                <div class="stat-value"><?php echo $stats['courses']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h3>Quizzes</h3>
                <div class="stat-value"><?php echo $stats['quizzes']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✍️</div>
                <h3>Quiz Attempts</h3>
                <div class="stat-value"><?php echo $stats['attempts']; ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Recent System Activity</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivity as $activity): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($activity['full_name'] ?? 'Unknown'); ?></td>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($activity['description']); ?></td>
                            <td><?php echo htmlspecialchars($activity['ip_address']); ?></td>
                            <td><?php echo formatDateTime($activity['created_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="d-flex gap-2">
                <a href="manage-users.php" class="btn btn-primary">Manage Users</a>
                <a href="view-reports.php" class="btn btn-success">View Reports</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>
