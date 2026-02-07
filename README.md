# 🎓 QuizHub - Anti-Cheating Learning Platform

A comprehensive web-based learning management system with advanced anti-cheating features for online quizzes and exams.

## 📋 Features

### Core Functionality
- **Three User Roles**: Admin, Teacher, and Student
- **Course Management**: Teachers can create and manage courses
- **Material Upload**: Teachers can upload course materials (PDF, DOC, PPT, etc.)
- **Quiz Creation**: Teachers can create quizzes with multiple-choice questions
- **Quiz Taking**: Students can take quizzes with real-time timer
- **Results & Analytics**: Comprehensive results with detailed reports
- **Downloadable Materials**: Students can download course materials
- **Downloadable Results**: Print-friendly PDF results

### Anti-Cheating System
The platform implements a robust anti-cheating system that monitors:

1. **Tab Switching Detection**
   - Detects when students switch browser tabs
   - Logs every tab switch attempt
   - Issues warnings for each violation

2. **Copy-Paste Prevention**
   - Blocks copy (Ctrl+C) operations
   - Blocks paste (Ctrl+V) operations
   - Blocks cut (Ctrl+X) operations
   - Logs all copy-paste attempts

3. **Right-Click Disabled**
   - Context menu is disabled during quizzes
   - Prevents easy access to browser functions

4. **Keyboard Shortcut Blocking**
   - Blocks common shortcuts (F12, Ctrl+U, Ctrl+Shift+I, etc.)
   - Prevents access to developer tools
   - Blocks print screen functionality

5. **Fullscreen Mode**
   - Forces fullscreen mode during quizzes
   - Detects fullscreen exits
   - Issues warnings when fullscreen is exited

6. **Warning System**
   - Students get 3 warnings before auto-submission
   - Each violation is logged with timestamp
   - Visual warnings displayed on screen
   - Permanent warning banner shows violation count

7. **Cheat Logging**
   - All violations are logged in the database
   - Detailed timestamps for each incident
   - Reports available for teachers and admins
   - Flagged attempts are highlighted in reports

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB
- **Server**: Apache/Nginx (XAMPP/WAMP recommended for local development)

## 📦 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Web browser (Chrome, Firefox, Edge recommended)

