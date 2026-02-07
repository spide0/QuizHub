<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuizHub - Anti-Cheating Learning Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h2>🎓 QuizHub</h2>
            <p class="auth-subtitle">Anti-Cheating Learning Platform</p>
            
            <form id="loginForm">
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" class="form-control" required 
                           placeholder="Enter your username or email">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required 
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            
            <p class="text-center mt-2">
                Don't have an account? <a href="register.php" style="color: var(--primary-color); font-weight: 600;">Register here</a>
            </p>

            <div class="mt-3" style="background: #F8F9FA; padding: 20px; border-radius: 8px;">
                <p class="text-center text-muted" style="font-size: 0.9rem; margin-bottom: 10px;"><strong>Demo Accounts:</strong></p>
                <p class="text-muted" style="font-size: 0.85rem; margin: 5px 0;">
                    <strong>Admin:</strong> admin / admin123
                </p>
                <p class="text-muted" style="font-size: 0.85rem; margin: 5px 0;">
                    <strong>Teacher:</strong> teacher / teacher123
                </p>
                <p class="text-muted" style="font-size: 0.85rem; margin: 5px 0;">
                    <strong>Student:</strong> student / student123
                </p>
            </div>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>
