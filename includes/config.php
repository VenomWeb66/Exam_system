<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'exam_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
function getDB() {
    static $db = null;
    
    if ($db === null) {
        try {
            $db = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    return $db;
}

// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Email function
function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Exam System <noreply@examsystem.com>" . "\r\n";
    $headers .= "Reply-To: support@examsystem.com" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// For better email delivery, consider using PHPMailer:
// require 'vendor/autoload.php';
// Use PHPMailer for SMTP email sending

// REMOVE these authentication functions from config.php
// They should only be in auth.php to avoid conflicts
/*
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function requireAuth() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireRole($role) {
    requireAuth();
    if (getUserRole() !== $role) {
        redirect('dashboard.php');
    }
}
*/
?>