
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

require_once __DIR__
    . '/../admin/services/SettingsService.php';

$settingsService = new SettingsService($pdo);

$systemSettings = $settingsService->getAll();

$registrationEnabled =
    $systemSettings['allow_registration'] === '1'
    && $systemSettings['maintenance_mode'] === '0';

header('Cache-Control: no-store');

$authService = new AuthService($pdo);

$loginTranslations = [
    'portal' => ['User Portal', 'Portal Pengguna'],
    'welcome' => ['Welcome back.', 'Selamat kembali.'],
    'description' => [
        'Sign in to your FCNFLS account.',
        'Log masuk ke akaun FCNFLS anda.'
    ],
    'hero_title' => [
        'Your campus. Within reach.',
        'Kampus anda. Dalam genggaman.'
    ],
    'hero_description' => [
        'Explore facilities and navigate FTMK with confidence.',
        'Terokai fasiliti dan navigasi FTMK dengan yakin.'
    ],
    'discover' => [
        'Discover campus facilities',
        'Terokai fasiliti kampus'
    ],
    'map' => [
        'Interactive campus map',
        'Peta kampus interaktif'
    ],
    'navigation' => [
        'Find your way around FTMK',
        'Cari laluan anda di FTMK'
    ],
    'username' => ['Username', 'Nama Pengguna'],
    'username_placeholder' => [
        'Enter your username',
        'Masukkan nama pengguna'
    ],
    'password' => ['Password', 'Kata Laluan'],
    'password_placeholder' => [
        'Enter your password',
        'Masukkan kata laluan'
    ],
    'sign_in' => ['Sign In', 'Log Masuk'],
    'signing_in' => [
        'Signing in...',
        'Sedang log masuk...'
    ],
    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],
    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ],
    'no_account' => [
        "Don't have an account?",
        'Belum mempunyai akaun?'
    ],
    'register' => ['Register', 'Daftar'],
    'back' => [
        'Back to homepage',
        'Kembali ke halaman utama'
    ],
    'invalid_credentials' => [
        'Invalid credentials or account unavailable.',
        'Maklumat log masuk tidak sah atau akaun tidak tersedia.'
    ],
    'too_many_attempts' => [
        'Too many failed attempts. Please try again later.',
        'Terlalu banyak percubaan gagal. Sila cuba lagi kemudian.'
    ],
    'csrf_error' => [
        'Your security token has expired. Refresh the page and try again.',
        'Token keselamatan telah tamat. Muat semula halaman dan cuba lagi.'
    ],
    'server_error' => [
        'Unable to sign in. Please try again.',
        'Log masuk gagal. Sila cuba lagi.'
    ],
    'login_success' => [
        'Signed in successfully. Redirecting...',
        'Berjaya log masuk. Mengalihkan halaman...'
    ],
    'logged_out' => [
        'You have been signed out successfully.',
        'Anda telah berjaya log keluar.'
    ],
    'session_expired' => [
        'Your session has expired. Please sign in again.',
        'Sesi anda telah tamat. Sila log masuk semula.'
    ],
    'admin_session' => [
        'Please sign out of your administrator account first.',
        'Sila log keluar daripada akaun pentadbir terlebih dahulu.'
    ],
    'admin_console' => [
        'Return to Admin Console',
        'Kembali ke Konsol Pentadbir'
    ],
    'login_required' => [
        'Please sign in to continue.',
        'Sila log masuk untuk meneruskan.'
    ],
    'registered' => [
    'Account created successfully. You may now sign in.',
    'Akaun berjaya dicipta. Anda kini boleh log masuk.'
    ],
    'registration_unavailable' => [
        'Student registration is currently unavailable.',
        'Pendaftaran pelajar tidak tersedia buat masa ini.'
    ]
];

function sl(string $key): string
{
    global $loginTranslations, $language;

    return $loginTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function studentLoginJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// CURRENT SESSION
// ==========================================

$currentUser = $authService->currentUser();

if ($currentUser) {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        studentLoginJson([
            'success' => false,
            'message' => $language === 'ms'
                ? 'Anda telah log masuk. Sila muat semula halaman.'
                : 'You are already signed in. Please refresh the page.'
        ], 409);
    }

    header('Location: ' . $baseUrl . 'index.php');

    exit;
}

