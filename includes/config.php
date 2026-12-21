<?php
// =============================================
//  LuxeStay Hotel Chatbot — Configuration
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Default XAMPP = no password
define('DB_NAME', 'luxestay');
define('APP_NAME', 'LuxeStay');
define('APP_VERSION', '2.0');

// Session lifetime: 2 hours
define('SESSION_LIFETIME', 7200);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// =============================================
//  DATABASE CONNECTION (singleton)
// =============================================
function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            http_response_code(500);
            die(json_encode([
                'error' => true,
                'message' => 'Database connection failed. Please run setup.php first.',
                'detail' => $conn->connect_error
            ]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// =============================================
//  SESSION HELPERS
// =============================================
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // set true in production with HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSecureSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(string $redirect = 'auth/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . $redirect);
        exit;
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return [
        'id'       => $_SESSION['user_id'],
        'name'     => $_SESSION['user_name'],
        'email'    => $_SESSION['user_email'],
        'role'     => $_SESSION['user_role'],
        'avatar'   => $_SESSION['user_avatar'] ?? null,
    ];
}

// =============================================
//  BASE URL (auto-detect for XAMPP)
// =============================================
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script   = dirname($_SERVER['SCRIPT_NAME']);
// Normalise: go up to project root
$base = rtrim(str_replace('\\', '/', $script), '/');
// Remove sub-dirs like /api, /auth, /admin
foreach (['api','auth','admin','includes'] as $sub) {
    if (str_ends_with($base, "/$sub")) {
        $base = substr($base, 0, -strlen("/$sub"));
        break;
    }
}
define('BASE_URL', $protocol . '://' . $host . $base . '/');

// =============================================
//  UTILITY HELPERS
// =============================================
function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}
