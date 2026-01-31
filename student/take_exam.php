<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('student');
$user = getCurrentUser();

$exam_id = $_GET['id'] ?? 0;

// Get exam details
$db = getDB();
$stmt = $db->prepare("SELECT * FROM exams WHERE id = ? AND is_active = 1");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: exams.php');
    exit;
}

// Check if already taken
$stmt = $db->prepare("SELECT id FROM exam_results WHERE user_id = ? AND exam_id = ?");
$stmt->execute([$user['id'], $exam_id]);
if ($stmt->rowCount() > 0) {
    header('Location: exams.php');
    exit;
}

// Get questions
$stmt = $db->prepare("SELECT * FROM questions WHERE exam_id = ?");
$stmt->execute([$exam_id]);
$questions = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $correct_answers = 0;
    
    // Calculate score
    foreach ($questions as $question) {
        $selected = $answers[$question['id']] ?? '';
        if ($selected == $question['correct_answer']) {
            $score += $question['marks'];
            $correct_answers++;
        }
    }
    
    $percentage = ($score / count($questions)) * 100;
    
    // Save result
    $stmt = $db->prepare("INSERT INTO exam_results (user_id, exam_id, score, total_marks, correct_answers, percentage) 
                         VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $user['id'],
        $exam_id,
        $score,
        count($questions),
        $correct_answers,
        $percentage
    ]);
    
    $result_id = $db->lastInsertId();
    
    // Save answers
    foreach ($questions as $question) {
        $selected = $answers[$question['id']] ?? '';
        $is_correct = ($selected == $question['correct_answer']);
        
        $stmt = $db->prepare("INSERT INTO student_answers (result_id, question_id, selected_answer, is_correct, marks_obtained) 
                             VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $result_id,
            $question['id'],
            $selected,
            $is_correct ? 1 : 0,
            $is_correct ? $question['marks'] : 0
        ]);
    }
    
    header("Location: results.php?exam_id=$exam_id&score=$score&percentage=$percentage");
    exit;
}
?>

<?php include '../includes/header.php'; ?>

<div class="card">
    <div class="card-header bg-white">
        <h3 class="card-title mb-0"><?php echo htmlspecialchars($exam['title']); ?></h3>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-8">
                <p class="text-muted"><?php echo htmlspecialchars($exam['description']); ?></p>
            </div>
            <div class="col-md-4">
                <div class="alert alert-info">
                    <h6 class="alert-heading">Exam Instructions</h6>
                    <ul class="mb-0 ps-3">
                        <li>Total questions: <?php echo count($questions); ?></li>
                        <li>Duration: <?php echo $exam['duration_minutes']; ?> minutes</li>
                        <li>Passing score: <?php echo $exam['passing_score']; ?>%</li>
                        <li>Each question carries 1 mark</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <hr>
        
        <form method="POST" action="">
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-item mb-4">
                    <h5>Question <?php echo $index + 1; ?>:</h5>
                    <p class="mb-3"><?php echo htmlspecialchars($question['question_text']); ?></p>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" 
                               name="answers[<?php echo $question['id']; ?>]" 
                               id="q<?php echo $question['id']; ?>_a" value="A">
                        <label class="form-check-label" for="q<?php echo $question['id']; ?>_a">
                            A) <?php echo htmlspecialchars($question['option_a']); ?>
                        </label>
                    </div>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" 
                               name="answers[<?php echo $question['id']; ?>]" 
                               id="q<?php echo $question['id']; ?>_b" value="B">
                        <label class="form-check-label" for="q<?php echo $question['id']; ?>_b">
                            B) <?php echo htmlspecialchars($question['option_b']); ?>
                        </label>
                    </div>
                    
                    <?php if ($question['option_c']): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" 
                               name="answers[<?php echo $question['id']; ?>]" 
                               id="q<?php echo $question['id']; ?>_c" value="C">
                        <label class="form-check-label" for="q<?php echo $question['id']; ?>_c">
                            C) <?php echo htmlspecialchars($question['option_c']); ?>
                        </label>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($question['option_d']): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" 
                               name="answers[<?php echo $question['id']; ?>]" 
                               id="q<?php echo $question['id']; ?>_d" value="D">
                        <label class="form-check-label" for="q<?php echo $question['id']; ?>_d">
                            D) <?php echo htmlspecialchars($question['option_d']); ?>
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                <hr>
            <?php endforeach; ?>
            
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-success btn-lg px-5" onclick="return confirm('Are you sure you want to submit the exam?')">
                    <i class="fas fa-paper-plane me-2"></i>Submit Exam
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>