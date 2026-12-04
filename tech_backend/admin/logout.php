
<?php

require_once __DIR__ . '/includes/auth.php';


// ==========================================
// ALLOW POST REQUESTS ONLY
// ==========================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

    header('Allow: POST');

    http_response_code(405);

    exit('Method not allowed.');

}


// ==========================================
// VALIDATE CSRF TOKEN
// ==========================================

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

    http_response_code(403);

    exit('Invalid request.');

}


// ==========================================
// DESTROY ADMIN SESSION
// ==========================================

destroyAdminSession();


// ==========================================
// REDIRECT TO LOGIN
// ==========================================

header('Location: /admin/login.php', true, 303);

exit;