// ==========================================
// LOGIN REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

        studentLoginJson([
            'success' => false,
            'message' => sl('csrf_error')
        ], 403);
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (
        !is_string($username)
        || !is_string($password)
    ) {
        studentLoginJson([
            'success' => false,
            'message' => sl('invalid_credentials')
        ], 422);
    }

    try {

        $result = $authService->login(
            $username,
            $password,
            'any'
        );

        if (!$result['success']) {

            $locked = $result['code']
                === 'too_many_attempts';

            if ($locked) {
                header(
                    'Retry-After: '
                    . (int) $result['retry_after']
                );
            }

            studentLoginJson([
                'success' => false,
                'message' => sl($result['code']),
                'retry_after' =>
                    $result['retry_after'] ?? 0
            ], $locked ? 429 : 401);
        }

        studentLoginJson([
            'success' => true,
            'message' => sl('login_success'),
            'redirect' => $baseUrl . 'index.php'
        ]);

    } catch (Throwable $exception) {

        error_log(
            'FCNFLS student login failed: '
            . $exception->getMessage()
        );

        studentLoginJson([
            'success' => false,
            'message' => sl('server_error')
        ], 500);
    }
}

// ==========================================
// PAGE NOTIFICATION
// ==========================================

$reason = $_GET['reason'] ?? '';

$allowedReasons = [
    'logged_out',
    'session_expired',
    'login_required',
    'registered'
];

$notice = is_string($reason)
    && in_array($reason, $allowedReasons, true)
        ? sl($reason)
        : '';

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta name="robots" content="noindex, nofollow">

    <title><?= e(sl('sign_in')) ?> | FCNFLS</title>

    <script>
        try {
            const savedTheme =
                localStorage.getItem('theme');

            const prefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            document.documentElement.classList.toggle(
                'dark',
                savedTheme
                    ? savedTheme === 'dark'
                    : prefersDark
            );
        } catch (error) {}
    </script>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= e($baseUrl . 'assets/css/student-login.css') ?>"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="<?= e($baseUrl . 'assets/js/student-login.js') ?>"
        defer
    ></script>

</head>

