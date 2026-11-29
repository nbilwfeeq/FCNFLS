
<?php

final class AuthService
{
    private PDO $pdo;

    private const MAX_ATTEMPTS = 5;

    private const LOCK_MINUTES = 15;

    private const WINDOW_SECONDS = 900;

    private const DUMMY_HASH =
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================
    // ACTIVITY LOGGING
    // ==========================================

    public function log(
        ?int $userId,
        string $action,
        string $description
    ): void {

        $statement = $this->pdo->prepare(
            'INSERT INTO admin_activity_logs (
                user_id,
                action,
                module,
                description
            ) VALUES (
                :user_id,
                :action,
                :module,
                :description
            )'
        );

        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'module' => 'auth',
            'description' => $description
        ]);
    }

    // ==========================================
    // LOGIN ATTEMPT IDENTIFIER
    // ==========================================

    private function attemptKey(
        string $role
    ): string {

        $ipAddress = $_SERVER['REMOTE_ADDR']
            ?? 'unknown';

        return hash(
            'sha256',
            $role . '|' . $ipAddress
        );
    }

    // ==========================================
    // AUTHENTICATE USER
    // ==========================================

    public function login(
        string $username,
        string $password,
        string $requiredRole
    ): array {

        $username = trim($username);

        if (
            !in_array(
                $requiredRole,
                ['admin', 'student', 'any'],
                true
            )
        ) {

            return [
                'success' => false,
                'code' => 'invalid_credentials'
            ];
        }

        if (
            $username === ''
            || strlen($username) > 100
            || $password === ''
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {

            return [
                'success' => false,
                'code' => 'invalid_credentials'
            ];
        }

        $attemptKey = $this->attemptKey(
            'shared'
        );
        
        $this->pdo->beginTransaction();

        try {

            // Ensure rate-limit record exists.

            $statement = $this->pdo->prepare(
                'INSERT IGNORE INTO auth_login_attempts (
                    attempt_key,
                    failed_attempts,
                    window_started_at
                ) VALUES (
                    :attempt_key,
                    0,
                    CURRENT_TIMESTAMP
                )'
            );

            $statement->execute([
                'attempt_key' => $attemptKey
            ]);

            // Lock record to prevent simultaneous
            // requests bypassing the attempt limit.

            $statement = $this->pdo->prepare(
                'SELECT
                    failed_attempts,
                    TIMESTAMPDIFF(
                        SECOND,
                        window_started_at,
                        CURRENT_TIMESTAMP
                    ) AS window_age,
                    COALESCE(
                        TIMESTAMPDIFF(
                            SECOND,
                            CURRENT_TIMESTAMP,
                            locked_until
                        ),
                        0
                    ) AS remaining_seconds
                 FROM auth_login_attempts
                 WHERE attempt_key = :attempt_key
                 FOR UPDATE'
            );

            $statement->execute([
                'attempt_key' => $attemptKey
            ]);

            $attempt = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            $remaining = (int) (
                $attempt['remaining_seconds'] ?? 0
            );

            if ($remaining > 0) {

                $this->pdo->commit();

                return [
                    'success' => false,
                    'code' => 'too_many_attempts',
                    'retry_after' => $remaining
                ];
            }

            $failedAttempts = (int) (
                $attempt['failed_attempts'] ?? 0
            );

            if (
                (int) ($attempt['window_age'] ?? 0)
                    >= self::WINDOW_SECONDS
                || $failedAttempts >= self::MAX_ATTEMPTS
            ) {

                $failedAttempts = 0;

                $statement = $this->pdo->prepare(
                    'UPDATE auth_login_attempts
                     SET failed_attempts = 0,
                         window_started_at = CURRENT_TIMESTAMP,
                         locked_until = NULL
                     WHERE attempt_key = :attempt_key'
                );

                $statement->execute([
                    'attempt_key' => $attemptKey
                ]);
            }

            // Find user account.

            $statement = $this->pdo->prepare(
                'SELECT
                    user_id,
                    username,
                    password_hash,
                    role,
                    is_active,
                    session_version
                 FROM users
                 WHERE username = :username
                 LIMIT 1
                 FOR UPDATE'
            );

            $statement->execute([
                'username' => $username
            ]);

            $user = $statement->fetch(
                PDO::FETCH_ASSOC
            );

            // Always perform password verification.

            $passwordValid = password_verify(
                $password,
                $user['password_hash']
                    ?? self::DUMMY_HASH
            );

            $valid = $user
            && $passwordValid
            && in_array(
                $user['role'],
                ['admin', 'student'],
                true
            )
            && (
                $requiredRole === 'any'
                || $user['role'] === $requiredRole
            )
            && (int) $user['is_active'] === 1;

            // ======================================
            // FAILED LOGIN
            // ======================================

            if (!$valid) {

                $failedAttempts++;

                $locked =
                    $failedAttempts >= self::MAX_ATTEMPTS;

                $lockExpression = $locked
                    ? 'DATE_ADD(
                        CURRENT_TIMESTAMP,
                        INTERVAL 15 MINUTE
                    )'
                    : 'NULL';

                $statement = $this->pdo->prepare(
                    'UPDATE auth_login_attempts
                     SET failed_attempts = :attempts,
                         locked_until = '
                         . $lockExpression .
                    ' WHERE attempt_key = :attempt_key'
                );

                $statement->execute([
                    'attempts' => $failedAttempts,
                    'attempt_key' => $attemptKey
                ]);

                if ($requiredRole === 'admin') {

                    $this->log(
                        null,
                        'FAILED_LOGIN',
                        'Unsuccessful administrator login attempt.'
                    );
                }

                $this->pdo->commit();

                return [
                    'success' => false,

                    'code' => $locked
                        ? 'too_many_attempts'
                        : 'invalid_credentials',

                    'retry_after' => $locked
                        ? self::LOCK_MINUTES * 60
                        : 0
                ];
            }

            // ======================================
            // SUCCESSFUL LOGIN
            // ======================================

            if ($user['role'] === 'admin') {

                $statement = $this->pdo->prepare(
                    'SELECT admin_id
                     FROM admin_profiles
                     WHERE user_id = :user_id
                     LIMIT 1'
                );

                $statement->execute([
                    'user_id' => $user['user_id']
                ]);

                if ($statement->fetchColumn() === false) {

                    $this->pdo->rollBack();

                    return [
                        'success' => false,
                        'code' => 'invalid_credentials'
                    ];
                }
            }

            // Upgrade password hash if necessary.

            if (
                password_needs_rehash(
                    $user['password_hash'],
                    PASSWORD_DEFAULT
                )
            ) {

                $statement = $this->pdo->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash
                     WHERE user_id = :user_id'
                );

                $statement->execute([
                    'password_hash' => password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                    'user_id' => $user['user_id']
                ]);
            }

            // Update last login timestamp.

            $statement = $this->pdo->prepare(
                'UPDATE users
                 SET last_login_at = CURRENT_TIMESTAMP
                 WHERE user_id = :user_id'
            );

            $statement->execute([
                'user_id' => $user['user_id']
            ]);

            // Clear failed attempts.

            $statement = $this->pdo->prepare(
                'DELETE FROM auth_login_attempts
                 WHERE attempt_key = :attempt_key'
            );

            $statement->execute([
                'attempt_key' => $attemptKey
            ]);

            if ($user['role'] === 'admin') {

                $description = $requiredRole === 'any'
                    ? 'Administrator signed in through the public portal.'
                    : 'Administrator signed in through the admin portal.';

                $this->log(
                    (int) $user['user_id'],
                    'LOGIN',
                    $description
                );
            }
            
            $this->pdo->commit();

            authCreateSession($user);

            return [
                'success' => true,
                'role' => $user['role']
            ];

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {

                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    // ==========================================
    // VALIDATE CURRENT ACCOUNT
    // ==========================================

    public function currentUser(): ?array
    {
        $auth = authSession();

        if (!$auth) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                user_id,
                username,
                role,
                is_active,
                session_version,
                created_at,
                updated_at,
                last_login_at
             FROM users
             WHERE user_id = :user_id
             LIMIT 1'
        );

        $statement->execute([
            'user_id' => $auth['user_id']
        ]);

        $user = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (
            !$user
            || (int) $user['is_active'] !== 1
            || $user['role'] !== $auth['role']
            || (int) $user['session_version']
                !== (int) $auth['session_version']
        ) {

            authClearSession();

            return null;
        }

        authTouchSession();

        return $user;
    }
}
