<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

// ==========================================
// STUDENT AUTHENTICATION GUARD
// ==========================================

function studentAuthError(
    string $message,
    int $status,
    ?string $redirect = null
): void {

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

    $expectsJson = str_contains(
        $accept,
        'application/json'
    );

    if ($expectsJson) {

        http_response_code($status);

        header(
            'Content-Type: application/json; charset=UTF-8'
        );

        echo json_encode([
            'success' => false,
            'message' => $message,
            'redirect' => $redirect
        ], JSON_INVALID_UTF8_SUBSTITUTE);

        exit;
    }

    if ($redirect !== null) {

        header('Location: ' . $redirect);

        exit;
    }

    http_response_code($status);

    exit(e($message));
}

// ==========================================
// REQUIRE STUDENT ACCESS
// ==========================================

function studentRequireAccess(): array
{
    global $pdo, $baseUrl, $language;

    header(
        'Cache-Control: no-store, private'
    );

    $hadSession = isset($_SESSION['auth']);

    $authService = new AuthService($pdo);

    $user = $authService->currentUser();

    // ======================================
    // NOT AUTHENTICATED
    // ======================================

    if (!$user) {

        $reason = $hadSession
            ? 'session_expired'
            : 'login_required';

        studentAuthError(
            $language === 'ms'
                ? 'Sila log masuk untuk meneruskan.'
                : 'Please sign in to continue.',

            401,

            $baseUrl
                . 'pages/login.php?reason='
                . $reason
        );
    }

    // ======================================
    // ROLE VALIDATION
    // ======================================

    if ($user['role'] !== 'student') {

        studentAuthError(
            $language === 'ms'
                ? 'Akses ini hanya untuk pelajar.'
                : 'This page is restricted to students.',

            403
        );
    }

    // ======================================
    // VERIFY STUDENT PROFILE
    // ======================================

    $statement = $pdo->prepare(
        'SELECT student_id
         FROM students
         WHERE user_id = :user_id
         LIMIT 1'
    );

    $statement->execute([
        'user_id' => $user['user_id']
    ]);

    if ($statement->fetchColumn() === false) {

        authClearSession();

        studentAuthError(
            $language === 'ms'
                ? 'Profil pelajar tidak dijumpai.'
                : 'Student profile could not be found.',

            403
        );
    }

    return $user;
}

// ==========================================
// GET CURRENT STUDENT PROFILE
// ==========================================

function studentCurrentUser(): array
{
    global $pdo, $language;

    $user = studentRequireAccess();

    $statement = $pdo->prepare(
        'SELECT
            u.user_id,
            u.username,
            u.role,
            u.is_active,
            u.session_version,
            u.created_at,
            u.updated_at,
            u.last_login_at,

            s.student_id,
            s.fullname,
            s.matrix_no,
            s.email,
            s.course,

            CASE
                WHEN s.profile_image_data IS NOT NULL
                THEN 1
                ELSE 0
            END AS has_profile_image

         FROM users u

         INNER JOIN students s
            ON s.user_id = u.user_id

         WHERE u.user_id = :user_id
            AND u.role = :role
            AND u.is_active = 1
            AND u.session_version = :session_version

         LIMIT 1'
    );

    $statement->execute([
        'user_id' => $user['user_id'],
        'role' => 'student',
        'session_version' => $user['session_version']
    ]);

    $student = $statement->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$student) {

        authClearSession();

        studentAuthError(
            $language === 'ms'
                ? 'Akaun pelajar tidak tersedia.'
                : 'Student account is unavailable.',

            403
        );
    }

    $student['user_id'] =
        (int) $student['user_id'];

    $student['student_id'] =
        (int) $student['student_id'];

    $student['is_active'] =
        (int) $student['is_active'];

    $student['session_version'] =
        (int) $student['session_version'];

    $student['has_profile_image'] =
        (bool) $student['has_profile_image'];

    return $student;
}

// ==========================================
// GENERATE PROFILE INITIALS
// ==========================================

function studentInitials(string $fullname): string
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

        $initials .= mb_strtoupper(
            mb_substr($part, 0, 1)
        );
    }

    return $initials ?: 'S';
}

// ==========================================
// PROFILE IMAGE URL
// ==========================================

function studentProfileImageUrl(
    array $student
): ?string {

    global $baseUrl;

    if (empty($student['has_profile_image'])) {

        return null;
    }

    return $baseUrl
        . 'pages/profile-image.php';
}