
<?php

require_once __DIR__ . '/includes/init.php';

// ==========================================
// REQUEST METHOD VALIDATION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    header('Allow: POST');

    exit('Method not allowed.');
}

// ==========================================
// CSRF PROTECTION
// ==========================================

if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

    http_response_code(403);

    exit('Invalid security token.');
}

// ==========================================
// AUTHENTICATED ADMINISTRATOR
// ==========================================

$admin = adminCurrentUser();

$service = new AuthService($pdo);

// ==========================================
// ACTIVITY LOGGING
// ==========================================

try {

    $service->log(
        $admin['user_id'],
        'LOGOUT',
        'Administrator signed out successfully.'
    );

} catch (Throwable $exception) {

    error_log(
        'FCNFLS logout logging failed: '
        . $exception->getMessage()
    );
}

// ==========================================
// CLEAR AUTHENTICATION SESSION
// ==========================================

authClearSession();

// ==========================================
// REDIRECT TO UNIFIED LOGIN PORTAL
// ==========================================

header(
    'Location: '
    . $baseUrl
    . 'pages/login.php?reason=logged_out',
    true,
    303
);

exit;
