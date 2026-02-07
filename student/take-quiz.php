<?php
require_once '../php/config.php';
requireRole('student');

$conn = getDBConnection();
$studentId = getUserId();
$quizId = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

if ($quizId == 0) {
    header('Location: dashboard.php');
    exit();
}

// Get quiz details
$stmt = $conn->prepare("
    SELECT q.*, c.course_name 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    WHERE q.id = ? AND q.is_active = 1
");
$stmt->bind_param("i", $quizId);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quiz) {
    header('Location: dashboard.php');
    exit();
}

// Check if student is enrolled
$stmt = $conn->prepare("
    SELECT * FROM enrollments 
    WHERE student_id = ? AND course_id = ?
");
$stmt->bind_param("ii", $studentId, $quiz['course_id']);
$stmt->execute();
$enrolled = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$enrolled) {
    die('You are not enrolled in this course.');
}

// Check for existing in_progress attempt
$stmt = $conn->prepare("
    SELECT * FROM quiz_attempts 
    WHERE quiz_id = ? AND student_id = ? AND status = 'in_progress'
");
$stmt->bind_param("ii", $quizId, $studentId);
$stmt->execute();
$existingAttempt = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingAttempt) {
    $attemptId = $existingAttempt['id'];
} else {
    // Enforce attempt limit for completed/submitted/flagged attempts
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND status IN ('completed','submitted','flagged')");
    $stmt->bind_param("ii", $quizId, $studentId);
    $stmt->execute();
    $limitRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $completedCount = intval($limitRow['cnt'] ?? 0);
    if ($completedCount >= QUIZ_DEFAULT_MAX_ATTEMPTS) {
        die('You have reached the maximum number of attempts for this quiz.');
    }
    // Create new attempt - student can retake quizzes
    $ipAddress = getClientIP();
    $browserInfo = getBrowserInfo();
    
    $stmt = $conn->prepare("
        INSERT INTO quiz_attempts (quiz_id, student_id, ip_address, browser_info, total_marks, status) 
        VALUES (?, ?, ?, ?, ?, 'in_progress')
    ");
    $stmt->bind_param("iissi", $quizId, $studentId, $ipAddress, $browserInfo, $quiz['total_marks']);
    $stmt->execute();
    $attemptId = $stmt->insert_id;
    $stmt->close();
}

// Get questions
$stmt = $conn->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY question_number");
$stmt->bind_param("i", $quizId);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get existing answers
$stmt = $conn->prepare("SELECT * FROM student_answers WHERE attempt_id = ?");
$stmt->bind_param("i", $attemptId);
$stmt->execute();
$existingAnswers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Create answer map
$answerMap = [];
foreach ($existingAnswers as $answer) {
    $answerMap[$answer['question_id']] = $answer['selected_answer'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - QuizHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="quiz-container">
        <div class="quiz-header">
            <div class="quiz-info">
                <h2><?php echo htmlspecialchars($quiz['title']); ?></h2>
                <p><?php echo htmlspecialchars($quiz['course_name']); ?></p>
            </div>
            <div class="timer" id="timer">
                <span id="timeDisplay"><?php echo $quiz['duration_minutes']; ?>:00</span>
            </div>
        </div>

        <div id="quizProgress" class="progress">
            <div class="progress-bar" id="progressBar" style="width: 0%;">0%</div>
        </div>

        <form id="quizForm" method="POST" action="" onsubmit="return handleQuizSubmit(event)">
            <input type="hidden" name="attempt_id" value="<?php echo $attemptId; ?>">
            <input type="hidden" name="quiz_id" value="<?php echo $quizId; ?>">
            
            <?php if (count($questions) === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <p class="text-center">No questions available for this quiz yet. Please contact your teacher.</p>
                    </div>
                </div>
            <?php else: ?>
            <?php foreach ($questions as $index => $question): ?>
            <div class="question-container" id="question-<?php echo $question['id']; ?>">
                <div class="question-number">
                    Question <?php echo $index + 1; ?> of <?php echo count($questions); ?>
                </div>
                
                <div class="question-text">
                    <?php echo htmlspecialchars($question['question_text']); ?>
                </div>
                
                <div class="question-marks">
                    <strong>Marks:</strong> <?php echo $question['marks']; ?>
                </div>
                
                <div class="options">
                    <?php 
                    $options = ['A' => $question['option_a'], 'B' => $question['option_b'], 
                                'C' => $question['option_c'], 'D' => $question['option_d']];
                    $selectedAnswer = $answerMap[$question['id']] ?? '';
                    ?>
                    
                    <?php foreach ($options as $key => $value): ?>
                    <div class="option <?php echo ($selectedAnswer == $key) ? 'selected' : ''; ?>">
                        <input type="radio" 
                               name="answer_<?php echo $question['id']; ?>" 
                               id="q<?php echo $question['id']; ?>_<?php echo $key; ?>" 
                               value="<?php echo $key; ?>"
                               <?php echo ($selectedAnswer == $key) ? 'checked' : ''; ?>
                               onchange="updateProgress(); saveAnswer(<?php echo $question['id']; ?>, '<?php echo $key; ?>')">
                        <label for="q<?php echo $question['id']; ?>_<?php echo $key; ?>">
                            <strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($value); ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

            <div class="quiz-navigation">
                <div>
                    <button type="button" class="btn btn-secondary" onclick="if(confirm('Are you sure you want to exit? Your progress will be saved.')) window.location.href='dashboard.php'">
                        Save & Exit
                    </button>
                </div>
                <div>
                    <button type="button" class="btn btn-success btn-lg" onclick="if(confirm('Are you sure you want to submit this quiz? You cannot change your answers after submission.')) { submitQuiz(false); }">
                        Submit Quiz
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script src="../js/main.js"></script>
    <script src="../js/anti-cheat.js"></script>
    <script>
        // Quiz configuration
        const attemptId = <?php echo $attemptId; ?>;
        const totalQuestions = <?php echo count($questions); ?>;
        const durationMinutes = <?php echo $quiz['duration_minutes']; ?>;
        let timeRemaining = durationMinutes * 60; // in seconds
        
        // Initialize anti-cheat system
        window.addEventListener('load', function() {
            antiCheat.initialize(attemptId);
            startTimer();
            updateProgress();
            
            // Add change listeners to all radio buttons
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    // Update selected state visually
                    const parent = this.closest('.option');
                    const siblings = parent.parentElement.querySelectorAll('.option');
                    siblings.forEach(s => s.classList.remove('selected'));
                    parent.classList.add('selected');
                });
            });
        });
        
        // Timer function
        function startTimer() {
            const timerElement = document.getElementById('timeDisplay');
            const timerContainer = document.getElementById('timer');
            
            const countdown = setInterval(function() {
                timeRemaining--;
                
                const minutes = Math.floor(timeRemaining / 60);
                const seconds = timeRemaining % 60;
                timerElement.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
                
                // Warning when 5 minutes remaining
                if (timeRemaining === 300) {
                    timerContainer.classList.add('warning');
                    showAlert('⚠️ 5 minutes remaining!', 'warning');
                }
                
                // Warning when 1 minute remaining
                if (timeRemaining === 60) {
                    showAlert('⚠️ 1 minute remaining!', 'danger');
                }
                
                // Time's up
                if (timeRemaining <= 0) {
                    clearInterval(countdown);
                    alert('Time is up! Your quiz will be automatically submitted.');
                    submitQuiz(true);
                }
            }, 1000);
        }
        
        // Update progress bar
        function updateProgress() {
            let answeredCount = 0;
            const questions = document.querySelectorAll('.question-container');
            
            questions.forEach(question => {
                const radios = question.querySelectorAll('input[type="radio"]');
                const isAnswered = Array.from(radios).some(radio => radio.checked);
                if (isAnswered) answeredCount++;
            });
            
            const percentage = (answeredCount / totalQuestions) * 100;
            const progressBar = document.getElementById('progressBar');
            progressBar.style.width = percentage + '%';
            progressBar.textContent = Math.round(percentage) + '%';
        }
        
        // Save answer to server (auto-save)
        async function saveAnswer(questionId, answer) {
            try {
                await fetch('../php/student/save-answer.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        attempt_id: attemptId,
                        question_id: questionId,
                        answer: answer
                    })
                });
            } catch (error) {
                console.error('Failed to save answer:', error);
            }
        }
        
        // Handle quiz form submission
        function handleQuizSubmit(event) {
            event.preventDefault();
            submitQuiz(false);
            return false;
        }
        
        // Submit quiz function
        function submitQuiz(autoSubmit = false) {
            // Deactivate anti-cheat overlay to allow submission
            if (window.antiCheat) {
                window.antiCheat.isActive = false;
            }
            
            // Prepare form data
            const formData = new FormData(document.getElementById('quizForm'));
            formData.append('auto_submit', autoSubmit ? '1' : '0');
            
            // Submit via AJAX to proper path in same directory
            fetch('./submit-quiz.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    if (window.antiCheat) {
                        window.antiCheat.deactivate();
                    }
                    window.location.href = './quiz-result.php?attempt_id=' + attemptId;
                } else {
                    alert('Error: ' + (data.message || 'Failed to submit quiz'));
                }
            })
            .catch(error => {
                console.error('Submission error:', error);
                alert('An error occurred during submission: ' + error.message + '. Please contact your instructor.');
            });
        }
        
        // Prevent accidental page reload
        window.addEventListener('beforeunload', function(e) {
            if (antiCheat.isActive) {
                e.preventDefault();
                e.returnValue = 'Your quiz is still in progress. Are you sure you want to leave?';
                return e.returnValue;
            }
        });
    </script>
</body>
</html>
