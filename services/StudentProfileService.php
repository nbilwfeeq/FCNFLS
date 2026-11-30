<?php

final class StudentProfileService
{
    private PDO $pdo;

    private const MAX_IMAGE_SIZE = 2097152;

    private const MAX_IMAGE_DIMENSION = 4096;

    private const AVATAR_SIZE = 512;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================
    // NORMALIZE INPUT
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

        return $trim
            ? trim($value)
            : $value;
    }

    // ==========================================
    // LOCK CURRENT STUDENT ACCOUNT
    // ==========================================

    private function lockStudent(
        int $userId
    ): array {

        $statement = $this->pdo->prepare(
            'SELECT
                u.user_id,
                u.username,
                u.password_hash,
                u.session_version,
                s.student_id,
                s.fullname

             FROM users u

             INNER JOIN students s
                ON s.user_id = u.user_id

             WHERE u.user_id = :user_id
                AND u.role = :role
                AND u.is_active = 1

             LIMIT 1

             FOR UPDATE'
        );

        $statement->execute([
            'user_id' => $userId,
            'role' => 'student'
        ]);

        $student = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        $session = authSession();

        if (
            !$student
            || !$session
            || $session['role'] !== 'student'
            || (int) $session['user_id'] !== $userId
            || (int) $session['session_version']
                !== (int) $student['session_version']
        ) {

            throw new DomainException(
                'account_unavailable'
            );
        }

        return $student;
    }

    // ==========================================
    // DATABASE TRANSACTION
    // ==========================================

    private function transaction(
        int $userId,
        callable $callback
    ): mixed {

        $this->pdo->beginTransaction();

        try {

            $student = $this->lockStudent(
                $userId
            );

            $result = $callback($student);

            $this->pdo->commit();

            return $result;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {

                $this->pdo->rollBack();
            }

            throw $exception;
        }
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

        // ======================================
        // VALIDATE FULL NAME
        // ======================================

        if (
            $fullname === ''
            || mb_strlen($fullname) > 150
            || preg_match('/[\x00-\x1F\x7F]/', $fullname)
        ) {

            throw new DomainException(
                'invalid_fullname'
            );
        }

        // ======================================
        // VALIDATE USERNAME
        // ======================================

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

        $this->transaction(
            $userId,
            function (array $student) use (
                $userId,
                $fullname,
                $username
            ): void {

                // ==============================
                // CHECK FOR CHANGES
                // ==============================

                if (
                    $student['fullname'] === $fullname
                    && $student['username'] === $username
                ) {

                    throw new DomainException(
                        'no_changes'
                    );
                }

                // ==============================
                // CHECK DUPLICATE USERNAME
                // ==============================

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

                if (
                    $statement->fetchColumn()
                    !== false
                ) {

                    throw new DomainException(
                        'username_exists'
                    );
                }

                // ==============================
                // UPDATE USER ACCOUNT
                // ==============================

                $statement = $this->pdo->prepare(
                    'UPDATE users

                     SET username = :username,
                         updated_at = CURRENT_TIMESTAMP

                     WHERE user_id = :user_id'
                );

                try {

                    $statement->execute([
                        'username' => $username,
                        'user_id' => $userId
                    ]);

                } catch (PDOException $exception) {

                    if (
                        (int) ($exception->errorInfo[1] ?? 0)
                        === 1062
                    ) {

                        throw new DomainException(
                            'username_exists'
                        );
                    }

                    throw $exception;
                }

                // ==============================
                // UPDATE STUDENT PROFILE
                // ==============================

                $statement = $this->pdo->prepare(
                    'UPDATE students

                     SET fullname = :fullname

                     WHERE user_id = :user_id'
                );

                $statement->execute([
                    'fullname' => $fullname,
                    'user_id' => $userId
                ]);
            }
        );
    }

    // ==========================================
    // CHANGE PASSWORD
    // ==========================================

    public function changePassword(
        int $userId,
        array $input
    ): int {

        $currentPassword = $this->text(
            $input,
            'current_password',
            false
        );

        $newPassword = $this->text(
            $input,
            'new_password',
            false
        );

        $confirmPassword = $this->text(
            $input,
            'confirm_password',
            false
        );

        // ======================================
        // VALIDATE CURRENT PASSWORD
        // ======================================

        if (
            $currentPassword === ''
            || strlen($currentPassword) > 72
            || str_contains($currentPassword, "\0")
        ) {

            throw new DomainException(
                'invalid_current_password'
            );
        }

        // ======================================
        // VALIDATE NEW PASSWORD
        // ======================================

        if (
            strlen($newPassword) < 12
            || strlen($newPassword) > 72
            || str_contains($newPassword, "\0")
        ) {

            throw new DomainException(
                'invalid_new_password'
            );
        }

        // ======================================
        // PASSWORD CONFIRMATION
        // ======================================

        if ($newPassword !== $confirmPassword) {

            throw new DomainException(
                'password_mismatch'
            );
        }

        return $this->transaction(
            $userId,
            function (array $student) use (
                $userId,
                $currentPassword,
                $newPassword
            ): int {

                // ==============================
                // VERIFY CURRENT PASSWORD
                // ==============================

                if (
                    !password_verify(
                        $currentPassword,
                        $student['password_hash']
                    )
                ) {

                    throw new DomainException(
                        'incorrect_password'
                    );
                }

                // ==============================
                // PREVENT SAME PASSWORD
                // ==============================

                if (
                    password_verify(
                        $newPassword,
                        $student['password_hash']
                    )
                ) {

                    throw new DomainException(
                        'same_password'
                    );
                }

                // ==============================
                // GENERATE SECURE PASSWORD HASH
                // ==============================

                $passwordHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                // ==============================
                // UPDATE PASSWORD
                // ==============================

                $statement = $this->pdo->prepare(
                    'UPDATE users

                     SET password_hash = :password_hash,
                         session_version = session_version + 1,
                         updated_at = CURRENT_TIMESTAMP

                     WHERE user_id = :user_id'
                );

                $statement->execute([
                    'password_hash' => $passwordHash,
                    'user_id' => $userId
                ]);

                return (int) $student['session_version'] + 1;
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

        // ======================================
        // VALIDATE UPLOAD
        // ======================================

        if (
            ($file['error'] ?? UPLOAD_ERR_NO_FILE)
            !== UPLOAD_ERR_OK
        ) {

            throw new DomainException(
                'upload_failed'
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

        // ======================================
        // VALIDATE FILE SIZE
        // ======================================

        $fileSize = filesize($temporaryPath);

        if (
            $fileSize === false
            || $fileSize <= 0
            || $fileSize > self::MAX_IMAGE_SIZE
        ) {

            throw new DomainException(
                'image_too_large'
            );
        }

        // ======================================
        // VALIDATE REAL MIME TYPE
        // ======================================

        $fileInfo = new finfo(
            FILEINFO_MIME_TYPE
        );

        $mimeType = $fileInfo->file(
            $temporaryPath
        );

        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !in_array(
                $mimeType,
                $allowedTypes,
                true
            )
        ) {

            throw new DomainException(
                'invalid_image_type'
            );
        }

        // ======================================
        // VALIDATE IMAGE DIMENSIONS
        // ======================================

        $imageInfo = @getimagesize(
            $temporaryPath
        );

        if (
            !$imageInfo
            || ($imageInfo['mime'] ?? '') !== $mimeType
        ) {

            throw new DomainException(
                'invalid_image'
            );
        }

        $originalWidth = (int) $imageInfo[0];

        $originalHeight = (int) $imageInfo[1];

        if (
            $originalWidth < 1
            || $originalHeight < 1
            || $originalWidth > self::MAX_IMAGE_DIMENSION
            || $originalHeight > self::MAX_IMAGE_DIMENSION
        ) {

            throw new DomainException(
                'invalid_image_dimensions'
            );
        }

        // ======================================
        // CHECK GD EXTENSION
        // ======================================

        if (
            !function_exists('imagecreatefromstring')
            || !function_exists('imagecreatetruecolor')
            || !function_exists('imagepng')
        ) {

            throw new DomainException(
                'image_processing_unavailable'
            );
        }

        // ======================================
        // DECODE ORIGINAL IMAGE
        // ======================================

        $originalData = file_get_contents(
            $temporaryPath
        );

        if ($originalData === false) {

            throw new DomainException(
                'invalid_image'
            );
        }

        $sourceImage = @imagecreatefromstring(
            $originalData
        );

        if (!$sourceImage) {

            throw new DomainException(
                'invalid_image'
            );
        }

        // ======================================
        // CALCULATE NEW DIMENSIONS
        // ======================================

        $scale = min(
            self::AVATAR_SIZE / $originalWidth,
            self::AVATAR_SIZE / $originalHeight,
            1
        );

        $newWidth = max(
            1,
            (int) round($originalWidth * $scale)
        );

        $newHeight = max(
            1,
            (int) round($originalHeight * $scale)
        );

        $processedImage = null;

        try {

            // ==================================
            // CREATE OPTIMIZED IMAGE
            // ==================================

            $processedImage = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            if (!$processedImage) {

                throw new DomainException(
                    'image_processing_failed'
                );
            }

            imagealphablending(
                $processedImage,
                false
            );

            imagesavealpha(
                $processedImage,
                true
            );

            $transparent = imagecolorallocatealpha(
                $processedImage,
                0,
                0,
                0,
                127
            );

            imagefill(
                $processedImage,
                0,
                0,
                $transparent
            );

            // ==================================
            // RESIZE IMAGE
            // ==================================

            $resized = imagecopyresampled(
                $processedImage,
                $sourceImage,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $originalWidth,
                $originalHeight
            );

            if (!$resized) {

                throw new DomainException(
                    'image_processing_failed'
                );
            }

            // ==================================
            // CONVERT TO SAFE PNG FORMAT
            // ==================================

            ob_start();

            try {

                $encoded = imagepng(
                    $processedImage,
                    null,
                    6
                );

                $imageData = ob_get_contents();

            } finally {

                ob_end_clean();
            }

            if (
                !$encoded
                || !is_string($imageData)
                || $imageData === ''
                || strlen($imageData) > self::MAX_IMAGE_SIZE
            ) {

                throw new DomainException(
                    'image_processing_failed'
                );
            }

        } finally {

            imagedestroy($sourceImage);

            if ($processedImage) {

                imagedestroy($processedImage);
            }
        }

        // ======================================
        // SAVE IMAGE TO DATABASE
        // ======================================

        $this->transaction(
            $userId,
            function (array $student) use (
                $userId,
                $imageData
            ): void {

                $statement = $this->pdo->prepare(
                    'UPDATE students

                     SET profile_image_data = :image_data,
                         profile_image_mime = :image_mime

                     WHERE user_id = :user_id'
                );

                $statement->bindValue(
                    ':image_data',
                    $imageData,
                    PDO::PARAM_LOB
                );

                $statement->bindValue(
                    ':image_mime',
                    'image/png',
                    PDO::PARAM_STR
                );

                $statement->bindValue(
                    ':user_id',
                    $userId,
                    PDO::PARAM_INT
                );

                $statement->execute();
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
            function (array $student) use (
                $userId
            ): void {

                $statement = $this->pdo->prepare(
                    'UPDATE students

                     SET profile_image_data = NULL,
                         profile_image_mime = NULL

                     WHERE user_id = :user_id

                        AND (
                            profile_image_data IS NOT NULL
                            OR profile_image_mime IS NOT NULL
                        )'
                );

                $statement->execute([
                    'user_id' => $userId
                ]);

                if ($statement->rowCount() === 0) {

                    throw new DomainException(
                        'no_profile_picture'
                    );
                }
            }
        );
    }
}