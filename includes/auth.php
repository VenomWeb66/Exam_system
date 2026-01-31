<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Check if function already exists before declaring
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user']);
    }
}

if (!function_exists('getCurrentUser')) {
    function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin() {
        if (!isLoggedIn()) {
            redirect('login.php');
            exit();
        }
    }
}

if (!function_exists('getUserRole')) {
    function getUserRole() {
        $user = getCurrentUser();
        return $user['role'] ?? null;
    }
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Login user with email OR student_id
function login($identifier, $password) {
    $db = getDB();
    
    // Check if identifier is email or student_id
    if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    } else {
        $stmt = $db->prepare("SELECT * FROM users WHERE student_id = ?");
    }
    
    $stmt->execute([$identifier]);
    $user = $stmt->fetch();
    
    if ($user && verifyPassword($password, $user['password'])) {
        // Set session with all user data
        $_SESSION['user'] = [
            'id' => $user['id'],
            'student_id' => $user['student_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'],
            'created_at' => $user['created_at']
        ];
        
        // Remove password from session
        unset($user['password']);
        
        return $user;
    }
    
    return false;
}

// Register new user
function register($name, $email, $password, $role = 'student', $phone = null) {
    $db = getDB();
    
    // Check if email exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        return false; // Email already exists
    }
    
    // Insert new user
    $hashedPassword = hashPassword($password);
    $stmt = $db->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $hashedPassword, $role]);
    
    // Get the new user
    $userId = $db->lastInsertId();
    
    // Generate student ID for students
    if ($role === 'student') {
        $year = date('y');
        $student_id = "STU{$year}" . str_pad($userId, 6, '0', STR_PAD_LEFT);
        
        // Update user with student ID
        $update = $db->prepare("UPDATE users SET student_id = ? WHERE id = ?");
        $update->execute([$student_id, $userId]);
        
        // Send welcome email with student ID
        $subject = "Welcome to Exam System - Your Student ID";
        $message = "
        <html>
        <head>
            <title>Welcome to Exam System</title>
        </head>
        <body>
            <h2>Welcome, {$name}!</h2>
            <p>Your registration was successful.</p>
            <p><strong>Your Student ID:</strong> {$student_id}</p>
            <p><strong>Login Options:</strong></p>
            <ul>
                <li>Email: {$email}</li>
                <li>Student ID: {$student_id}</li>
            </ul>
            <p>Keep your student ID safe. You can use it to login or reset your password.</p>
            <p>Thank you for joining Exam System!</p>
        </body>
        </html>
        ";
        
        // Use sendEmail function from config.php
        sendEmail($email, $subject, $message);
    }
    
    // Get complete user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Auto login
    if ($user) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'student_id' => $user['student_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'],
            'created_at' => $user['created_at']
        ];
        unset($user['password']);
    }
    
    return $user;
}

// Generate password reset token
function generateResetToken($identifier) {
    $db = getDB();
    
    // Check if identifier is email or student_id
    if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $stmt = $db->prepare("SELECT id, email, name, student_id FROM users WHERE email = ?");
    } else {
        $stmt = $db->prepare("SELECT id, email, name, student_id FROM users WHERE student_id = ?");
    }
    
    $stmt->execute([$identifier]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $update = $db->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
        $update->execute([$reset_token, $expiry, $user['id']]);
        
        return [
            'token' => $reset_token,
            'user' => $user
        ];
    }
    
    return false;
}

// Validate reset token
function validateResetToken($token) {
    $db = getDB();
    
    $stmt = $db->prepare("SELECT id, student_id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
    $stmt->execute([$token]);
    
    return $stmt->fetch();
}

// Reset password with token
function resetPassword($token, $new_password) {
    $db = getDB();
    
    // Validate token first
    $user = validateResetToken($token);
    
    if (!$user) {
        return false;
    }
    
    // Update password and clear reset token
    $hashed_password = hashPassword($new_password);
    $update = $db->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
    $update->execute([$hashed_password, $user['id']]);
    
    return true;
}

// Logout
function logout() {
    // Clear all session data
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
    
    redirect('login.php');
}

// Require specific role
function requireRole($role) {
    if (!isLoggedIn()) {
        redirect('login.php');
        exit();
    }
    
    $user = getCurrentUser();
    
    if ($user['role'] !== $role) {
        // Redirect to appropriate dashboard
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
                redirect('login.php');
        }
        exit();
    }
}

// Check if user has permission
function hasPermission($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

// Update user profile
function updateProfile($user_id, $name, $email, $phone = null, $current_password = null, $new_password = null) {
    $db = getDB();
    
    // Check if email already exists (excluding current user)
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    
    if ($stmt->rowCount() > 0) {
        return ['success' => false, 'error' => 'Email already exists'];
    }
    
    // Update basic info
    $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
    $stmt->execute([$name, $email, $phone, $user_id]);
    
    // Update password if provided
    if ($current_password && $new_password) {
        // Get current password hash
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (verifyPassword($current_password, $user['password'])) {
            $hashed_password = hashPassword($new_password);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
        } else {
            return ['success' => false, 'error' => 'Current password is incorrect'];
        }
    }
    
    // Update session
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'student_id' => $user['student_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'],
            'created_at' => $user['created_at']
        ];
    }
    
    return ['success' => true];
}
?>