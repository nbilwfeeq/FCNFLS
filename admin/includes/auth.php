<?php

// FCNFLS - Local development access only.
// Replace with session authentication before deployment.

const FCNFLS_DEV_ADMIN_ID = 3;

function adminRequireAccess(): void
{
    $allowedAddresses = [
        '127.0.0.1',
        '::1',
        '::ffff:127.0.0.1'
    ];

    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $serverAddress = $_SERVER['SERVER_ADDR'] ?? '';

    if (
        !in_array($remoteAddress, $allowedAddresses, true)
        || !in_array($serverAddress, $allowedAddresses, true)
    ) {
        http_response_code(403);
        exit('Access denied. Local development only.');
    }

    header('Cache-Control: no-store');
}

function adminCurrentUser(): array
{
    global $pdo;

    adminRequireAccess();

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException(
            'Database connection unavailable.'
        );
    }

    $statement = $pdo->prepare(
        'SELECT
            u.user_id,
            u.username,
            u.role,
            u.is_active,
            u.created_at,
            u.updated_at,
            u.last_login_at,
            a.admin_id,
            a.fullname,
            a.email,
            a.profile_image,
            a.updated_at AS profile_updated_at,
            CASE
                WHEN a.profile_image_data IS NOT NULL THEN 1
                ELSE 0
            END AS has_profile_image
         FROM users u
         INNER JOIN admin_profiles a
            ON u.user_id = a.user_id
         WHERE u.user_id = :user_id
            AND u.role = :role
            AND u.is_active = 1
         LIMIT 1'
    );

    $statement->execute([
        'user_id' => FCNFLS_DEV_ADMIN_ID,
        'role' => 'admin'
    ]);

    $admin = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        http_response_code(403);
        exit('Administrator account unavailable or inactive.');
    }

    $admin['user_id'] = (int) $admin['user_id'];
    $admin['admin_id'] = (int) $admin['admin_id'];
    $admin['is_active'] = (int) $admin['is_active'];
    $admin['has_profile_image'] =
        (bool) $admin['has_profile_image'];

    $admin['development'] = true;

    return $admin;
}

function adminInitials(string $fullname): string
{
    $parts = preg_split(
        '/\s+/u',
        trim($fullname),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $initials = '';

    foreach (array_slice($parts ?: [], 0, 2) as $part) {
        $initials .= mb_substr($part, 0, 1);
    }

    return mb_strtoupper($initials ?: 'A');
}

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