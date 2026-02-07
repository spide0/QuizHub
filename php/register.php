<?php
// register.php - Handle user registration
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method']);
}

$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$full_name = $_POST['full_name'] ?? '';
$role = $_POST['role'] ?? '';

// Validation
if (empty($username) || empty($email) || empty($password) || empty($full_name) || empty($role)) {
    jsonResponse(['success' => false, 'message' => 'All fields are required']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email format']);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters']);
}

if (!in_array($role, ['teacher', 'student'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid role selected']);
}

$conn = getDBConnection();

// Check if username or email already exists
$checkQuery = "SELECT * FROM users WHERE username = ? OR email = ?";
$stmt = $conn->prepare($checkQuery);
$stmt->bind_param("ss", $username, $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt->close();
    $conn->close();
    jsonResponse(['success' => false, 'message' => 'Username or email already exists']);
}
$stmt->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$insertQuery = "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insertQuery);
$stmt->bind_param("sssss", $username, $email, $hashedPassword, $full_name, $role);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    logActivity($conn, $userId, 'register', 'New user registered');
    
    $stmt->close();
    $conn->close();
    
    jsonResponse([
        'success' => true,
        'message' => 'Registration successful! You can now login.',
        'redirect' => 'index.php'
    ]);
} else {
    $stmt->close();
    $conn->close();
    jsonResponse(['success' => false, 'message' => 'Registration failed. Please try again.']);
}
?>
