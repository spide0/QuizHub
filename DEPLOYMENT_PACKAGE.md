# 📦 Deployment Package - Files to Upload

## Pre-Deployment Checklist

- [ ] Backup current database
- [ ] Backup current QuizHub folder
- [ ] Stop any running processes
- [ ] Clear browser cache (all users)
- [ ] Prepare test user accounts

---

## Files to Deploy

### 🔄 Files to REPLACE (Updated)

#### 1. `student/take-quiz.php`
```
Location: /QuizHub/student/take-quiz.php
Size: ~10KB
Changes:
  - Form action updated
  - Submit button behavior changed
  - submitQuiz() function rewritten
  - Error handling improved
Action: Upload and replace
```

#### 2. `js/anti-cheat.js`
```
Location: /QuizHub/js/anti-cheat.js
Size: ~15KB
Changes:
  - Fixed fetch paths (3 locations)
  - Better error handling
  - Submission flow integration
Action: Upload and replace
```

---

### 📝 Files to CREATE (New)

#### 1. `student/submit-quiz.php`
```
Location: /QuizHub/student/submit-quiz.php
Size: ~2KB
Content: New file
Purpose: Main quiz submission endpoint
Action: Create new file
```

#### 2. `student/log-cheat.php`
```
Location: /QuizHub/student/log-cheat.php
Size: ~1KB
Content: New file
Purpose: Logs cheat attempts
Action: Create new file
```

#### 3. `student/update-attempt-stats.php`
```
Location: /QuizHub/student/update-attempt-stats.php
Size: ~1.5KB
Content: New file
Purpose: Tracks violation statistics
Action: Create new file
```

---

### 📖 Documentation (Optional but Recommended)

#### 1. `QUIZ_SUBMISSION_FIX.md`
```
Location: /QuizHub/QUIZ_SUBMISSION_FIX.md
Purpose: Technical overview
Action: Create new file (informational)
```

#### 2. `IMPLEMENTATION_COMPLETE.md`
```
Location: /QuizHub/IMPLEMENTATION_COMPLETE.md
Purpose: Complete implementation guide
Action: Create new file (informational)
```

#### 3. `VERIFICATION_CHECKLIST.md`
```
Location: /QuizHub/VERIFICATION_CHECKLIST.md
Purpose: Testing and verification guide
Action: Create new file (informational)
```

#### 4. `QUICK_REFERENCE.md`
```
Location: /QuizHub/QUICK_REFERENCE.md
Purpose: Quick start guide
Action: Create new file (informational)
```

#### 5. `IMPLEMENTATION_SUMMARY.md`
```
Location: /QuizHub/IMPLEMENTATION_SUMMARY.md
Purpose: Visual summary of changes
Action: Create new file (informational)
```

---

## File Listing for Upload

### Essential Files (MUST UPLOAD - 2 files)
```
[REPLACE]
1. student/take-quiz.php
2. js/anti-cheat.js

[CREATE]
3. student/submit-quiz.php
4. student/log-cheat.php
5. student/update-attempt-stats.php
```

### Optional Documentation (Recommended - 5 files)
```
[CREATE]
6. QUIZ_SUBMISSION_FIX.md
7. IMPLEMENTATION_COMPLETE.md
8. VERIFICATION_CHECKLIST.md
9. QUICK_REFERENCE.md
10. IMPLEMENTATION_SUMMARY.md
```

---

## Upload Instructions

### Using FTP/SFTP:
```
1. Connect to server
2. Navigate to /QuizHub/ directory
3. Upload student/take-quiz.php (REPLACE existing)
4. Upload js/anti-cheat.js (REPLACE existing)
5. Upload student/submit-quiz.php (NEW)
6. Upload student/log-cheat.php (NEW)
7. Upload student/update-attempt-stats.php (NEW)
8. Upload documentation files (OPTIONAL)
9. Set permissions: 644 for PHP files, 644 for MD files
```

