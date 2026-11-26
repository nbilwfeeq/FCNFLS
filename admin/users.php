<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/services/UserService.php';

$service = new UserService($pdo);

$courses = require __DIR__
    . '/../config/courses.php';

$adminPageTitle = at('users');

// ==========================================
// TRANSLATIONS
// ==========================================

$umTranslations = [

    'title' => ['User Management', 'Pengurusan Pengguna'],
    'description' => [
        'Manage registered users and student accounts.',
        'Urus pengguna berdaftar dan akaun pelajar.'
    ],

    'add' => ['Add User', 'Tambah Pengguna'],
    'edit' => ['Edit User', 'Sunting Pengguna'],
    'view' => ['User Details', 'Butiran Pengguna'],
    'back' => ['Back to Users', 'Kembali ke Pengguna'],
    'save' => ['Save Changes', 'Simpan Perubahan'],
    'cancel' => ['Cancel', 'Batal'],
    'total' => ['Total Users', 'Jumlah Pengguna'],
    'students' => ['Students', 'Pelajar'],
    'admins' => ['Administrators', 'Pentadbir'],
    'student' => ['Student', 'Pelajar'],
    'admin' => ['Administrator', 'Pentadbir'],
    'active' => ['Active', 'Aktif'],
    'inactive' => ['Inactive', 'Tidak Aktif'],
    'activate' => ['Activate Account', 'Aktifkan Akaun'],
    'deactivate' => ['Deactivate Account', 'Nyahaktifkan Akaun'],
    'all_roles' => ['All Roles', 'Semua Peranan'],
    'all_status' => ['All Statuses', 'Semua Status'],
    'search' => ['Search users...', 'Cari pengguna...'],
    'apply' => ['Apply Filters', 'Terapkan Penapis'],
    'reset' => ['Reset', 'Tetapkan Semula'],
    'username' => ['Username', 'Nama Pengguna'],
    'fullname' => ['Full Name', 'Nama Penuh'],
    'matrix_no' => ['Matric Number', 'Nombor Matrik'],
    'email' => ['Email Address', 'Alamat E-mel'],
    'course' => ['Course', 'Program Pengajian'],
    'password' => ['Password', 'Kata Laluan'],
    'role' => ['Role', 'Peranan'],
    'status' => ['Status', 'Status'],
    'created_at' => ['Registration Record', 'Rekod Pendaftaran'],
    'actions' => ['Actions', 'Tindakan'],
    'id' => ['User ID', 'ID Pengguna'],
    'no_records' => ['No users found.', 'Tiada pengguna dijumpai.'],
    'not_found' => ['User not found.', 'Pengguna tidak dijumpai.'],
    'rows' => ['Rows per page', 'Rekod setiap halaman'],
    'sort' => ['Sort by', 'Susun mengikut'],
    'id_asc' => ['ID: Ascending', 'ID: Menaik'],
    'id_desc' => ['ID: Descending', 'ID: Menurun'],
    'name_asc' => ['Username: A–Z', 'Nama pengguna: A–Z'],
    'name_desc' => ['Username: Z–A', 'Nama pengguna: Z–A'],
    'newest' => ['Newest First', 'Terbaharu Dahulu'],

    'showing' => [
        'Showing %d–%d of %d records',
        'Memaparkan %d–%d daripada %d rekod'
    ],

    'password_hint' => [
        'Use at least 12 characters and no more than 72 bytes.',
        'Gunakan sekurang-kurangnya 12 aksara dan maksimum 72 bait.'
    ],

    'password_edit_hint' => [
        'Leave blank to keep the current password.',
        'Biarkan kosong untuk mengekalkan kata laluan semasa.'
    ],

    'protected' => [
        'Administrator accounts are protected during development.',
        'Akaun pentadbir dilindungi sepanjang pembangunan.'
    ],

    'student_only' => [
        'Only student accounts can be created in this development phase.',
        'Hanya akaun pelajar boleh ditambah dalam fasa pembangunan ini.'
    ],

    'status_notice' => [
        'Account status is stored in the database. Login enforcement will be integrated during authentication development.',
        'Status akaun disimpan dalam pangkalan data. Penguatkuasaan log masuk akan diintegrasikan semasa pembangunan pengesahan.'
    ],

    'confirm_status' => [
        'Are you sure you want to change this account status?',
        'Adakah anda pasti mahu menukar status akaun ini?'
    ],

    'created' => [
        'User created successfully.',
        'Pengguna berjaya ditambah.'
    ],

    'updated' => [
        'User updated successfully.',
        'Pengguna berjaya dikemaskini.'
    ],

    'status_updated' => [
        'Account status updated successfully.',
        'Status akaun berjaya dikemaskini.'
    ],

    'save_failed' => [
        'Unable to save user. Check the server error log.',
        'Pengguna gagal disimpan. Semak log ralat pelayan.'
    ],

    'invalid_username' => [
        'Username must contain 3–100 letters, numbers, dots, underscores or hyphens.',
        'Nama pengguna mesti mengandungi 3–100 huruf, nombor, titik, garis bawah atau sempang.'
    ],

    'invalid_password' => [
        'Password must contain at least 12 characters and no more than 72 bytes.',
        'Kata laluan mesti mengandungi sekurang-kurangnya 12 aksara dan maksimum 72 bait.'
    ],

        'invalid_fullname' => ['Invalid full name.', 'Nama penuh tidak sah.'],
        'invalid_matrix' => [
        'Please enter a valid UTeM matric number. Example: B032510053.',
        'Sila masukkan nombor matrik UTeM yang sah. Contoh: B032510053.'
    ],

    'invalid_email' => [
        'A valid UTeM student email is required.',
        'E-mel pelajar UTeM yang sah diperlukan.'
    ],

    'invalid_course' => [
        'Please select a valid FTMK course.',
        'Sila pilih program pengajian FTMK yang sah.'
    ],
    'duplicate_username' => ['Username already exists.', 'Nama pengguna telah wujud.'],
    'duplicate_matrix' => ['Matric number already exists.', 'Nombor matrik telah wujud.'],
    'duplicate_email' => ['Email already exists.', 'E-mel telah wujud.'],
    'select_course' => [
        'Select Course',
        'Pilih Program Pengajian'
    ],

    'matrix_hint' => [
        'Example: B032510053',
        'Contoh: B032510053'
    ],

    'student_email' => [
        'UTeM Student Email',
        'E-mel Pelajar UTeM'
    ],

    'student_email_hint' => [
        'Email is automatically generated from the matric number.',
        'E-mel dijana secara automatik berdasarkan nombor matrik.'
    ],
];

