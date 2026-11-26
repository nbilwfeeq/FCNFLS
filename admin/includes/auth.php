<?php

declare(strict_types=1);

// ==========================================
// FCNFLS - Temporary Admin Access Protection
// ==========================================

function adminRequireAccess(): void
{
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';

    $serverAddress = $_SERVER['SERVER_ADDR'] ?? '';

    $allowedAddresses = [
        '127.0.0.1',
        '::1',
        '::ffff:127.0.0.1'
    ];

    $isLocalRequest = in_array(
        $remoteAddress,
        $allowedAddresses,
        true
    );

    $isLocalServer = in_array(
        $serverAddress,
        $allowedAddresses,
        true
    );

    if (!$isLocalRequest || !$isLocalServer) {

        http_response_code(403);

        exit(
            'Access denied. Admin authentication '
            . 'has not been integrated yet.'
        );
    }

    header('Cache-Control: no-store');
}

// Temporary development administrator
function adminCurrentUser(): array
{
    return [
        'user_id' => null,
        'username' => 'Administrator',
        'role' => 'admin',
        'development' => true
    ];
}