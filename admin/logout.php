<?php

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    header('Allow: POST');

    exit('Method not allowed.');
}

if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

    http_response_code(403);

    exit('Invalid security token.');
}

$admin = adminCurrentUser();

$service = new AuthService($pdo);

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

authClearSession();

header(
    'Location: '
    . $baseUrl
    . 'admin/login.php?reason=logged_out',
    true,
    303
);

exit;