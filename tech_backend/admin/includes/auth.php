<?php

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';


// ==========================================
// ADMIN SECURITY HEADERS
// ==========================================

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');


// ==========================================
// SESSION CONFIGURATION
// ==========================================

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', '28800');

    // Production session storage

    if (IS_PRODUCTION) {

        $sessionPath = '/var/lib/php/sessions';

        if (
            !is_dir($sessionPath) ||
            !is_writable($sessionPath)
        ) {

            error_log(
                'Corelane session directory is unavailable.'
            );

            http_response_code(503);

            exit('Admin session service unavailable.');
        }

        ini_set('session.save_handler', 'files');

        session_save_path($sessionPath);
    }


    // Session cookie name

    session_name('corelane_admin_session');


    // HTTPS configuration

    $isHttps = IS_PRODUCTION || (

        !empty($_SERVER['HTTPS']) &&

        $_SERVER['HTTPS'] !== 'off'

    );


    // Secure session cookies

    session_set_cookie_params([

        'lifetime' => 0,

        'path' => '/admin',

        'domain' => '',

        'secure' => $isHttps,

        'httponly' => true,

        'samesite' => 'Lax',

    ]);


    // Start and validate session

    if (!session_start()) {

        error_log(
            'Corelane admin session failed to start.'
        );

        http_response_code(503);

        exit('Unable to start admin session.');
    }
}


// ==========================================
// HTML ESCAPING
// ==========================================

function escapeHtml($value): string
{
    return htmlspecialchars(

        (string) $value,

        ENT_QUOTES | ENT_SUBSTITUTE,

        'UTF-8'

    );
}


// ==========================================
// DATABASE CONNECTION
// ==========================================

function adminDatabase(): PDO
{
    static $connection = null;

    if ($connection === null) {

        $database = new Database();

        $connection = $database->connect();
    }

    return $connection;
}


// ==========================================
// CSRF TOKEN
// ==========================================

function csrfToken(): string
{
    if (

        empty($_SESSION['csrf_token']) ||

        !is_string($_SESSION['csrf_token'])

    ) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}


// ==========================================
// VERIFY CSRF TOKEN
// ==========================================

function verifyCsrfToken($token): bool
{
    return is_string($token)

        && isset($_SESSION['csrf_token'])

        && is_string($_SESSION['csrf_token'])

        && hash_equals(

            $_SESSION['csrf_token'],

            $token

        );
}


// ==========================================
// DESTROY ADMIN SESSION
// ==========================================

function destroyAdminSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(

            session_name(),

            '',

            [

                'expires' => time() - 42000,

                'path' => $params['path'],

                'domain' => $params['domain'],

                'secure' => $params['secure'],

                'httponly' => $params['httponly'],

                'samesite' => $params['samesite'],

            ]

        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {

        session_destroy();
    }
}


// ==========================================
// CHECK ADMIN SESSION
// ==========================================

function isAdminLoggedIn(): bool
{
    if (empty($_SESSION['admin_id'])) {

        return false;
    }

    $currentTime = time();

    $lastActivity = (int) (
        $_SESSION['last_activity'] ?? 0
    );

    $loginTime = (int) (
        $_SESSION['login_time'] ?? 0
    );


    // 30 MINUTES INACTIVITY

    if (

        $lastActivity <= 0 ||

        $currentTime - $lastActivity >= 1800

    ) {

        $_SESSION = [];

        session_regenerate_id(true);

        return false;
    }


    // MAXIMUM 8 HOURS SESSION

    if (

        $loginTime <= 0 ||

        $currentTime - $loginTime >= 28800

    ) {

        $_SESSION = [];

        session_regenerate_id(true);

        return false;
    }

    return true;
}


// ==========================================
// REQUIRE ADMIN AUTHENTICATION
// ==========================================

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {

        header('Location: /admin/login.php');

        exit;
    }

    try {

        $db = adminDatabase();

        $statement = $db->prepare(

            "SELECT id, full_name, username, role

             FROM admin_users

             WHERE id = :id

             AND is_active = 1

             LIMIT 1"

        );

        $statement->execute([

            'id' => $_SESSION['admin_id'],

        ]);

        $admin = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$admin) {

            destroyAdminSession();

            header('Location: /admin/login.php');

            exit;
        }

        $_SESSION['admin_name'] = $admin['full_name'];

        $_SESSION['admin_role'] = $admin['role'];

        $_SESSION['last_activity'] = time();

    } catch (Throwable $exception) {

        error_log(
            'Corelane admin authentication failed.'
        );

        http_response_code(503);

        exit('Admin service temporarily unavailable.');
    }
}