### Using Control Panel:
```
1. Login to hosting control panel
2. File Manager
3. Navigate to /QuizHub/student/
4. Upload take-quiz.php (REPLACE)
5. Upload submit-quiz.php (NEW)
6. Upload log-cheat.php (NEW)
7. Upload update-attempt-stats.php (NEW)
8. Navigate to /QuizHub/js/
9. Upload anti-cheat.js (REPLACE)
10. Navigate to /QuizHub/
11. Upload MD files (OPTIONAL)
```

### Using Git/SSH:
```bash
# SSH into server
ssh user@server

# Navigate to QuizHub
cd /var/www/html/QuizHub

# Replace files
cp ~/backup/student/take-quiz.php student/
cp ~/backup/js/anti-cheat.js js/

# Create new files
touch student/submit-quiz.php
touch student/log-cheat.php
touch student/update-attempt-stats.php

# Copy content
cat > student/submit-quiz.php << 'EOF'
[paste content from IMPLEMENTATION_COMPLETE.md]
EOF

# Set permissions
chmod 644 student/take-quiz.php
chmod 644 js/anti-cheat.js
chmod 644 student/submit-quiz.php
chmod 644 student/log-cheat.php
chmod 644 student/update-attempt-stats.php

# Optional: upload docs
cp ~/docs/*.md .
```

---

## Verification After Upload

### Check File Permissions:
```bash
ls -la student/take-quiz.php        # Should be -rw-r--r--
ls -la js/anti-cheat.js             # Should be -rw-r--r--
ls -la student/submit-quiz.php      # Should be -rw-r--r--
ls -la student/log-cheat.php        # Should be -rw-r--r--
ls -la student/update-attempt-stats.php  # Should be -rw-r--r--
```

### Check File Exists:
```bash
test -f student/submit-quiz.php && echo "✓ Found" || echo "✗ Missing"
test -f student/log-cheat.php && echo "✓ Found" || echo "✗ Missing"
test -f student/update-attempt-stats.php && echo "✓ Found" || echo "✗ Missing"
```

### Test PHP Syntax:
```bash
php -l student/submit-quiz.php
php -l student/log-cheat.php
php -l student/update-attempt-stats.php
```

---

## Post-Upload Testing

### Test 1: File Accessibility
```
1. Open browser
2. Navigate to: http://localhost:3000/QuizHub/student/submit-quiz.php
3. Should see PHP error (not 404)
4. Indicates file is accessible
```

### Test 2: Database Connection
```
1. Login as student
2. Start a quiz
3. Submit it
4. Check if quiz_attempts table updated
5. Verify score is saved
```

### Test 3: Full Submission Flow
```
1. Login as student
2. Take full quiz
3. Click Submit
4. Confirm dialog
5. Redirected to results
6. ✅ No 404 error
```

### Test 4: Anti-Cheat System
```
1. Start quiz
2. Try to tab switch
3. Should get warning
4. Try copy/paste
5. Should be blocked
6. 3 violations → auto-submit
```

---

## Rollback Procedure (If Issues)

### Quick Rollback:
```bash
# If something goes wrong:

# 1. Restore from backup
cp /backup/student/take-quiz.php student/
cp /backup/js/anti-cheat.js js/

# 2. Remove new files (optional)
rm student/submit-quiz.php
rm student/log-cheat.php
rm student/update-attempt-stats.php

# 3. Clear browser cache (tell users)
# 4. Restart web server
sudo systemctl restart apache2
sudo systemctl restart nginx
```

---

## Database Verification

### Verify quiz_attempts Table:
```sql
-- Check table exists
SHOW TABLES LIKE 'quiz_attempts';

-- Check required columns
SHOW COLUMNS FROM quiz_attempts;

-- Expected columns:
-- id, quiz_id, student_id, score, percentage, status
-- tab_switch_count, copy_paste_count, warning_count
-- ip_address, browser_info, start_time, end_time, total_marks
```

### Verify student_answers Table:
```sql
-- Check table exists
SHOW TABLES LIKE 'student_answers';

-- Check columns
SHOW COLUMNS FROM student_answers;

-- Expected columns:
-- id, attempt_id, question_id, selected_answer, is_correct
```