function um(string $key): string
{
    global $umTranslations, $language;

    return $umTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function umQuery(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key])
        ? $_GET[$key]
        : $default;
}

function userUrl(array $params = []): string
{
    global $language;

    $params['lang'] = $language;

    return adminUrl('users.php')
        . '?' . http_build_query($params);
}

function umRedirect(array $params = []): void
{
    header('Location: ' . userUrl($params));
    exit;
}

// ==========================================
// REQUEST HANDLING
// ==========================================

$action = umQuery('action', 'list');

if (!in_array(
    $action,
    ['list', 'create', 'edit', 'view'],
    true
)) {
    $action = 'list';
}

$id = max(0, (int) umQuery('id', '0'));

$user = null;
$errors = [];

if (in_array($action, ['view', 'edit'], true)) {

    $user = $service->find($id);

    if ($user === null) {
        http_response_code(404);
        exit(e(um('not_found')));
    }

    if ($action === 'edit' && $user['role'] !== 'student') {
        http_response_code(403);
        exit(e(um('protected')));
    }
}

$form = $user ?? [
    'username' => '',
    'fullname' => '',
    'matrix_no' => '',
    'email' => '',
    'course' => '',
    'role' => 'student'
];

// ==========================================
// POST REQUESTS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    adminVerifyCsrf();

    $operation = $_POST['operation'] ?? '';

    if ($operation === 'status' && $action === 'view') {

        if ($user['role'] !== 'student') {
            http_response_code(403);
            exit(e(um('protected')));
        }

        $status = $_POST['is_active'] ?? '';

        if (!in_array($status, ['0', '1'], true)) {
            http_response_code(400);
            exit('Invalid status.');
        }

        try {
            $service->setStatus($id, $status === '1');

            $_SESSION['user_flash'] = 'status_updated';

            umRedirect([
                'action' => 'view',
                'id' => $id
            ]);

        } catch (Throwable $exception) {

            error_log($exception->getMessage());
            $errors[] = 'save_failed';
        }

    } elseif (
        $operation === 'save' &&
        in_array($action, ['create', 'edit'], true)
    ) {

        $validation = $service->validate(
            $_POST,
            $action === 'edit' ? $user : null
        );

        $errors = $validation['errors'];

        foreach ([
            'username',
            'fullname',
            'matrix_no',
            'email',
            'course'
        ] as $field) {

            $form[$field] = isset($_POST[$field])
                && is_string($_POST[$field])
                ? $_POST[$field]
                : '';
        }

        if (!$errors) {

            try {
                if ($action === 'create') {

                    $newId = $service->create(
                        $validation['data']
                    );

                    $_SESSION['user_flash'] = 'created';

                    umRedirect([
                        'action' => 'view',
                        'id' => $newId
                    ]);

                } else {

                    $service->update(
                        $id,
                        $validation['data']
                    );

                    $_SESSION['user_flash'] = 'updated';

                    umRedirect([
                        'action' => 'view',
                        'id' => $id
                    ]);
                }

            } catch (Throwable $exception) {

                error_log($exception->getMessage());
                $errors[] = 'save_failed';
            }
        }

    } else {

        http_response_code(405);
        exit('Method not allowed.');
    }
}

