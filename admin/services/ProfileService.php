<?php

final class ProfileService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================
    // INPUT HELPER
    // ==========================================

    private function text(
        array $input,
        string $key,
        bool $trim = true
    ): string {

        $value = $input[$key] ?? '';

        if (!is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }

    // ==========================================
    // VERIFY ADMINISTRATOR
    // ==========================================

    private function lockAdministrator(
        int $userId
    ): array {

        $statement = $this->pdo->prepare(
            'SELECT
                u.user_id,
                u.username,
                u.password_hash,
                a.fullname,
                a.email
             FROM users u
             INNER JOIN admin_profiles a
                ON u.user_id = a.user_id
             WHERE u.user_id = :user_id
                AND u.role = :role
                AND u.is_active = 1
             FOR UPDATE'
        );

        $statement->execute([
            'user_id' => $userId,
            'role' => 'admin'
        ]);

        $admin = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            throw new DomainException(
                'account_unavailable'
            );
        }

        return $admin;
    }

    // ==========================================
    // TRANSACTION HELPER
    // ==========================================

    private function transaction(
        int $userId,
        callable $operation
    ): void {

        $this->pdo->beginTransaction();

        try {

            $admin = $this->lockAdministrator(
                $userId
            );

            $operation($admin);

            $this->pdo->commit();

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    // ==========================================
    // ACTIVITY LOG
    // ==========================================

    private function log(
        int $userId,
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
            'action' => 'UPDATE',
            'module' => 'profile',
            'description' => $description
        ]);
    }

    // ==========================================
    // UPDATE PERSONAL INFORMATION
    // ==========================================

    public function updateInformation(
        int $userId,
        array $input
    ): void {

        $fullname = $this->text(
            $input,
            'fullname'
        );

        $username = $this->text(
            $input,
            'username'
        );

        $email = strtolower(
            $this->text($input, 'email')
        );

        if (
            $fullname === ''
            || mb_strlen($fullname) > 150
        ) {
            throw new DomainException(
                'invalid_fullname'
            );
        }

        if (
            !preg_match(
                '/^[a-zA-Z0-9._-]{3,100}$/D',
                $username
            )
        ) {
            throw new DomainException(
                'invalid_username'
            );
        }

        if (
            strlen($email) > 191
            || !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            throw new DomainException(
                'invalid_email'
            );
        }

        $this->transaction(
            $userId,
            function (array $admin) use (
                $userId,
                $fullname,
                $username,
                $email
            ) {

                // Duplicate username

                $statement = $this->pdo->prepare(
                    'SELECT user_id
                     FROM users
                     WHERE username = :username
                        AND user_id != :user_id
                     LIMIT 1'
                );

                $statement->execute([
                    'username' => $username,
                    'user_id' => $userId
                ]);

                if ($statement->fetchColumn() !== false) {
                    throw new DomainException(
                        'duplicate_username'
                    );
                }

                // Duplicate administrator email

                $statement = $this->pdo->prepare(
                    'SELECT admin_id
                     FROM admin_profiles
                     WHERE email = :email
                        AND user_id != :user_id
                     LIMIT 1'
                );

                $statement->execute([
                    'email' => $email,
                    'user_id' => $userId
                ]);

                if ($statement->fetchColumn() !== false) {
                    throw new DomainException(
                        'duplicate_email'
                    );
                }

                if (
                    $admin['fullname'] === $fullname
                    && $admin['username'] === $username
                    && $admin['email'] === $email
                ) {
                    throw new DomainException(
                        'no_changes'
                    );
                }

                // Update username

                $statement = $this->pdo->prepare(
                    'UPDATE users
                    SET password_hash = :password_hash,
                        session_version = session_version + 1
                    WHERE user_id = :user_id'
                );

                $statement->execute([
                    'username' => $username,
                    'user_id' => $userId
                ]);

                // Update administrator profile

                $statement = $this->pdo->prepare(
                    'UPDATE admin_profiles
                     SET fullname = :fullname,
                         email = :email
                     WHERE user_id = :user_id'
                );

                $statement->execute([
                    'fullname' => $fullname,
                    'email' => $email,
                    'user_id' => $userId
                ]);

                $this->log(
                    $userId,
                    'Administrator updated personal information.'
                );
            }
        );
    }

    // ==========================================
    // CHANGE PASSWORD
    // ==========================================

    public function changePassword(
        int $userId,
        array $input
    ): void {

        $current = $this->text(
            $input,
            'current_password',
            false
        );

        $password = $this->text(
            $input,
            'new_password',
            false
        );

        $confirmation = $this->text(
            $input,
            'confirm_password',
            false
        );

        if (
            $current === ''
            || strlen($current) > 72
            || str_contains($current, "\0")
        ) {
            throw new DomainException(
                'incorrect_password'
            );
        }

        if (
            strlen($password) < 12
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            throw new DomainException(
                'invalid_password'
            );
        }

        if ($password !== $confirmation) {
            throw new DomainException(
                'password_mismatch'
            );
        }

        $this->transaction(
            $userId,
            function (array $admin) use (
                $userId,
                $current,
                $password
            ) {

                if (
                    !password_verify(
                        $current,
                        $admin['password_hash']
                    )
                ) {
                    throw new DomainException(
                        'incorrect_password'
                    );
                }

                if (
                    password_verify(
                        $password,
                        $admin['password_hash']
                    )
                ) {
                    throw new DomainException(
                        'same_password'
                    );
                }

                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $statement = $this->pdo->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash
                     WHERE user_id = :user_id'
                );

                $statement->execute([
                    'password_hash' => $hash,
                    'user_id' => $userId
                ]);

                $this->log(
                    $userId,
                    'Administrator changed account password.'
                );
            }
        );
    }

    // ==========================================
    // UPLOAD PROFILE PICTURE
    // ==========================================

    public function uploadPicture(
        int $userId,
        array $file
    ): void {

        if (
            ($file['error'] ?? UPLOAD_ERR_NO_FILE)
            !== UPLOAD_ERR_OK
        ) {
            throw new DomainException(
                'invalid_upload'
            );
        }

        $temporaryPath = $file['tmp_name'] ?? '';

        if (
            !is_string($temporaryPath)
            || !is_uploaded_file($temporaryPath)
        ) {
            throw new DomainException(
                'invalid_upload'
            );
        }

        $size = filesize($temporaryPath);

        if (
            $size === false
            || $size < 1
            || $size > 2 * 1024 * 1024
        ) {
            throw new DomainException(
                'image_too_large'
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($temporaryPath);

        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !in_array(
                $mime,
                $allowedTypes,
                true
            )
        ) {
            throw new DomainException(
                'invalid_image'
            );
        }

        $dimensions = @getimagesize(
            $temporaryPath
        );

        if (
            !$dimensions
            || $dimensions['mime'] !== $mime
            || $dimensions[0] < 1
            || $dimensions[1] < 1
            || $dimensions[0] > 4096
            || $dimensions[1] > 4096
        ) {
            throw new DomainException(
                'invalid_image'
            );
        }

        // Re-encode image to remove unrelated file content
        // and embedded metadata.

        if (
            !function_exists('imagecreatefromstring')
        ) {
            throw new DomainException(
                'image_processing_unavailable'
            );
        }

        $raw = file_get_contents(
            $temporaryPath
        );

        $image = $raw !== false
            ? @imagecreatefromstring($raw)
            : false;

        if (!$image) {
            throw new DomainException(
                'invalid_image'
            );
        }

        $width = imagesx($image);
        $height = imagesy($image);

        $ratio = min(
            1,
            512 / max($width, $height)
        );

        $newWidth = max(
            1,
            (int) round($width * $ratio)
        );

        $newHeight = max(
            1,
            (int) round($height * $ratio)
        );

        $resized = imagecreatetruecolor(
            $newWidth,
            $newHeight
        );

        if (!$resized) {
            imagedestroy($image);

            throw new DomainException(
                'invalid_image'
            );
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        imagecopyresampled(
            $resized,
            $image,
            0,
            0,
            0,
            0,
            $newWidth,
            $newHeight,
            $width,
            $height
        );

        ob_start();

        $encoded = imagepng($resized, null, 6);

        $data = ob_get_clean();

        imagedestroy($image);
        imagedestroy($resized);

        if (
            !$encoded
            || !is_string($data)
            || $data === ''
            || strlen($data) > 2 * 1024 * 1024
        ) {
            throw new DomainException(
                'invalid_image'
            );
        }

        $this->transaction(
            $userId,
            function (array $admin) use (
                $userId,
                $data
            ) {

                $statement = $this->pdo->prepare(
                    'UPDATE admin_profiles
                     SET profile_image_data = :image_data,
                         profile_image_mime = :image_mime,
                         profile_image = NULL,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE user_id = :user_id'
                );

                $statement->bindValue(
                    ':image_data',
                    $data,
                    PDO::PARAM_LOB
                );

                $statement->bindValue(
                    ':image_mime',
                    'image/png'
                );

                $statement->bindValue(
                    ':user_id',
                    $userId,
                    PDO::PARAM_INT
                );

                $statement->execute();

                $this->log(
                    $userId,
                    'Administrator updated profile picture.'
                );
            }
        );
    }

    // ==========================================
    // REMOVE PROFILE PICTURE
    // ==========================================

    public function removePicture(
        int $userId
    ): void {

        $this->transaction(
            $userId,
            function (array $admin) use ($userId) {

                $statement = $this->pdo->prepare(
                    'UPDATE admin_profiles
                     SET profile_image = NULL,
                         profile_image_data = NULL,
                         profile_image_mime = NULL,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE user_id = :user_id
                        AND (
                            profile_image_data IS NOT NULL
                            OR profile_image IS NOT NULL
                        )'
                );

                $statement->execute([
                    'user_id' => $userId
                ]);

                if ($statement->rowCount() === 0) {
                    throw new DomainException(
                        'no_changes'
                    );
                }

                $this->log(
                    $userId,
                    'Administrator removed profile picture.'
                );
            }
        );
    }
}