### Verify questions Table:
```sql
-- Check table exists
SHOW TABLES LIKE 'questions';

-- Check columns
SHOW COLUMNS FROM questions;

-- Expected columns:
-- id, quiz_id, question_number, question_text, option_a, option_b, option_c, option_d
-- correct_answer, marks
```

---

## File Checksums (For Verification)

### Size Check (Approximate):
```
student/take-quiz.php:          ~11KB
js/anti-cheat.js:               ~15KB
student/submit-quiz.php:        ~2KB
student/log-cheat.php:          ~1KB
student/update-attempt-stats.php: ~1.5KB
```

### Line Count Check:
```
student/take-quiz.php:          ~344 lines
js/anti-cheat.js:               ~475 lines
student/submit-quiz.php:        ~84 lines
student/log-cheat.php:          ~31 lines
student/update-attempt-stats.php: ~48 lines
```

---

## Common Issues & Solutions

### Issue: 404 Still Occurring
**Solution:**
1. Verify `student/submit-quiz.php` exists
2. Check file permissions (644)
3. Clear browser cache (Ctrl+Shift+Delete)
4. Restart web server

### Issue: JSON Parse Error
**Solution:**
1. Check PHP error logs
2. Verify database connection
3. Test endpoint manually
4. Check Content-Type header

### Issue: Anti-Cheat Not Working
**Solution:**
1. Verify `js/anti-cheat.js` uploaded
2. Clear browser cache
3. Check console errors (F12)
4. Verify paths in JS file

### Issue: Scores Not Saving
**Solution:**
1. Check database connection
2. Verify `student_answers` records exist
3. Check `questions.marks` values
4. Run test query manually

---

## Support Contact

For deployment issues:
1. Check error logs: `/var/log/apache2/error.log`
2. Check PHP logs: Check hosting control panel
3. Review browser console: Press F12
4. Check file permissions: `ls -la`
5. Test database: Use phpMyAdmin or MySQL CLI

---

## Final Checklist Before Going Live

- [ ] All 5 essential files uploaded
- [ ] File permissions set to 644
- [ ] Database tables verified
- [ ] PHP syntax validated (php -l)
- [ ] Test quiz submission works
- [ ] Anti-cheat system functioning
- [ ] Results page displays correctly
- [ ] No console errors (F12)
- [ ] Tested on multiple browsers
- [ ] Informed users of changes
- [ ] Backup created
- [ ] Monitoring enabled

---

## Deployment Verification

After upload, run this quick test:

```bash
# 1. Check files exist
test -f student/take-quiz.php && echo "✓ take-quiz.php" || echo "✗ MISSING"
test -f js/anti-cheat.js && echo "✓ anti-cheat.js" || echo "✗ MISSING"
test -f student/submit-quiz.php && echo "✓ submit-quiz.php" || echo "✗ MISSING"
test -f student/log-cheat.php && echo "✓ log-cheat.php" || echo "✗ MISSING"
test -f student/update-attempt-stats.php && echo "✓ update-attempt-stats.php" || echo "✗ MISSING"

# 2. Check PHP syntax
php -l student/take-quiz.php
php -l js/anti-cheat.js
php -l student/submit-quiz.php
php -l student/log-cheat.php
php -l student/update-attempt-stats.php

# 3. Check permissions
stat -c "%a %n" student/take-quiz.php
stat -c "%a %n" js/anti-cheat.js
stat -c "%a %n" student/submit-quiz.php
stat -c "%a %n" student/log-cheat.php
stat -c "%a %n" student/update-attempt-stats.php

# All should show: 644 (rw-r--r--)
```

---

## 🎉 Ready to Deploy!

All files are ready for upload. Follow the instructions above and verify each step.

**Questions?** Refer to QUICK_REFERENCE.md or IMPLEMENTATION_COMPLETE.md

**Status:** ✅ Ready for Production
**Date:** December 13, 2025