// ==========================================
// FILTERS & STATISTICS
// ==========================================

$filters = [
    'q' => umQuery('q'),
    'role' => umQuery('role'),
    'status' => umQuery('status'),
    'sort' => umQuery('sort', 'newest'),
    'per_page' => umQuery('per_page', '10'),
    'page' => umQuery('page', '1')
];

$stats = $service->statistics();
$result = $service->paginate($filters);

$flash = $_SESSION['user_flash'] ?? null;
unset($_SESSION['user_flash']);

require __DIR__ . '/includes/header.php';

?>

<!-- PAGE HEADING -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            FCNFLS · <?= e(at('management')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(um(
                $action === 'list'
                    ? 'title'
                    : ($action === 'create' ? 'add' : $action)
            )) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(um('description')) ?>
        </p>

    </div>

    <?php if ($action === 'list'): ?>

        <a
            href="<?= e(userUrl(['action' => 'create'])) ?>"
            class="admin-btn admin-btn-primary"
        >
            <i data-lucide="user-plus"></i>
            <?= e(um('add')) ?>
        </a>

    <?php else: ?>

        <a
            href="<?= e(userUrl()) ?>"
            class="admin-btn"
        >
            <i data-lucide="arrow-left"></i>
            <?= e(um('back')) ?>
        </a>

    <?php endif; ?>

</section>

<!-- FLASH MESSAGES -->

<?php if (is_string($flash)): ?>

    <div class="admin-alert success">
        <?= e(um($flash)) ?>
    </div>

<?php endif; ?>

<?php if ($errors): ?>

    <div class="admin-alert error">

        <?php foreach ($errors as $error): ?>

            <p><?= e(um($error)) ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>


<?php if ($action === 'list'): ?>

<!-- ======================================
     STATISTICS
======================================= -->

<section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

    <?php

    $cards = [
        ['total', 'users'],
        ['students', 'graduation-cap'],
        ['admins', 'shield-check'],
        ['active', 'user-check'],
        ['inactive', 'user-x']
    ];

    ?>

    <?php foreach ($cards as [$key, $icon]): ?>

        <article class="admin-card">

            <div class="admin-stat-icon">
                <i data-lucide="<?= e($icon) ?>"></i>
            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e(um($key)) ?>
            </p>

            <h2 class="admin-stat-value">
                <?= number_format((int) $stats[$key]) ?>
            </h2>

        </article>

    <?php endforeach; ?>

</section>

<!-- ======================================
     SEARCH & FILTERS
======================================= -->

<section class="admin-card mt-6">

    <form
        method="GET"
        action="<?= e(adminUrl('users.php')) ?>"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">

            <input
                type="search"
                name="q"
                class="admin-input"
                value="<?= e($filters['q']) ?>"
                placeholder="<?= e(um('search')) ?>"
                aria-label="<?= e(um('search')) ?>"
            >

            <select
                name="role"
                class="admin-select w-full"
                aria-label="<?= e(um('role')) ?>"
            >

                <option value="">
                    <?= e(um('all_roles')) ?>
                </option>

                <?php foreach (['student', 'admin'] as $role): ?>

                    <option
                        value="<?= e($role) ?>"
                        <?= $filters['role'] === $role
                            ? 'selected' : '' ?>
                    >
                        <?= e(um($role)) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select
                name="status"
                class="admin-select w-full"
                aria-label="<?= e(um('status')) ?>"
            >

                <option value="">
                    <?= e(um('all_status')) ?>
                </option>

                <option
                    value="1"
                    <?= $filters['status'] === '1'
                        ? 'selected' : '' ?>
                >
                    <?= e(um('active')) ?>
                </option>

                <option
                    value="0"
                    <?= $filters['status'] === '0'
                        ? 'selected' : '' ?>
                >
                    <?= e(um('inactive')) ?>
                </option>

            </select>

        </div>

        <div class="admin-filter-actions">

            <div class="flex flex-wrap gap-3">

                <select
                    name="sort"
                    class="admin-select"
                    aria-label="<?= e(um('sort')) ?>"
                >

                    <?php foreach ([
                        'newest',
                        'id_asc',
                        'id_desc',
                        'name_asc',
                        'name_desc'
                    ] as $sort): ?>

                        <option
                            value="<?= e($sort) ?>"
                            <?= $filters['sort'] === $sort
                                ? 'selected' : '' ?>
                        >
                            <?= e(um($sort)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <select
                    name="per_page"
                    class="admin-select"
                    aria-label="<?= e(um('rows')) ?>"
                >

                    <?php foreach ([10, 25, 50] as $size): ?>

                        <option
                            value="<?= $size ?>"
                            <?= $result['per_page'] === $size
                                ? 'selected' : '' ?>
                        >
                            <?= $size ?> · <?= e(um('rows')) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="flex flex-wrap gap-2">

                <a
                    href="<?= e(userUrl()) ?>"
                    class="admin-btn"
                >
                    <i data-lucide="rotate-ccw"></i>
                    <?= e(um('reset')) ?>
                </a>

                <button
                    type="submit"
                    class="admin-btn admin-btn-primary"
                >
                    <i data-lucide="list-filter"></i>
                    <?= e(um('apply')) ?>
                </button>

            </div>

        </div>

    </form>

    <!-- USER TABLE -->

    <div class="admin-table-wrapper mt-6">

        <table class="admin-table">

            <thead>

                <tr>

                    <?php foreach ([
                        'id',
                        'username',
                        'matrix_no',
                        'email',
                        'role',
                        'status',
                        'actions'
                    ] as $column): ?>

                        <th><?= e(um($column)) ?></th>

                    <?php endforeach; ?>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($result['records'] as $row): ?>

                    <tr>

                        <td>
                            #<?= (int) $row['user_id'] ?>
                        </td>

                        <td>

                            <div class="flex items-center gap-3">

                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#FAB61A]/20 font-semibold text-[#A36B00] dark:text-[#FAB61A]">

                                    <?= e(mb_strtoupper(
                                        mb_substr(
                                            $row['username'],
                                            0,
                                            1
                                        )
                                    )) ?>

                                </div>

                                <div>

                                    <div class="admin-facility-name">
                                        <?= e($row['username']) ?>
                                    </div>

                                    <div class="admin-facility-subtitle">
                                        <?= e($row['fullname'] ?? '') ?>
                                    </div>

                                </div>

                            </div>

                        </td>

                        <td>
                            <?= e($row['matrix_no'] ?? '—') ?>
                        </td>

                        <td>
                            <?= e($row['email'] ?? '—') ?>
                        </td>

                        <td>

                            <span class="admin-category-tag">
                                <?= e(um($row['role'])) ?>
                            </span>

                        </td>

                        <td>

                            <?php if ((int) $row['is_active'] === 1): ?>

                                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-500/10 px-3 py-1 text-xs font-medium text-green-700 dark:text-green-400">

                                    <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>

                                    <?= e(um('active')) ?>

                                </span>

                            <?php else: ?>

                                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-500/10 px-3 py-1 text-xs font-medium text-red-700 dark:text-red-400">

                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>

                                    <?= e(um('inactive')) ?>

                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <div class="admin-table-actions">

                                <a
                                    class="admin-btn admin-btn-sm"
                                    href="<?= e(userUrl([
                                        'action' => 'view',
                                        'id' => $row['user_id']
                                    ])) ?>"
                                    title="<?= e(um('view')) ?>"
                                    aria-label="<?= e(um('view')) ?>"
                                >
                                    <i data-lucide="eye"></i>
                                </a>

                                <?php if ($row['role'] === 'student'): ?>

                                    <a
                                        class="admin-btn admin-btn-sm"
                                        href="<?= e(userUrl([
                                            'action' => 'edit',
                                            'id' => $row['user_id']
                                        ])) ?>"
                                        title="<?= e(um('edit')) ?>"
                                        aria-label="<?= e(um('edit')) ?>"
                                    >
                                        <i data-lucide="pencil"></i>
                                    </a>

                                <?php else: ?>

                                    <button
                                        class="admin-btn admin-btn-sm"
                                        disabled
                                        title="<?= e(um('protected')) ?>"
                                    >
                                        <i data-lucide="lock"></i>
                                    </button>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$result['records']): ?>

                    <tr>

                        <td colspan="7">

                            <div class="admin-empty-state">

                                <i data-lucide="users"></i>

                                <?= e(um('no_records')) ?>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- PAGINATION -->

    <div class="admin-pagination">

        <p class="admin-muted text-xs">

            <?= e(sprintf(
                um('showing'),
                $result['from'],
                $result['to'],
                $result['total']
            )) ?>

        </p>

        <div class="admin-page-links">

            <?php for (
                $page = 1;
                $page <= $result['total_pages'];
                $page++
            ): ?>

                <a
                    class="admin-page-link <?= $page ===
                        $result['page'] ? 'active' : '' ?>"
                    href="<?= e(userUrl(array_merge(
                        $filters,
                        ['page' => $page]
                    ))) ?>"
                    <?= $page === $result['page']
                        ? 'aria-current="page"' : '' ?>
                >
                    <?= $page ?>
                </a>

            <?php endfor; ?>

        </div>

    </div>

