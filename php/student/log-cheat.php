<?php
require_once '../config.php';
requireRole('student');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$attemptId = isset($data['attempt_id']) ? intval($data['attempt_id']) : 0;
$cheatType = isset($data['cheat_type']) ? $data['cheat_type'] : '';
$description = isset($data['description']) ? $data['description'] : '';

if ($attemptId == 0 || empty($cheatType)) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
}

$validCheatTypes = ['tab_switch', 'copy_paste', 'right_click', 'fullscreen_exit', 'keyboard_shortcut'];
if (!in_array($cheatType, $validCheatTypes)) {
    jsonResponse(['success' => false, 'message' => 'Invalid cheat type']);
}

$conn = getDBConnection();

// Verify attempt belongs to student
$stmt = $conn->prepare("SELECT * FROM quiz_attempts WHERE id = ? AND student_id = ?");
$stmt->bind_param("ii", $attemptId, getUserId());
$stmt->execute();
$attempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$attempt) {
    $conn->close();
    jsonResponse(['success' => false, 'message' => 'Invalid attempt']);
}

// Log cheat attempt
$studentId = getUserId();
$stmt = $conn->prepare("INSERT INTO cheat_logs (attempt_id, student_id, cheat_type, description) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $attemptId, $studentId, $cheatType, $description);
$stmt->execute();
$stmt->close();

$conn->close();

jsonResponse(['success' => true, 'message' => 'Cheat logged']);
?>
