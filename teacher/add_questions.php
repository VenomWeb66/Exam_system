<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireRole('teacher');
$user = getCurrentUser();

$exam_id = $_GET['exam_id'] ?? 0;
$db = getDB();

// Get exam details
$stmt = $db->prepare("SELECT * FROM exams WHERE id = ? AND created_by = ?");
$stmt->execute([$exam_id, $user['id']]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$error = '';

// Handle question addition
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_question'])) {
        $question_text = $_POST['question_text'] ?? '';
        $option_a = $_POST['option_a'] ?? '';
        $option_b = $_POST['option_b'] ?? '';
        $option_c = $_POST['option_c'] ?? '';
        $option_d = $_POST['option_d'] ?? '';
        $correct_answer = $_POST['correct_answer'] ?? 'A';
        $marks = $_POST['marks'] ?? 1;
        
        if (empty($question_text) || empty($option_a) || empty($option_b)) {
            $error = 'Question text and at least two options are required';
        } else {
            $stmt = $db->prepare("INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$exam_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $marks]);
            
            $message = 'Question added successfully!';
        }
    }
}

// Get existing questions for this exam
$stmt = $db->prepare("SELECT * FROM questions WHERE exam_id = ? ORDER BY id");
$stmt->execute([$exam_id]);
$questions = $stmt->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Add Questions to Exam</h1>
                <p class="text-muted">Exam: <?php echo htmlspecialchars($exam['title']); ?></p>
            </div>
            <div>
                <a href="create_exam.php" class="btn btn-outline-secondary">Back to Exams</a>
                <a href="manage_exams.php" class="btn btn-primary">Manage Exams</a>
            </div>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Add New Question</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="question_text" class="form-label">Question Text *</label>
                        <textarea class="form-control" id="question_text" name="question_text" rows="3" 
                                  placeholder="Enter the question..." required></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="option_a" class="form-label">Option A *</label>
                            <input type="text" class="form-control" id="option_a" name="option_a" 
                                   placeholder="Enter option A" required>
                        </div>
                        <div class="col-md-6">
                            <label for="option_b" class="form-label">Option B *</label>
                            <input type="text" class="form-control" id="option_b" name="option_b" 
                                   placeholder="Enter option B" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="option_c" class="form-label">Option C (Optional)</label>
                            <input type="text" class="form-control" id="option_c" name="option_c" 
                                   placeholder="Enter option C">
                        </div>
                        <div class="col-md-6">
                            <label for="option_d" class="form-label">Option D (Optional)</label>
                            <input type="text" class="form-control" id="option_d" name="option_d" 
                                   placeholder="Enter option D">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="correct_answer" class="form-label">Correct Answer *</label>
                            <select class="form-select" id="correct_answer" name="correct_answer" required>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="marks" class="form-label">Marks *</label>
                            <input type="number" class="form-control" id="marks" name="marks" 
                                   value="1" min="1" required>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" name="add_question" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-2"></i>Add Question
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Exam Info</h5>
            </div>
            <div class="card-body">
                <h6><?php echo htmlspecialchars($exam['title']); ?></h6>
                <p class="text-muted small"><?php echo htmlspecialchars($exam['description']); ?></p>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subject:</span>
                        <span class="fw-bold"><?php echo htmlspecialchars($exam['subject']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Duration:</span>
                        <span class="fw-bold"><?php echo $exam['duration_minutes']; ?> minutes</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Questions:</span>
                        <span class="fw-bold"><?php echo $exam['total_questions']; ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Questions Added:</span>
                        <span class="fw-bold"><?php echo count($questions); ?></span>
                    </div>
                </div>
                
                <?php if (count($questions) >= $exam['total_questions']): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        All questions added! You can activate the exam now.
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        Add <?php echo $exam['total_questions'] - count($questions); ?> more questions to complete.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="manage_exams.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View All Exams
                    </a>
                    <?php if (count($questions) > 0): ?>
                        <a href="view_results.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-outline-success">
                            <i class="fas fa-chart-bar me-2"></i>View Results
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#previewModal">
                        <i class="fas fa-eye me-2"></i>Preview Exam
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Existing Questions (<?php echo count($questions); ?>)</h5>
                <span class="badge bg-primary">Total Marks: <?php echo array_sum(array_column($questions, 'marks')); ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($questions)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No questions added yet</h5>
                        <p class="text-muted">Add your first question using the form above</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Question</th>
                                    <th>Options</th>
                                    <th>Correct Answer</th>
                                    <th>Marks</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questions as $index => $question): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars(substr($question['question_text'], 0, 50)); ?>...</div>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <div>A: <?php echo htmlspecialchars($question['option_a']); ?></div>
                                                <div>B: <?php echo htmlspecialchars($question['option_b']); ?></div>
                                                <?php if ($question['option_c']): ?>
                                                    <div>C: <?php echo htmlspecialchars($question['option_c']); ?></div>
                                                <?php endif; ?>
                                                <?php if ($question['option_d']): ?>
                                                    <div>D: <?php echo htmlspecialchars($question['option_d']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?php echo $question['correct_answer']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $question['marks']; ?> mark<?php echo $question['marks'] > 1 ? 's' : ''; ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editModal<?php echo $question['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="if(confirm('Are you sure you want to delete this question?')) { 
                                                            window.location.href='delete_question.php?id=<?php echo $question['id']; ?>&exam_id=<?php echo $exam_id; ?>'; 
                                                        }">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Exam Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($questions)): ?>
                    <p class="text-muted">No questions to preview yet.</p>
                <?php else: ?>
                    <h6 class="mb-3"><?php echo htmlspecialchars($exam['title']); ?></h6>
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="question-item mb-4">
                            <h6>Question <?php echo $index + 1; ?>:</h6>
                            <p><?php echo htmlspecialchars($question['question_text']); ?></p>
                            
                            <div class="mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" disabled>
                                    <label class="form-check-label">
                                        A) <?php echo htmlspecialchars($question['option_a']); ?>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" disabled>
                                    <label class="form-check-label">
                                        B) <?php echo htmlspecialchars($question['option_b']); ?>
                                    </label>
                                </div>
                                <?php if ($question['option_c']): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" disabled>
                                    <label class="form-check-label">
                                        C) <?php echo htmlspecialchars($question['option_c']); ?>
                                    </label>
                                </div>
                                <?php endif; ?>
                                <?php if ($question['option_d']): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" disabled>
                                    <label class="form-check-label">
                                        D) <?php echo htmlspecialchars($question['option_d']); ?>
                                    </label>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="small text-muted">
                                Correct Answer: <span class="fw-bold"><?php echo $question['correct_answer']; ?></span> | 
                                Marks: <span class="fw-bold"><?php echo $question['marks']; ?></span>
                            </div>
                        </div>
                        <hr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>