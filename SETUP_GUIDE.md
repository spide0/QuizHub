# QuizHub - Quick Setup Guide

## 🚀 Quick Start (5 Minutes)

### Step 1: Install XAMPP
1. Download XAMPP from https://www.apachefriends.org/
2. Install XAMPP to `C:\xampp`
3. Start XAMPP Control Panel
4. Click "Start" for Apache and MySQL

### Step 2: Setup Files
1. Copy the entire `QuizHub` folder to `C:\xampp\htdocs\`
2. Final path should be: `C:\xampp\htdocs\QuizHub\`

### Step 3: Create Database
1. Open browser and go to: `http://localhost/phpmyadmin`
2. Click "New" (left sidebar)
3. Database name: `quizhub`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"
6. Click on `quizhub` database
7. Click "Import" tab
8. Click "Choose File" and select `database.sql` from QuizHub folder
9. Click "Go" at the bottom
10. Wait for success message

### Step 4: Verify Setup
1. Open browser
2. Go to: `http://localhost/QuizHub/`
3. You should see the login page

### Step 5: Login
Use these demo accounts:

**Admin:**
- Username: `admin`
- Password: `admin123`

**Teacher:**
- Username: `teacher`
- Password: `teacher123`

**Student:**
- Username: `student`
- Password: `student123`

## ✅ Verification Checklist

- [ ] XAMPP Apache is running (green in control panel)
- [ ] XAMPP MySQL is running (green in control panel)
- [ ] Database `quizhub` exists in phpMyAdmin
- [ ] Database has 10 tables (users, courses, materials, quizzes, etc.)
- [ ] QuizHub folder is in `C:\xampp\htdocs\`
- [ ] Can access `http://localhost/QuizHub/`
- [ ] Login page displays correctly
- [ ] Can login with demo accounts

## 🎯 Testing the Application

### As Admin
1. Login with admin credentials
2. Go to "Manage Users" - see teacher and student accounts
3. Go to "Reports" - view quiz attempts and anti-cheat logs

### As Teacher
1. Login with teacher credentials
2. Go to "My Courses" - create a new course
3. Go to "Upload Material" - upload a PDF file
4. Go to "Create Quiz" - create a quiz with questions

### As Student
1. Login with student credentials
2. View available courses on dashboard
3. Click "Take Quiz" on any available quiz
4. Experience the anti-cheat system:
   - Try switching tabs (WARNING!)
   - Try copying text (BLOCKED!)
   - Try right-clicking (DISABLED!)
5. Complete and submit the quiz
6. View your results

## 🔧 Common Issues & Solutions

### Issue: "Connection failed" error
**Solution:** 
- Make sure MySQL is running in XAMPP
- Check database name is `quizhub`
- Verify credentials in `php/config.php`

### Issue: "Database not found" error
**Solution:**
- Create database named `quizhub` in phpMyAdmin
- Import `database.sql` file

### Issue: Can't upload files
**Solution:**
- Check `uploads` folder exists
- Right-click `uploads` folder → Properties → Security → Edit → Allow Full Control

### Issue: Anti-cheat not working
**Solution:**
- Make sure JavaScript is enabled in browser
- Try in Chrome or Firefox
- Check browser console for errors (F12)

### Issue: Page not found (404)
**Solution:**
- Verify URL is `http://localhost/QuizHub/` (capital Q and H)
- Check folder name is exactly `QuizHub`
- Restart Apache in XAMPP

## 📱 Browser Compatibility

✅ **Recommended Browsers:**
- Google Chrome (Latest)
- Mozilla Firefox (Latest)
- Microsoft Edge (Latest)

⚠️ **Limited Support:**
- Internet Explorer (Not recommended)
- Safari (Some anti-cheat features may not work)

## 🎓 Features to Test

### Anti-Cheat System
1. **Tab Switching Detection**
   - Start a quiz
   - Press Alt+Tab or click another tab
   - See warning message
   - Check violation count in banner

2. **Copy-Paste Prevention**
   - Start a quiz
   - Try Ctrl+C on question text
   - Try Ctrl+V in answer
   - See warning messages

3. **Right-Click Disabled**
   - Start a quiz
   - Right-click anywhere
   - See "Right-click is disabled" message

4. **Fullscreen Mode**
   - Quiz forces fullscreen
   - Press Esc to exit fullscreen
   - See warning and auto re-enter fullscreen

5. **Warning System**
   - Get 3 violations
   - Quiz auto-submits
   - All violations logged in database

### Material Download
1. Teacher uploads PDF/DOC file
2. Student downloads the material
3. Download count increments

### Quiz Results
1. Complete a quiz
2. View detailed results
3. See correct/incorrect answers
4. Download PDF report

## 📊 Database Structure

The system includes these tables:
- `users` - User accounts (admin, teacher, student)
- `courses` - Course information
- `materials` - Uploaded course materials
- `quizzes` - Quiz details
- `questions` - Quiz questions and options
- `quiz_attempts` - Student quiz attempts
- `student_answers` - Student answers for each question
- `cheat_logs` - Anti-cheat violation logs
- `enrollments` - Student course enrollments
- `system_logs` - System activity logs

## 🔐 Security Notes

### Default Passwords
⚠️ **IMPORTANT:** Change default passwords after first login!

### Production Deployment
If deploying to live server:
1. Change all default passwords
2. Update `php/config.php` with production database credentials
3. Set proper folder permissions
4. Use HTTPS (SSL certificate)
5. Update `BASE_URL` in config.php

## 📞 Need Help?

1. Read the full `README.md` file
2. Check browser console (F12) for JavaScript errors
3. Check Apache error logs in XAMPP
4. Verify all files are in correct locations
5. Try with default demo accounts first

## 🎉 Success Indicators

You've successfully set up QuizHub when:
- ✅ You can login with demo accounts
- ✅ Admin can see user management
- ✅ Teacher can create courses and quizzes
- ✅ Student can take quizzes
- ✅ Anti-cheat warnings appear during quiz
- ✅ Results are generated and downloadable
- ✅ Materials can be uploaded and downloaded

## 🚀 Next Steps

1. **Create Your Own Admin Account**
   - Register a new account as teacher
   - Login as admin
   - Change that user's role to admin in database

2. **Customize the Platform**
   - Update colors in `css/style.css`
   - Modify anti-cheat warning limit in `js/anti-cheat.js`
   - Add your institution's logo

3. **Add Real Content**
   - Create actual courses
   - Upload real course materials
   - Create comprehensive quizzes
   - Enroll students

4. **Monitor Usage**
   - Check system logs regularly
   - Review anti-cheat reports
   - Monitor quiz attempts
   - Download and archive results

## 📚 Additional Resources

- Full documentation: `README.md`
- Database schema: `database.sql`
- Configuration: `php/config.php`
- Anti-cheat code: `js/anti-cheat.js`

---

**Ready to Start!** 🎓

Open your browser and go to: **http://localhost/QuizHub/**

Happy Learning! 🚀