### Step 1: Setup Web Server
1. Download and install [XAMPP](https://www.apachefriends.org/) or [WAMP](https://www.wampserver.com/)
2. Start Apache and MySQL services

### Step 2: Extract Files
1. Extract the QuizHub folder to your web server directory:
   - **XAMPP**: `C:\xampp\htdocs\QuizHub`
   - **WAMP**: `C:\wamp64\www\QuizHub`

### Step 3: Create Database
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "New" to create a database
3. Name it `quizhub`
4. Go to the "Import" tab
5. Select the `database.sql` file from the QuizHub folder
6. Click "Go" to import

### Step 4: Configure Database Connection
1. Open `php/config.php`
2. Update database credentials if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default is empty for XAMPP/WAMP
define('DB_NAME', 'quizhub');
```

### Step 5: Set Folder Permissions
Ensure the `uploads` folder has write permissions:
- **Windows**: Right-click folder → Properties → Security → Edit → Allow Full Control
- **Linux/Mac**: `chmod -R 755 uploads/`

### Step 6: Access the Application
1. Open your browser
2. Navigate to: `http://localhost/QuizHub/`
3. Login with demo accounts (see below)

## 👤 Default User Accounts

The system comes with three pre-configured demo accounts:

### Admin Account
- **Username**: `admin`
- **Password**: `admin123`
- **Access**: Full system control, user management, view all reports

### Teacher Account
- **Username**: `teacher`
- **Password**: `teacher123`
- **Access**: Create courses, upload materials, create quizzes, view results

### Student Account
- **Username**: `student`
- **Password**: `student123`
- **Access**: Enroll in courses, view materials, take quizzes, view results

## 📖 User Guide

### For Admin

#### Dashboard
- View platform statistics (users, courses, quizzes)
- Monitor recent system activity
- Access quick actions

#### Manage Users
- View all registered users
- Activate/deactivate user accounts
- Delete users
- Filter by role (teacher/student)

#### View Reports
- See all quiz attempts
- View anti-cheat violations
- Flag suspicious attempts
- Download detailed reports
- Monitor tab switches and copy-paste attempts

### For Teachers

#### Dashboard
- Overview of your courses and quizzes
- View enrolled students
- Monitor quiz attempts

#### Create Course
1. Go to "My Courses"
2. Click "Create New Course"
3. Enter course code, name, and description
4. Click "Create"

#### Upload Materials
1. Go to "Upload Material"
2. Select a course
3. Enter material title
4. Choose file (PDF, DOC, PPT, etc.)
5. Click "Upload"

#### Create Quiz
1. Go to "Create Quiz"
2. Select course
3. Enter quiz title, description, duration
4. Add questions with 4 options each
5. Mark correct answers
6. Set marks for each question
7. Click "Create Quiz"

#### View Results
- See all quiz attempts
- View individual student performance
- Download detailed reports
- Monitor anti-cheat violations

### For Students

#### Dashboard
- View enrolled courses
- See available quizzes
- Track your progress
- View recent results

#### Take Quiz
1. Click "Start Quiz" on any available quiz
2. Read anti-cheat warning carefully
3. Click "I Understand - Start Quiz"
4. Quiz enters fullscreen mode
5. Answer questions (auto-saved)
6. Submit when completed or time expires

**Important**: During quiz
- Do NOT switch tabs (detected and logged)
- Do NOT copy/paste (blocked and logged)
- Do NOT exit fullscreen (detected and logged)
- You have 3 warnings before auto-submission

#### View Materials
1. Go to "Materials"
2. Browse by course
3. Click "Download" to get materials

#### View Results
- See your quiz scores
- View correct answers
- Download result reports
- Check for any violation flags

## 🔒 Security Features

### Password Security
- Passwords are hashed using PHP's `password_hash()` with bcrypt
- Never stored in plain text
- Secure password verification

### Session Management
- PHP sessions for user authentication
- Session timeout after inactivity
- Secure session variables

### SQL Injection Prevention
- Prepared statements for all database queries
- Input sanitization and validation
- SQL escaping for user inputs

### XSS Protection
- HTML special characters encoding
- Input validation and sanitization
- Content Security Policy headers recommended

### Anti-Cheat Implementation
- Client-side monitoring with JavaScript
- Server-side logging for all violations
- Real-time statistics updates
- Comprehensive audit trails

## 📁 Project Structure

```
QuizHub/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   ├── manage-users.php
│   └── view-reports.php
├── teacher/                # Teacher panel pages
│   ├── dashboard.php
│   ├── my-courses.php
│   ├── upload-material.php
│   └── create-quiz.php
├── student/                # Student panel pages
│   ├── dashboard.php
│   ├── take-quiz.php
│   ├── view-materials.php
│   └── my-results.php
├── php/                    # Backend PHP files
│   ├── config.php         # Database & core config
│   ├── login.php          # Login handler
│   ├── register.php       # Registration handler
│   ├── logout.php         # Logout handler
│   ├── download-material.php
│   ├── download-result.php
│   └── student/           # Student API endpoints
│       ├── save-answer.php
│       ├── submit-quiz.php
│       ├── log-cheat.php
│       └── update-attempt-stats.php
├── css/                    # Stylesheets
│   └── style.css          # Main CSS file
├── js/                     # JavaScript files
│   ├── main.js            # Core functions
│   └── anti-cheat.js      # Anti-cheat system
├── uploads/                # Uploaded files
│   ├── materials/         # Course materials
│   └── results/           # Generated results
├── database.sql            # Database schema
├── index.php              # Login page
├── register.php           # Registration page
└── README.md              # Documentation
```

## 🎯 Key Functionalities

### 1. User Authentication
- Secure login/logout
- Role-based access control
- Session management
- User registration

### 2. Course Management
- Create courses
- Edit course details
- View enrolled students
- Course materials management

### 3. Material Management
- Upload files (multiple formats)
- Download tracking
- File size management
- Organized by course

### 4. Quiz Management
- Create quizzes with multiple questions
- Set duration and marks
- Activate/deactivate quizzes
- Edit quiz details

### 5. Quiz Taking
- Real-time timer
- Auto-save answers
- Progress tracking
- Anti-cheat monitoring
- Auto-submission on timeout

### 6. Results & Reports
- Detailed score reports
- Question-wise analysis
- Anti-cheat violation reports
- Downloadable PDF reports
- Student performance tracking

### 7. Anti-Cheat Monitoring
- Real-time violation detection
- Comprehensive logging
- Warning system
- Auto-submission on violations
- Detailed audit trails

## 🔧 Customization

### Modify Anti-Cheat Settings
Edit `js/anti-cheat.js`:
```javascript
this.maxWarnings = 3;  // Change warning limit
```

### Change Database Credentials
Edit `php/config.php`:
```php
define('DB_HOST', 'your_host');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'your_database');
```

### Modify Allowed File Types
Edit `php/config.php`:
```php
function isAllowedFileType($filename) {
    $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar'];
    // Add or remove file types as needed
}
```

### Change Quiz Duration Limits
Edit teacher quiz creation page to add validation for duration.

### Customize Email Notifications
Add SMTP configuration in `php/config.php` and create email functions.

## 🐛 Troubleshooting

### Database Connection Error
- Verify MySQL service is running
- Check database credentials in `php/config.php`
- Ensure database `quizhub` exists

### File Upload Error
- Check `uploads` folder permissions
- Verify PHP upload_max_filesize in `php.ini`
- Check post_max_size in `php.ini`

### Anti-Cheat Not Working
- Ensure JavaScript is enabled in browser
- Check browser console for errors
- Verify anti-cheat.js is loaded
- Test in different browsers

### Session Issues
- Check PHP session configuration
- Clear browser cookies
- Verify session_start() is called
- Check folder permissions for session storage

### Fullscreen Not Working
- Some browsers block fullscreen requests
- User must interact with page first
- Check browser fullscreen permissions

## 📝 Development Notes

### Adding New Features
1. Follow MVC pattern
2. Use prepared statements for database queries
3. Sanitize all user inputs
4. Add appropriate comments
5. Test thoroughly

### Database Modifications
1. Backup database before changes
2. Use migrations for version control
3. Update `database.sql` file
4. Test on development environment first

### Security Best Practices
1. Never commit sensitive credentials
2. Use HTTPS in production
3. Implement rate limiting for login
4. Regular security audits
5. Keep PHP and MySQL updated

## 🤝 Support

For issues or questions:
1. Check this README thoroughly
2. Review the code comments
3. Check browser console for errors
4. Verify database connections

## 📜 License

This project is provided for educational purposes. You may modify and use it for your institution's needs.

## 🎉 Credits

Developed as a comprehensive anti-cheating learning platform demonstrating:
- Full-stack web development
- Real-time monitoring systems
- Security best practices
- User experience design
- Database management

---

**Version**: 1.0.0  
**Last Updated**: December 2025  
**Author**: QuizHub Development Team
