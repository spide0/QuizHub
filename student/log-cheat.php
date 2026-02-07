<?php
require_once '../php/config.php';
requireRole('student');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$attemptId = isset($data['attempt_id']) ? intval($data['attempt_id']) : 0;
$cheatType = isset($data['cheat_type']) ? $data['cheat_type'] : '';
$description = isset($data['description']) ? $data['description'] : '';

if ($attemptId == 0 || empty($cheatType)) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
}

$conn = getDBConnection();
$studentId = getUserId();

// Verify attempt belongs to student
$stmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE id = ? AND student_id = ?");
$stmt->bind_param("ii", $attemptId, $studentId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    $conn->close();
    jsonResponse(['success' => false, 'message' => 'Invalid attempt']);
}
$stmt->close();

// Log the cheat attempt if needed (for now just update stats during submission)
// This can be extended to store individual cheat events in a separate table

$conn->close();
jsonResponse(['success' => true, 'message' => 'Cheat attempt logged']);
?>
