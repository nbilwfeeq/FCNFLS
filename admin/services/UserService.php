<?php

declare(strict_types=1);

final class UserService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    // ======================================
    // USER STATISTICS
    // ======================================

    public function statistics(): array
    {
        return $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(role = 'student'), 0) AS students,
                COALESCE(SUM(role = 'admin'), 0) AS admins,
                COALESCE(SUM(is_active = 1), 0) AS active,
                COALESCE(SUM(is_active = 0), 0) AS inactive
             FROM users"
        )->fetch(PDO::FETCH_ASSOC);
    }

    // ======================================
    // FIND USER
    // ======================================

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                u.user_id,
                u.username,
                u.role,
                u.is_active,
                u.created_at,
                s.student_id,
                s.fullname,
                s.matrix_no,
                s.email,
                s.course
             FROM users u
             LEFT JOIN students s
                ON u.user_id = s.user_id
             WHERE u.user_id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ======================================
    // SEARCH, FILTER & PAGINATION
    // ======================================

    public function paginate(array $filters): array
    {
        $where = [];
        $params = [];

        $search = trim($filters['q'] ?? '');

        if ($search !== '') {
            $where[] = "(
                u.username LIKE ?
                OR s.fullname LIKE ?
                OR s.matrix_no LIKE ?
                OR s.email LIKE ?
                OR s.course LIKE ?
            )";

            $keyword = '%' . $search . '%';

            $params = array_fill(0, 5, $keyword);
        }

        $role = $filters['role'] ?? '';

        if (in_array($role, ['student', 'admin'], true)) {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }

        $status = $filters['status'] ?? '';

        if (in_array($status, ['0', '1'], true)) {
            $where[] = 'u.is_active = ?';
            $params[] = (int) $status;
        }

        $whereSql = $where
            ? ' WHERE ' . implode(' AND ', $where)
            : '';

        $sortOptions = [
            'id_asc' => 'u.user_id ASC',
            'id_desc' => 'u.user_id DESC',
            'name_asc' => 'u.username ASC',
            'name_desc' => 'u.username DESC',
            'newest' => 'u.created_at DESC'
        ];

        $sort = $sortOptions[$filters['sort'] ?? 'newest']
            ?? $sortOptions['newest'];

        $perPage = (int) ($filters['per_page'] ?? 10);

        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $fromSql = "
            FROM users u
            LEFT JOIN students s
                ON u.user_id = s.user_id
            {$whereSql}
        ";

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) {$fromSql}"
        );

        $stmt->execute($params);

        $total = (int) $stmt->fetchColumn();

        $totalPages = max(
            1,
            (int) ceil($total / $perPage)
        );

        $page = max(
            1,
            min(
                $totalPages,
                (int) ($filters['page'] ?? 1)
            )
        );

        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT
                u.user_id,
                u.username,
                u.role,
                u.is_active,
                u.created_at,
                s.fullname,
                s.matrix_no,
                s.email,
                s.course
             {$fromSql}
             ORDER BY {$sort}, u.user_id ASC
             LIMIT {$perPage}
             OFFSET {$offset}"
        );

        $stmt->execute($params);

        return [
            'records' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'from' => $total ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total)
        ];
    }

    // ======================================
    // VALIDATION
    // ======================================

    public function validate(
        array $input,
        ?array $existing = null
    ): array {
        $text = static function (string $key) use ($input): string {
            return isset($input[$key])
                && is_string($input[$key])
                ? trim($input[$key])
                : '';
        };

        $username = $text('username');

        $password = isset($input['password'])
            && is_string($input['password'])
            ? $input['password']
            : '';

        $role = $existing !== null
            ? $existing['role']
            : 'student';

        $fullname = $text('fullname');

        $matrixNo = strtoupper($text('matrix_no'));

        $email = strtolower($matrixNo)
            . '@student.utem.edu.my';

        $course = strtoupper($text('course'));

        $courses = require __DIR__
            . '/../../config/courses.php';

        $errors = [];

        if (!preg_match('/^[a-zA-Z0-9._-]{3,100}$/', $username)) {
            $errors[] = 'invalid_username';
        }

        if ($existing === null || $password !== '') {
            if (
                strlen($password) < 12 ||
                strlen($password) > 72 ||
                strpos($password, "\0") !== false
            ) {
                $errors[] = 'invalid_password';
            }
        }

        if ($role === 'student') {

            // Validate full name
            if (
                $fullname === '' ||
                mb_strlen($fullname) > 150
            ) {
                $errors[] = 'invalid_fullname';
            }

            // Validate UTeM matric number
            if (!preg_match('/^B[0-9]{9}$/D', $matrixNo)) {
                $errors[] = 'invalid_matrix';
            }

            // Validate generated student email
            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !preg_match(
                    '/^b[0-9]{9}@student\.utem\.edu\.my$/D',
                    $email
                )
            ) {
                $errors[] = 'invalid_email';
            }

            // Validate FTMK course
            if (!array_key_exists($course, $courses)) {
                $errors[] = 'invalid_course';
            }
        }

        $id = (int) ($existing['user_id'] ?? 0);

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM users
             WHERE username = ?
             AND user_id <> ?"
        );

        $stmt->execute([$username, $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'duplicate_username';
        }

        if ($role === 'student') {

            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*)
                 FROM students
                 WHERE matrix_no = ?
                 AND user_id <> ?"
            );

            $stmt->execute([$matrixNo, $id]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'duplicate_matrix';
            }

            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*)
                 FROM students
                 WHERE email = ?
                 AND user_id <> ?"
            );

            $stmt->execute([$email, $id]);

            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'duplicate_email';
            }
        }

        return [
            'errors' => $errors,
            'data' => [
                'username' => $username,
                'password' => $password,
                'role' => $role,
                'fullname' => $fullname,
                'matrix_no' => $matrixNo,
                'email' => $email,
                'course' => $course
            ]
        ];
    }

    // ======================================
    // ACTIVITY LOG
    // ======================================

    private function log(
        string $action,
        string $description,
        ?int $actorId = null
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO admin_activity_logs
                (user_id, action, module, description)
             VALUES (?, ?, 'users', ?)"
        );

        $stmt->execute([
            $actorId,
            $action,
            $description
        ]);
    }

    // ======================================
    // CREATE STUDENT ACCOUNT
    // ======================================

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO users
                    (username, password_hash, role, is_active)
                 VALUES (?, ?, 'student', 1)"
            );

            $stmt->execute([
                $data['username'],
                password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                )
            ]);

            $id = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO students
                    (user_id, fullname, matrix_no, email, course)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $id,
                $data['fullname'],
                $data['matrix_no'],
                $data['email'],
                $data['course']
            ]);

            $this->log(
                'CREATE',
                'Created student account #' . $id
            );

            $this->pdo->commit();

            return $id;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    // ======================================
    // UPDATE STUDENT ACCOUNT
    // ======================================

    public function update(int $id, array $data): void
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT role FROM users
                 WHERE user_id = ? FOR UPDATE"
            );

            $stmt->execute([$id]);

            if ($stmt->fetchColumn() !== 'student') {
                throw new RuntimeException('Protected account.');
            }

            $stmt = $this->pdo->prepare(
                "UPDATE users
                 SET username = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([
                $data['username'],
                $id
            ]);

            if ($data['password'] !== '') {

                $stmt = $this->pdo->prepare(
                    "UPDATE users
                     SET password_hash = ?
                     WHERE user_id = ?"
                );

                $stmt->execute([
                    password_hash(
                        $data['password'],
                        PASSWORD_DEFAULT
                    ),
                    $id
                ]);
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO students
                    (user_id, fullname, matrix_no, email, course)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    fullname = IF(
                        user_id = VALUES(user_id),
                        VALUES(fullname),
                        fullname
                    ),
                    matrix_no = IF(
                        user_id = VALUES(user_id),
                        VALUES(matrix_no),
                        matrix_no
                    ),
                    email = IF(
                        user_id = VALUES(user_id),
                        VALUES(email),
                        email
                    ),
                    course = IF(
                        user_id = VALUES(user_id),
                        VALUES(course),
                        course
                    )"
            );

            // Existing profile is required for editing.
            $check = $this->pdo->prepare(
                "SELECT student_id FROM students
                 WHERE user_id = ? FOR UPDATE"
            );

            $check->execute([$id]);

            if (!$check->fetchColumn()) {
                throw new RuntimeException(
                    'Student profile is missing.'
                );
            }

            // Use a direct update for existing profiles.
            $stmt = $this->pdo->prepare(
                "UPDATE students SET
                    fullname = ?,
                    matrix_no = ?,
                    email = ?,
                    course = ?
                 WHERE user_id = ?"
            );

            $stmt->execute([
                $data['fullname'],
                $data['matrix_no'],
                $data['email'],
                $data['course'],
                $id
            ]);

            $this->log(
                'UPDATE',
                'Updated student account #' . $id
            );

            $this->pdo->commit();

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    // ======================================
    // ACTIVATE / DEACTIVATE STUDENT
    // ======================================

    public function setStatus(int $id, bool $active): void
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "UPDATE users
                 SET is_active = ?
                 WHERE user_id = ?
                 AND role = 'student'"
            );

            $stmt->execute([
                $active ? 1 : 0,
                $id
            ]);

            if ($stmt->rowCount() > 0) {
                $this->log(
                    $active ? 'ACTIVATE' : 'DEACTIVATE',
                    ($active ? 'Activated' : 'Deactivated')
                        . ' student account #' . $id
                );
            }

            $this->pdo->commit();

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}