<body>

    <!-- HEADER -->

    <header class="student-login-header">

        <a
            href="<?= e($baseUrl . 'index.php') ?>"
            class="student-brand"
        >

            <img
                src="<?= e($baseUrl . 'assets/images/branding/ftmk-original.png') ?>"
                class="student-logo logo-light"
                alt="FTMK"
            >

            <img
                src="<?= e($baseUrl . 'assets/images/branding/ftmk-white.png') ?>"
                class="student-logo logo-dark"
                alt="FTMK"
            >

            <div class="student-brand-text">

                <strong>FCNFLS</strong>

                <span>FTMK CAMPUS NAVIGATION</span>

            </div>

        </a>

        <div class="student-header-actions">

            <div class="student-language">

                <a
                    href="<?= e(languageUrl('en')) ?>"
                    class="<?= $language === 'en'
                        ? 'active' : '' ?>"
                >
                    EN
                </a>

                <a
                    href="<?= e(languageUrl('ms')) ?>"
                    class="<?= $language === 'ms'
                        ? 'active' : '' ?>"
                >
                    BM
                </a>

            </div>

            <button
                type="button"
                id="student-theme-toggle"
                class="student-icon-button"
                aria-label="<?= $language === 'ms'
                    ? 'Tukar tema' : 'Toggle theme' ?>"
            >

                <i
                    data-lucide="moon"
                    class="theme-light"
                ></i>

                <i
                    data-lucide="sun"
                    class="theme-dark"
                ></i>

            </button>

        </div>

    </header>

    <!-- MAIN CONTENT -->

    <main class="student-login-main">

        <div class="student-login-container">

            <!-- LEFT PANEL -->

            <section class="student-hero">

                <div class="student-hero-pattern"></div>

                <div class="student-hero-content">

                    <div class="student-hero-icon">
                        <i data-lucide="map-pinned"></i>
                    </div>

                    <span class="student-hero-eyebrow">
                        FTMK · UTEM
                    </span>

                    <h1>
                        <?= e(sl('hero_title')) ?>
                    </h1>

                    <p>
                        <?= e(sl('hero_description')) ?>
                    </p>

                    <div class="student-feature-list">

                        <div class="student-feature">

                            <div class="student-feature-icon">
                                <i data-lucide="building-2"></i>
                            </div>

                            <span>
                                <?= e(sl('discover')) ?>
                            </span>

                        </div>

                        <div class="student-feature">

                            <div class="student-feature-icon">
                                <i data-lucide="map"></i>
                            </div>

                            <span>
                                <?= e(sl('map')) ?>
                            </span>

                        </div>

                        <div class="student-feature">

                            <div class="student-feature-icon">
                                <i data-lucide="navigation"></i>
                            </div>

                            <span>
                                <?= e(sl('navigation')) ?>
                            </span>

                        </div>

                    </div>

                </div>

                <div class="student-hero-footer">
                    FTMK Campus Navigation and Facility Locator System
                </div>

            </section>

            <!-- RIGHT PANEL -->

            <section class="student-login-panel">

                <div class="student-form-wrapper">

                    <div class="student-form-heading">

                        <div class="student-form-icon">
                            <i data-lucide="user-round"></i>
                        </div>

                        <span class="student-eyebrow">
                            <?= e(sl('portal')) ?>
                        </span>

                        <h2>
                            <?= e(sl('welcome')) ?>
                        </h2>

                        <p>
                            <?= e(sl('description')) ?>
                        </p>

                    </div>

                    <div
                        id="student-login-feedback"
                        class="student-feedback"
                        role="status"
                        <?= $notice === '' ? 'hidden' : '' ?>
                    >
                        <?= e($notice) ?>
                    </div>

                        <form
                            id="student-login-form"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <!-- USERNAME -->

                            <div class="student-field">

                                <label for="username">
                                    <?= e(sl('username')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="user-round"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="text"
                                        id="username"
                                        name="username"
                                        placeholder="<?= e(sl('username_placeholder')) ?>"
                                        autocomplete="username"
                                        maxlength="100"
                                        required
                                    >

                                </div>

                            </div>

                            <!-- PASSWORD -->

                            <div class="student-field">

                                <label for="password">
                                    <?= e(sl('password')) ?>
                                </label>

                                <div class="student-input-wrapper">

                                    <i
                                        data-lucide="lock-keyhole"
                                        class="student-input-icon"
                                    ></i>

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="<?= e(sl('password_placeholder')) ?>"
                                        autocomplete="current-password"
                                        required
                                    >

                                    <button
                                        type="button"
                                        id="student-password-toggle"
                                        class="student-password-toggle"
                                        aria-label="<?= e(sl('show_password')) ?>"
                                        aria-pressed="false"
                                    >
                                        <i data-lucide="eye"></i>
                                    </button>

                                </div>

                            </div>

                            <!-- SUBMIT -->

                            <button
                                type="submit"
                                id="student-login-submit"
                                class="student-submit"
                            >

                                <span id="student-submit-text">
                                    <?= e(sl('sign_in')) ?>
                                </span>

                                <i
                                    data-lucide="arrow-right"
                                    id="student-submit-icon"
                                ></i>

                                <span
                                    id="student-login-spinner"
                                    class="student-spinner"
                                    hidden
                                ></span>

                            </button>

                        </form>

                        <div class="student-register-link">

                            <?php if ($registrationEnabled): ?>

                                <span>
                                    <?= e(sl('no_account')) ?>
                                </span>

                                <a href="<?= e($baseUrl . 'pages/register.php') ?>">

                                    <?= e(sl('register')) ?>

                                </a>

                            <?php else: ?>

                                <span>
                                    <?= e(sl('registration_unavailable')) ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    <a
                        href="<?= e($baseUrl . 'index.php') ?>"
                        class="student-back-link"
                    >

                        <i data-lucide="arrow-left"></i>

                        <?= e(sl('back')) ?>

                    </a>

                </div>

            </section>

        </div>

    </main>

    <!-- FOOTER -->

    <footer class="student-login-footer">

        <p>
            &copy; <?= date('Y') ?> FCNFLS.
            Universiti Teknikal Malaysia Melaka.
        </p>

    </footer>

    <script
        type="application/json"
        id="student-login-config"
    >
    <?= json_encode([
        'signIn' => sl('sign_in'),
        'signingIn' => sl('signing_in'),
        'showPassword' => sl('show_password'),
        'hidePassword' => sl('hide_password'),
        'serverError' => sl('server_error')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT) ?>
    </script>

</body>

</html>
