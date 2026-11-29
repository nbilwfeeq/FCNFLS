<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    header('Allow: POST');

    exit('Method not allowed.');
}

if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

    http_response_code(403);

    exit('Invalid security token.');
}

$authService = new AuthService($pdo);

$user = $authService->currentUser();

if ($user && $user['role'] !== 'student') {

    http_response_code(403);

    exit('Student access required.');
}

authClearSession();

header(
    'Location: '
    . $baseUrl
    . 'pages/login.php?reason=logged_out',
    true,
    303
);

exit;