</section>


<?php elseif (
    $action === 'create' || $action === 'edit'
): ?>

<!-- ======================================
     CREATE / EDIT USER
======================================= -->

<div class="admin-dev-notice">

    <i data-lucide="shield-check"></i>

    <?= e(um('student_only')) ?>

</div>

<section class="admin-card">

    <form
        method="POST"
        action="<?= e(userUrl([
            'action' => $action,
            'id' => $id
        ])) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(adminCsrfToken()) ?>"
        >

        <input
            type="hidden"
            name="operation"
            value="save"
        >

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

            <?php

            $fields = [
                ['username', 'text', 100],
                ['fullname', 'text', 150]
            ];

            ?>

            <?php foreach ($fields as [$key, $type, $max]): ?>

                <div>

                    <label
                        class="admin-field-label"
                        for="<?= e($key) ?>"
                    >
                        <?= e(um($key)) ?> *
                    </label>

                    <input
                        type="<?= e($type) ?>"
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        class="admin-input"
                        maxlength="<?= $max ?>"
                        value="<?= e((string) ($form[$key] ?? '')) ?>"
                        required
                    >

                </div>

            <?php endforeach; ?>


            <!-- MATRIC NUMBER -->

            <div>

                <label
                    class="admin-field-label"
                    for="matrix_no"
                >
                    <?= e(um('matrix_no')) ?> *
                </label>

                <input
                    type="text"
                    id="matrix_no"
                    name="matrix_no"
                    class="admin-input uppercase"
                    maxlength="10"
                    minlength="10"
                    pattern="[Bb][0-9]{9}"
                    placeholder="B032510053"
                    value="<?= e((string) ($form['matrix_no'] ?? '')) ?>"
                    autocomplete="off"
                    required
                >

                <p class="admin-field-hint">
                    <?= e(um('matrix_hint')) ?>
                </p>

            </div>


            <!-- AUTO-GENERATED STUDENT EMAIL -->

            <div>

                <label
                    class="admin-field-label"
                    for="email"
                >
                    <?= e(um('student_email')) ?> *
                </label>

                <div class="relative">

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="admin-input cursor-not-allowed pr-10 opacity-75"
                        value="<?= e((string) ($form['email'] ?? '')) ?>"
                        placeholder="@student.utem.edu.my"
                        readonly
                    >

                    <i
                        data-lucide="lock"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 opacity-50"
                    ></i>

                </div>

                <p class="admin-field-hint">
                    <?= e(um('student_email_hint')) ?>
                </p>

            </div>


            <!-- FTMK COURSE SELECTION -->

            <div class="min-w-0">

                <label
                    class="admin-field-label"
                    for="course"
                >
                    <?= e(um('course')) ?> *
                </label>

                <select
                    id="course"
                    name="course"
                    class="admin-select w-full"
                    required
                >

                    <option value="">
                        <?= e(um('select_course')) ?>
                    </option>

                    <?php foreach ($courses as $code => $name): ?>

                        <option
                            value="<?= e($code) ?>"
                            <?= ($form['course'] ?? '') === $code
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e($code . ' — ' . $name) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- ROLE -->

            <div>

                <label class="admin-field-label" for="role">
                    <?= e(um('role')) ?>
                </label>

                <input
                    type="text"
                    id="role"
                    class="admin-input"
                    value="<?= e(um('student')) ?>"
                    disabled
                >

            </div>

            <!-- PASSWORD -->

            <div class="md:col-span-2">

                <label
                    class="admin-field-label"
                    for="password"
                >
                    <?= e(um('password')) ?>
                    <?= $action === 'create' ? '*' : '' ?>
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="admin-input"
                    minlength="12"
                    maxlength="72"
                    autocomplete="new-password"
                    <?= $action === 'create' ? 'required' : '' ?>
                >

                <p class="admin-field-hint">
                    <?= e(um('password_hint')) ?>
                </p>

                <?php if ($action === 'edit'): ?>

                    <p class="admin-field-hint">
                        <?= e(um('password_edit_hint')) ?>
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <div class="mt-8 flex flex-wrap justify-end gap-3">

            <a
                href="<?= e(userUrl()) ?>"
                class="admin-btn"
            >
                <?= e(um('cancel')) ?>
            </a>

            <button
                type="submit"
                class="admin-btn admin-btn-primary"
            >
                <i data-lucide="save"></i>
                <?= e(um('save')) ?>
            </button>

        </div>

    </form>

