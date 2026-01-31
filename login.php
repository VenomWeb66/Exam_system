<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$login_type = $_GET['type'] ?? 'student'; // Default to student

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = $_POST['identifier'] ?? '';
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'student';
    
    $user = login($identifier, $password);
    
    if ($user) {
        // Check if user type matches
        if ($user['role'] !== $user_type) {
            $error = "You are registered as a " . ucfirst($user['role']) . ". Please select the correct login type.";
            $login_type = $user['role']; // Switch to correct type
        } else {
            // Redirect based on role
            switch ($user['role']) {
                case 'student':
                    redirect('student/dashboard.php');
                    break;
                case 'teacher':
                    redirect('teacher/dashboard.php');
                    break;
                case 'admin':
                    redirect('admin/dashboard.php');
                    break;
                default:
                    redirect('dashboard.php');
            }
        }
    } else {
        $error = 'Invalid email/student ID or password';
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="login-container min-vh-100 d-flex align-items-center justify-content-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-5 col-lg-6 col-md-8">
                <!-- Login Card -->
                <div class="card login-card shadow-lg border-0 overflow-hidden">
                    <!-- Background Pattern -->
                    <div class="position-absolute top-0 start-0 w-100 h-100">
                        <div class="pattern-bg"></div>
                    </div>
                    
                    <!-- Card Header with Toggle -->
                    <div class="card-header bg-transparent border-0 pt-5 pb-4 position-relative">
                        <div class="text-center mb-4">
                            <div class="avatar-circle mx-auto mb-3">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                            <h1 class="display-6 fw-bold mb-2">Exam<span class="text-primary">System</span></h1>
                            <p class="text-muted">Welcome back! Please login to continue</p>
                        </div>
                        
                        <!-- Login Type Toggle -->
                        <div class="login-type-toggle mb-4">
                            <div class="btn-group w-100 rounded-pill overflow-hidden shadow-sm" role="group">
                                <button type="button" 
                                        class="btn toggle-btn student-toggle <?php echo $login_type == 'student' ? 'active' : ''; ?>" 
                                        onclick="switchLoginType('student')">
                                    <i class="fas fa-user-graduate me-2"></i>Student
                                </button>
                                <button type="button" 
                                        class="btn toggle-btn teacher-toggle <?php echo $login_type == 'teacher' ? 'active' : ''; ?>" 
                                        onclick="switchLoginType('teacher')">
                                    <i class="fas fa-chalkboard-teacher me-2"></i>Teacher
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body pt-0 pb-5 position-relative">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-circle me-3 fa-lg"></i>
                                    <div><?php echo $error; ?></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Login Form -->
                        <form method="POST" action="" id="loginForm">
                            <input type="hidden" name="user_type" id="user_type" value="<?php echo $login_type; ?>">
                            
                            <div class="mb-4">
                                <label for="identifier" class="form-label fw-medium">
                                    <i class="fas fa-user me-2"></i>
                                    <span id="identifierLabel">
                                        <?php echo $login_type == 'student' ? 'Email or Student ID' : 'Email Address'; ?>
                                    </span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-envelope text-muted"></i>
                                    </span>
                                    <input type="text" 
                                           class="form-control border-start-0 ps-2" 
                                           id="identifier" 
                                           name="identifier" 
                                           required 
                                           placeholder="<?php echo $login_type == 'student' ? 'student@email.com or STU240001' : 'teacher@email.com'; ?>"
                                           autocomplete="username">
                                </div>
                                <small class="text-muted mt-1 d-block" id="identifierHint">
                                    <?php echo $login_type == 'student' ? 'Enter your registered email or student ID' : 'Enter your registered email address'; ?>
                                </small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label fw-medium">
                                    <i class="fas fa-lock me-2"></i>Password
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-key text-muted"></i>
                                    </span>
                                    <input type="password" 
                                           class="form-control border-start-0 ps-2" 
                                           id="password" 
                                           name="password" 
                                           required 
                                           placeholder="Enter your password"
                                           autocomplete="current-password">
                                    <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="forgot_password.php" class="text-decoration-none">
                                    <i class="fas fa-key me-1"></i>Forgot Password?
                                </a>
                            </div>
                            
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold py-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    <span id="loginBtnText">
                                        Login as <?php echo ucfirst($login_type); ?>
                                    </span>
                                </button>
                            </div>
                        </form>
                        
                        <!-- Divider -->
                        <div class="divider d-flex align-items-center my-4">
                            <p class="text-center mx-3 mb-0 text-muted">New to ExamSystem?</p>
                        </div>
                        
                        <!-- Register Link -->
                        <div class="text-center">
                            <a href="register.php?type=<?php echo $login_type; ?>" 
                               class="btn btn-outline-success btn-lg px-4">
                                <i class="fas fa-user-plus me-2"></i>
                                Register as <?php echo ucfirst($login_type); ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mt-4">
                    <div class="col-md-4 mb-3">
                        <div class="stat-card stat-card-1 text-center p-3 rounded-3">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h5 class="mb-1">1000+</h5>
                            <small class="text-muted">Active Students</small>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="stat-card stat-card-2 text-center p-3 rounded-3">
                            <i class="fas fa-chalkboard-teacher fa-2x mb-2"></i>
                            <h5 class="mb-1">50+</h5>
                            <small class="text-muted">Expert Teachers</small>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="stat-card stat-card-3 text-center p-3 rounded-3">
                            <i class="fas fa-file-alt fa-2x mb-2"></i>
                            <h5 class="mb-1">500+</h5>
                            <small class="text-muted">Exams Created</small>
                        </div>
                    </div>
                </div>
                
                <!-- Footer Note -->
                <div class="text-center mt-4">
                    <p class="text-muted small">
                        <i class="fas fa-shield-alt me-1"></i>
                        Your data is secure with us. 
                        <a href="#" class="text-decoration-none">Privacy Policy</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --student-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    --teacher-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.login-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
}

