<?php
// login.php - Handle user login
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method']);
}

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Username and password are required']);
}

$conn = getDBConnection();
$username = sanitizeSQL($conn, $username);

// Find user by username or email
$query = "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid username or password']);
}

$user = $result->fetch_assoc();

// Verify password
if (!password_verify($password, $user['password'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid username or password']);
}

// Set session variables
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];

// Log activity
logActivity($conn, $user['id'], 'login', 'User logged in');

$stmt->close();
$conn->close();

jsonResponse([
    'success' => true,
    'message' => 'Login successful',
    'role' => $user['role'],
    'redirect' => $user['role'] . '/dashboard.php'
]);
?>