</section>


<?php elseif ($action === 'view'): ?>

<!-- ======================================
     USER DETAILS
======================================= -->

<section class="admin-card">

    <div class="admin-card-header">

        <div class="flex items-center gap-4">

            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#FAB61A]/20 text-2xl font-bold text-[#A36B00] dark:text-[#FAB61A]">

                <?= e(mb_strtoupper(
                    mb_substr($user['username'], 0, 1)
                )) ?>

            </div>

            <div>

                <h2 class="admin-page-title">

                    <?= e(
                        $user['fullname']
                        ?: $user['username']
                    ) ?>

                </h2>

                <p class="admin-card-description">

                    <?= e(um('id')) ?>
                    #<?= (int) $user['user_id'] ?>

                </p>

            </div>

        </div>

        <?php if ($user['role'] === 'student'): ?>

            <a
                class="admin-btn admin-btn-primary"
                href="<?= e(userUrl([
                    'action' => 'edit',
                    'id' => $id
                ])) ?>"
            >
                <i data-lucide="pencil"></i>
                <?= e(um('edit')) ?>
            </a>

        <?php endif; ?>

    </div>

    <div class="admin-detail-grid mt-8">

        <?php

        $details = [
            'username' => $user['username'],
            'fullname' => $user['fullname'],
            'matrix_no' => $user['matrix_no'],
            'email' => $user['email'],
            'course' => isset($courses[$user['course'] ?? ''])
            ? $user['course'] . ' — ' . $courses[$user['course']]
            : ($user['course'] ?? '—'),
            'role' => um($user['role']),
            'status' => um(
                (int) $user['is_active'] === 1
                    ? 'active'
                    : 'inactive'
            ),
            'created_at' => $user['created_at']
        ];

        ?>

        <?php foreach ($details as $label => $value): ?>

            <div>

                <p class="admin-detail-label">
                    <?= e(um($label)) ?>
                </p>

                <p class="admin-detail-value">
                    <?= e((string) ($value ?? '—')) ?>
                </p>

            </div>

        <?php endforeach; ?>

    </div>