.login-card {
    border-radius: 20px;
    backdrop-filter: blur(10px);
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.pattern-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    background-image: 
        radial-gradient(circle at 20% 80%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(118, 75, 162, 0.1) 0%, transparent 50%);
    z-index: 0;
}

.card-header, .card-body {
    position: relative;
    z-index: 1;
}

.avatar-circle {
    width: 80px;
    height: 80px;
    background: var(--primary-gradient);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
}

.login-type-toggle .btn-group {
    border: 2px solid #e9ecef;
}

.toggle-btn {
    padding: 12px 24px;
    border: none !important;
    font-weight: 600;
    transition: all 0.3s ease;
}

.toggle-btn.student-toggle {
    background: linear-gradient(to right, #4facfe, #00f2fe);
    color: white;
}

.toggle-btn.teacher-toggle {
    background: linear-gradient(to right, #f093fb, #f5576c);
    color: white;
}

.toggle-btn.active {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.toggle-btn:not(.active) {
    opacity: 0.7;
    background: #f8f9fa !important;
    color: #6c757d !important;
}

.toggle-btn:not(.active):hover {
    opacity: 0.9;
    transform: translateY(-2px);
}

.input-group-lg .form-control,
.input-group-lg .input-group-text {
    padding: 15px;
    border-radius: 12px !important;
}

.input-group-text {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 1px solid #dee2e6;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.25);
}

.btn-primary {
    background: var(--primary-gradient);
    border: none;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
}

.demo-btn {
    padding: 12px;
    border-width: 2px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.demo-btn:hover {
    transform: translateY(-2px);
}

.student-demo:hover {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white !important;
    border-color: transparent;
}

.teacher-demo:hover {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white !important;
    border-color: transparent;
}

.stat-card {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.stat-card-1 { border-top: 4px solid #4facfe; }
.stat-card-2 { border-top: 4px solid #f093fb; }
.stat-card-3 { border-top: 4px solid #667eea; }

.divider::before,
.divider::after {
    content: "";
    flex: 1;
    border-bottom: 1px solid #dee2e6;
}

.divider:not(:empty)::before {
    margin-right: 0.5em;
}

.divider:not(:empty)::after {
    margin-left: 0.5em;
}

.btn-outline-success {
    border-width: 2px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-outline-success:hover {
    background: linear-gradient(135deg, #42e695 0%, #3bb2b8 100%);
    border-color: transparent;
    color: white;
    transform: translateY(-2px);
}

/* Animation for form switching */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.login-form-content {
    animation: fadeIn 0.3s ease-out;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password toggle
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    
    // Form validation
    const loginForm = document.getElementById('loginForm');
    loginForm.addEventListener('submit', function(e) {
        const identifier = document.getElementById('identifier').value.trim();
        const password = document.getElementById('password').value.trim();
        
        if (!identifier || !password) {
            e.preventDefault();
            if (!identifier) {
                document.getElementById('identifier').classList.add('is-invalid');
            }
            if (!password) {
                document.getElementById('password').classList.add('is-invalid');
            }
            return false;
        }
    });
    
    // Clear validation on input
    document.getElementById('identifier').addEventListener('input', function() {
        this.classList.remove('is-invalid');
    });
    
    document.getElementById('password').addEventListener('input', function() {
        this.classList.remove('is-invalid');
    });
});

function switchLoginType(type) {
    // Update URL parameter
    const url = new URL(window.location);
    url.searchParams.set('type', type);
    window.history.replaceState({}, '', url);
    
    // Update form elements
    document.getElementById('user_type').value = type;
    document.getElementById('loginBtnText').textContent = 'Login as ' + type.charAt(0).toUpperCase() + type.slice(1);
    
    // Update identifier label and placeholder
    const identifierLabel = document.getElementById('identifierLabel');
    const identifierInput = document.getElementById('identifier');
    const identifierHint = document.getElementById('identifierHint');
    
    if (type === 'student') {
        identifierLabel.textContent = 'Email or Student ID';
        identifierInput.placeholder = 'student@email.com or STU240001';
        identifierHint.textContent = 'Enter your registered email or student ID';
        
        // Update toggle buttons
        document.querySelector('.student-toggle').classList.add('active');
        document.querySelector('.teacher-toggle').classList.remove('active');
        
        // Change avatar icon
        document.querySelector('.avatar-circle i').className = 'fas fa-graduation-cap fa-2x';
        
    } else if (type === 'teacher') {
        identifierLabel.textContent = 'Email Address';
        identifierInput.placeholder = 'teacher@email.com';
        identifierHint.textContent = 'Enter your registered email address';
        
        // Update toggle buttons
        document.querySelector('.teacher-toggle').classList.add('active');
        document.querySelector('.student-toggle').classList.remove('active');
        
        // Change avatar icon
        document.querySelector('.avatar-circle i').className = 'fas fa-chalkboard-teacher fa-2x';
    }
    
    // Clear form
    document.getElementById('identifier').value = '';
    document.getElementById('password').value = '';
    
    // Add animation effect
    const formContent = document.querySelector('.card-body');
    formContent.style.animation = 'none';
    setTimeout(() => {
        formContent.style.animation = 'fadeIn 0.3s ease-out';
    }, 10);
}

function fillDemoCredentials(email, password, type) {
    // Switch to correct login type first
    switchLoginType(type);
    
    // Fill credentials
    setTimeout(() => {
        document.getElementById('identifier').value = email;
        document.getElementById('password').value = password;
        
        // Visual feedback
        const inputs = document.querySelectorAll('#identifier, #password');
        inputs.forEach(input => {
            input.classList.add('is-valid');
            setTimeout(() => input.classList.remove('is-valid'), 2000);
        });
        
        // Show success message
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show mt-3';
        alertDiv.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-3 fa-lg"></i>
                <div>Demo credentials filled! Click "Login as ${type}" to continue.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const existingAlert = document.querySelector('.alert');
        if (existingAlert) {
            existingAlert.replaceWith(alertDiv);
        } else {
            document.querySelector('.card-body').insertBefore(alertDiv, document.querySelector('#loginForm'));
        }
    }, 300);
}

// Auto-detect input type
document.getElementById('identifier').addEventListener('input', function() {
    const value = this.value.trim();
    const isEmail = value.includes('@');
    const isStudentId = value.startsWith('STU');
    
    // If it looks like a student ID but we're in teacher mode, suggest switching
    if (isStudentId && document.getElementById('user_type').value === 'teacher') {
        this.classList.add('is-warning');
        this.title = 'Student ID detected. Consider switching to Student login.';
    } else {
        this.classList.remove('is-warning');
        this.title = '';
    }
});
</script>

<?php include 'includes/footer.php'; ?>