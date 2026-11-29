
<?php

require_once __DIR__ . '/../admin/services/UserService.php';
require_once __DIR__ . '/../admin/services/SettingsService.php';

final class RegistrationService
{
    private PDO $pdo;
    private UserService $userService;
    private SettingsService $settingsService;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;

        $this->userService = new UserService($pdo);

        $this->settingsService = new SettingsService($pdo);
    }

    // ==========================================
    // REGISTRATION AVAILABILITY
    // ==========================================

    public function isEnabled(): bool
    {
        $settings = $this->settingsService->getAll();

        return $settings['allow_registration'] === '1'
            && $settings['maintenance_mode'] === '0';
    }

    // ==========================================
    // REGISTER STUDENT
    // ==========================================

    public function register(array $input): array
    {
        if (!$this->isEnabled()) {
            return [
                'success' => false,
                'errors' => ['registration_disabled']
            ];
        }

        // Only accept explicitly permitted fields.
        $allowedFields = [
            'fullname',
            'matrix_no',
            'course',
            'username',
            'password',
            'confirm_password'
        ];

        $cleanInput = [];

        foreach ($allowedFields as $field) {

            $value = $input[$field] ?? '';

            if (!is_string($value) || strlen($value) > 1024) {
                return [
                    'success' => false,
                    'errors' => ['invalid_input']
                ];
            }

            $cleanInput[$field] = $value;
        }

        // Reuse existing user validation.
        $validation = $this->userService->validate(
            $cleanInput
        );

        $errors = $validation['errors'];

        $data = $validation['data'];

        // Strict username validation.
        if (
            !preg_match(
                '/^[a-zA-Z0-9._-]{3,100}$/D',
                $data['username']
            )
        ) {
            $errors[] = 'invalid_username';
        }

        // Confirm password.
        if (
            $cleanInput['password']
            !== $cleanInput['confirm_password']
        ) {
            $errors[] = 'password_mismatch';
        }

        if ($errors) {
            return [
                'success' => false,
                'errors' => array_values(
                    array_unique($errors)
                )
            ];
        }

        $passwordHash = password_hash(
            $data['password'],
            PASSWORD_DEFAULT
        );

        $this->pdo->beginTransaction();

        try {

            // Recheck settings inside the transaction.
            $statement = $this->pdo->query(
                "SELECT setting_key, setting_value
                 FROM system_settings
                 WHERE setting_key IN (
                     'allow_registration',
                     'maintenance_mode'
                 )
                 ORDER BY setting_key
                 FOR UPDATE"
            );

            $settings = $statement->fetchAll(
                PDO::FETCH_KEY_PAIR
            );

            $allowRegistration =
                $settings['allow_registration']
                ?? SettingsService::DEFAULTS['allow_registration'];

            $maintenanceMode =
                $settings['maintenance_mode']
                ?? SettingsService::DEFAULTS['maintenance_mode'];

            if (
                (string) $allowRegistration !== '1'
                || (string) $maintenanceMode !== '0'
            ) {

                $this->pdo->rollBack();

                return [
                    'success' => false,
                    'errors' => ['registration_disabled']
                ];
            }

            // ==================================
            // CREATE USER ACCOUNT
            // ==================================

            $statement = $this->pdo->prepare(
                "INSERT INTO users (
                    username,
                    password_hash,
                    role,
                    is_active
                ) VALUES (
                    :username,
                    :password_hash,
                    'student',
                    1
                )"
            );

            $statement->execute([
                'username' => $data['username'],
                'password_hash' => $passwordHash
            ]);

            $userId = (int) $this->pdo->lastInsertId();

            // ==================================
            // CREATE STUDENT PROFILE
            // ==================================

            $statement = $this->pdo->prepare(
                "INSERT INTO students (
                    user_id,
                    fullname,
                    matrix_no,
                    email,
                    course
                ) VALUES (
                    :user_id,
                    :fullname,
                    :matrix_no,
                    :email,
                    :course
                )"
            );

            $statement->execute([
                'user_id' => $userId,
                'fullname' => $data['fullname'],
                'matrix_no' => $data['matrix_no'],
                'email' => $data['email'],
                'course' => $data['course']
            ]);

            $this->pdo->commit();

            return [
                'success' => true,
                'user_id' => $userId
            ];

        } catch (PDOException $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // MySQL / MariaDB duplicate key error.
            if (
                (int) ($exception->errorInfo[1] ?? 0)
                === 1062
            ) {
                return [
                    'success' => false,
                    'errors' => ['duplicate_account']
                ];
            }

            throw $exception;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
