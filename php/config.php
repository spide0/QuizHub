<?php
// config.php - Database Configuration and Core Functions
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'quizhub');

// Application Configuration
define('BASE_URL', '/QuizHub/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MATERIALS_PATH', UPLOAD_PATH . 'materials/');
define('RESULTS_PATH', UPLOAD_PATH . 'results/');
// Default quiz attempt limit per student per quiz (set to 3). Adjust if needed.
define('QUIZ_DEFAULT_MAX_ATTEMPTS', 3);

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Create upload directories if they don't exist
if (!file_exists(MATERIALS_PATH)) {
    mkdir(MATERIALS_PATH, 0777, true);
}
if (!file_exists(RESULTS_PATH)) {
    mkdir(RESULTS_PATH, 0777, true);
}

// Authentication Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$allowedRoles)) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit();
    }
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserName() {
    return $_SESSION['full_name'] ?? '';
}

// Security Functions
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function sanitizeSQL($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

// Utility Functions
function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit();
}

function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function getBrowserInfo() {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

// Log system activity
function logActivity($conn, $userId, $action, $description = '') {
    $ip = getClientIP();
    $stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $userId, $action, $description, $ip);
    $stmt->execute();
    $stmt->close();
}

// Format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Date formatting
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

// Generate unique filename
function generateUniqueFileName($originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $baseName = pathinfo($originalName, PATHINFO_FILENAME);
    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $baseName);
    return $safeName . '_' . time() . '_' . uniqid() . '.' . $extension;
}

// Allowed file types for materials
function isAllowedFileType($filename) {
    $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar'];
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, $allowedExtensions);
}

// Calculate quiz percentage
function calculatePercentage($score, $total) {
    if ($total == 0) return 0;
    return round(($score / $total) * 100, 2);
}

// Get time remaining for quiz
function getTimeRemaining($startTime, $durationMinutes) {
    $endTime = strtotime($startTime) + ($durationMinutes * 60);
    $now = time();
    $remaining = $endTime - $now;
    
    if ($remaining <= 0) {
        return 0;
    }
    
    return $remaining;
}

// Format seconds to minutes:seconds
function formatTime($seconds) {
    $minutes = floor($seconds / 60);
    $secs = $seconds % 60;
    return sprintf("%02d:%02d", $minutes, $secs);
}
?>