</section>

<!-- ACCOUNT STATUS -->

<?php if ($user['role'] === 'student'): ?>

    <section class="admin-card mt-6">

        <div class="admin-card-header">

            <div>

                <h2 class="text-lg font-semibold">
                    <?= e(um('status')) ?>
                </h2>

                <p class="admin-card-description mt-2">
                    <?= e(um('status_notice')) ?>
                </p>

            </div>

        </div>

        <?php $isActive = (int) $user['is_active'] === 1; ?>

        <form
            method="POST"
            class="mt-5"
            action="<?= e(userUrl([
                'action' => 'view',
                'id' => $id
            ])) ?>"
            onsubmit="return confirm(this.dataset.confirm)"
            data-confirm="<?= e(um('confirm_status')) ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(adminCsrfToken()) ?>"
            >

            <input
                type="hidden"
                name="operation"
                value="status"
            >

            <input
                type="hidden"
                name="is_active"
                value="<?= $isActive ? '0' : '1' ?>"
            >

            <button
                type="submit"
                class="admin-btn <?= $isActive
                    ? 'border-red-500/30 text-red-600 dark:text-red-400'
                    : 'admin-btn-primary' ?>"
            >

                <i data-lucide="<?= $isActive
                    ? 'user-x'
                    : 'user-check' ?>"></i>

                <?= e(um(
                    $isActive
                        ? 'deactivate'
                        : 'activate'
                )) ?>

            </button>

        </form>

    </section>

<?php else: ?>

    <div class="admin-dev-notice mt-6">

        <i data-lucide="shield-check"></i>

        <?= e(um('protected')) ?>

    </div>

<?php endif; ?>

<?php endif; ?>

<script
    src="<?= e(adminAsset('js/admin/users.js')) ?>"
    defer
></script>

<?php require __DIR__ . '/includes/footer.php'; ?>