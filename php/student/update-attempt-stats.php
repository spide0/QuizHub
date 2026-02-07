<?php
require_once '../config.php';
requireRole('student');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$attemptId = isset($data['attempt_id']) ? intval($data['attempt_id']) : 0;
$tabSwitches = isset($data['tab_switches']) ? intval($data['tab_switches']) : 0;
$copyPasteAttempts = isset($data['copy_paste_attempts']) ? intval($data['copy_paste_attempts']) : 0;
$warnings = isset($data['warnings']) ? intval($data['warnings']) : 0;

if ($attemptId == 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters']);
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

// Update attempt statistics
$stmt = $conn->prepare("
    UPDATE quiz_attempts 
    SET tab_switch_count = ?, copy_paste_count = ?, warning_count = ? 
    WHERE id = ?
");
$stmt->bind_param("iiii", $tabSwitches, $copyPasteAttempts, $warnings, $attemptId);
$stmt->execute();
$stmt->close();

$conn->close();

jsonResponse(['success' => true, 'message' => 'Stats updated']);
?>
