<?php
require_once '../php/config.php';
requireRole('admin');

$conn = getDBConnection();

// Get all quiz attempts with cheat statistics
$attempts = $conn->query("
    SELECT 
        qa.*,
        q.title as quiz_title,
        c.course_name,
        u.full_name as student_name,
        u.email as student_email,
        (SELECT COUNT(*) FROM cheat_logs WHERE attempt_id = qa.id) as total_cheat_logs
    FROM quiz_attempts qa
    JOIN quizzes q ON qa.quiz_id = q.id
    JOIN courses c ON q.course_id = c.id
    JOIN users u ON qa.student_id = u.id
    WHERE qa.status IN ('completed', 'submitted', 'flagged')
    ORDER BY qa.start_time DESC
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Reports - QuizHub Admin</title>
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
                <li><a href="system-logs.php">System Logs</a></li>
            </ul>
            <div class="navbar-user">
                <span class="user-info">👤 <?php echo getUserName(); ?></span>
                <a href="../php/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Quiz Reports & Anti-Cheat Logs</h2>
                <p class="text-muted">View all quiz attempts and anti-cheat violations</p>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Quiz</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Tab Switches</th>
                            <th>Copy/Paste</th>
                            <th>Warnings</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attempts as $attempt): 
                            $isFlagged = $attempt['tab_switch_count'] > 5 || 
                                        $attempt['copy_paste_count'] > 3 || 
                                        $attempt['warning_count'] >= 3;
                            $rowClass = $isFlagged ? 'style="background-color: #FFE6E6;"' : '';
                        ?>
                        <tr <?php echo $rowClass; ?>>
                            <td>
                                <?php echo htmlspecialchars($attempt['student_name']); ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($attempt['student_email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($attempt['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($attempt['quiz_title']); ?></td>
                            <td><strong><?php echo $attempt['score']; ?> / <?php echo $attempt['total_marks']; ?></strong></td>
                            <td>
                                <span class="badge badge-<?php echo $attempt['percentage'] >= 60 ? 'success' : 'danger'; ?>">
                                    <?php echo number_format($attempt['percentage'], 1); ?>%
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $attempt['tab_switch_count'] > 5 ? 'danger' : 'success'; ?>">
                                    <?php echo $attempt['tab_switch_count']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $attempt['copy_paste_count'] > 3 ? 'danger' : 'success'; ?>">
                                    <?php echo $attempt['copy_paste_count']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $attempt['warning_count'] >= 3 ? 'danger' : 'warning'; ?>">
                                    <?php echo $attempt['warning_count']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isFlagged): ?>
                                    <span class="badge badge-danger">⚠️ FLAGGED</span>
                                <?php else: ?>
                                    <span class="badge badge-success">✓ Clean</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatDateTime($attempt['start_time']); ?></td>
                            <td>
                                <a href="../php/download-result.php?attempt_id=<?php echo $attempt['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    Download
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h3>Anti-Cheat Statistics Summary</h3>
            </div>
            <div class="dashboard-cards">
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <h3>Flagged Attempts</h3>
                    <div class="stat-value text-danger">
                        <?php 
                        $flagged = array_filter($attempts, function($a) {
                            return $a['tab_switch_count'] > 5 || $a['copy_paste_count'] > 3 || $a['warning_count'] >= 3;
                        });
                        echo count($flagged);
                        ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✓</div>
                    <h3>Clean Attempts</h3>
                    <div class="stat-value text-success">
                        <?php echo count($attempts) - count($flagged); ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3>Total Attempts</h3>
                    <div class="stat-value"><?php echo count($attempts); ?></div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>
