
<?php

require_once __DIR__
    . '/../../services/AuthService.php';

// ==========================================
// ADMIN ACCESS PROTECTION
// ==========================================

function adminRequireAccess(): void
{
    global $pdo, $baseUrl, $language;

    header('Cache-Control: no-store');

    $hadSession = isset($_SESSION['auth']);

    $service = new AuthService($pdo);

    $user = $service->currentUser();

    // Redirect unauthenticated users
    // to the unified login portal.

    if (!$user) {

        $reason = $hadSession
            ? 'session_expired'
            : 'login_required';

        $loginUrl = $baseUrl
            . 'pages/login.php?reason='
            . $reason;

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

        $isAjax = str_contains(
            $accept,
            'application/json'
        );

        if ($isAjax) {

            http_response_code(401);

            header(
                'Content-Type: application/json; charset=utf-8'
            );

            echo json_encode([
                'success' => false,

                'message' => $language === 'ms'
                    ? 'Sila log masuk untuk meneruskan.'
                    : 'Authentication required.',

                'redirect' => $loginUrl

            ], JSON_INVALID_UTF8_SUBSTITUTE);

            exit;
        }

        header('Location: ' . $loginUrl);

        exit;
    }

    // Prevent students from accessing
    // administrator-only pages.

    if ($user['role'] !== 'admin') {

        http_response_code(403);

        exit(
            '403 Forbidden. Administrator access required.'
        );
    }

    // Verify administrator profile.

    $statement = $pdo->prepare(
        'SELECT admin_id
         FROM admin_profiles
         WHERE user_id = :user_id
         LIMIT 1'
    );

    $statement->execute([
        'user_id' => $user['user_id']
    ]);

    if ($statement->fetchColumn() === false) {

        authClearSession();

        http_response_code(403);

        exit('Administrator profile unavailable.');
    }
}

// ==========================================
// CURRENT AUTHENTICATED ADMINISTRATOR
// ==========================================

function adminCurrentUser(): array
{
    global $pdo;

    adminRequireAccess();

    $userId = (int) $_SESSION['auth']['user_id'];

    $statement = $pdo->prepare(
        'SELECT
            u.user_id,
            u.username,
            u.role,
            u.is_active,
            u.created_at,
            u.updated_at,
            u.last_login_at,
            u.session_version,
            a.admin_id,
            a.fullname,
            a.email,
            a.profile_image,
            a.updated_at AS profile_updated_at,
            CASE
                WHEN a.profile_image_data IS NOT NULL
                THEN 1
                ELSE 0
            END AS has_profile_image
         FROM users u
         INNER JOIN admin_profiles a
            ON u.user_id = a.user_id
         WHERE u.user_id = :user_id
            AND u.role = :role
            AND u.is_active = 1
            AND u.session_version = :session_version
         LIMIT 1'
    );

    $statement->execute([
        'user_id' => $userId,
        'role' => 'admin',
        'session_version' =>
            $_SESSION['auth']['session_version']
    ]);

    $admin = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {

        authClearSession();

        http_response_code(403);

        exit('Administrator account unavailable.');
    }

    $admin['user_id'] =
        (int) $admin['user_id'];

    $admin['admin_id'] =
        (int) $admin['admin_id'];

    $admin['is_active'] =
        (int) $admin['is_active'];

    $admin['has_profile_image'] =
        (bool) $admin['has_profile_image'];

    $admin['development'] = false;

    return $admin;
}

// ==========================================
// ADMIN INITIALS
// ==========================================

function adminInitials(string $fullname): string
{
    $parts = preg_split(
        '/\s+/u',
        trim($fullname),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $initials = '';

    foreach (
        array_slice($parts ?: [], 0, 2)
        as $part
    ) {

        $initials .= mb_substr($part, 0, 1);
    }

    return mb_strtoupper(
        $initials ?: 'A'
    );
}

// ==========================================
// PROFILE IMAGE URL
// ==========================================

function adminProfileImageUrl(array $admin): ?string
{
    if (empty($admin['has_profile_image'])) {

        return null;
    }

    return adminUrl('profile-image.php')
        . '?v='
        . rawurlencode(
            $admin['profile_updated_at'] ?? ''
        );
}
