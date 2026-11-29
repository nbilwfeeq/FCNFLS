
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/AuthService.php';

header('Cache-Control: no-store');

$authService = new AuthService($pdo);

$loginTranslations = [

    'console' => [
        'FCNFLS Admin Console',
        'Konsol Pentadbir FCNFLS'
    ],

    'welcome' => [
        'Welcome back.',
        'Selamat kembali.'
    ],

    'description' => [
        'Sign in to manage your campus navigation system.',
        'Log masuk untuk mengurus sistem navigasi kampus anda.'
    ],

    'username' => [
        'Username',
        'Nama Pengguna'
    ],

    'username_placeholder' => [
        'Enter your username',
        'Masukkan nama pengguna'
    ],

    'password' => [
        'Password',
        'Kata Laluan'
    ],

    'password_placeholder' => [
        'Enter your password',
        'Masukkan kata laluan'
    ],

    'sign_in' => [
        'Sign In to Console',
        'Log Masuk ke Konsol'
    ],

    'signing_in' => [
        'Signing in...',
        'Sedang log masuk...'
    ],

    'restricted' => [
        'Authorized personnel only',
        'Untuk kakitangan yang dibenarkan sahaja'
    ],

    'back' => [
        'Back to FCNFLS website',
        'Kembali ke laman web FCNFLS'
    ],

    'invalid_credentials' => [
        'Invalid credentials or account unavailable.',
        'Maklumat log masuk tidak sah atau akaun tidak tersedia.'
    ],

    'too_many_attempts' => [
        'Too many failed attempts. Please try again later.',
        'Terlalu banyak percubaan gagal. Sila cuba lagi kemudian.'
    ],

    'session_expired' => [
        'Your session has expired. Please sign in again.',
        'Sesi anda telah tamat. Sila log masuk semula.'
    ],

    'login_required' => [
        'Please sign in to access the administrator console.',
        'Sila log masuk untuk mengakses konsol pentadbir.'
    ],

    'logged_out' => [
        'You have been signed out successfully.',
        'Anda telah berjaya log keluar.'
    ],

    'login_success' => [
        'Signed in successfully. Redirecting...',
        'Berjaya log masuk. Mengalihkan halaman...'
    ],

    'csrf_error' => [
        'Invalid security token. Refresh the page and try again.',
        'Token keselamatan tidak sah. Muat semula halaman dan cuba lagi.'
    ],

    'server_error' => [
        'Unable to sign in. Please try again.',
        'Log masuk gagal. Sila cuba lagi.'
    ],

    'show_password' => [
        'Show password',
        'Papar kata laluan'
    ],

    'hide_password' => [
        'Hide password',
        'Sembunyikan kata laluan'
    ]
];

function alog(string $key): string
{
    global $loginTranslations, $language;

    return $loginTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

function loginJson(
    array $data,
    int $status = 200
): void {

    http_response_code($status);

    header(
        'Content-Type: application/json; charset=utf-8'
    );

    echo json_encode(
        $data,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// ALREADY AUTHENTICATED
// ==========================================

$currentUser = $authService->currentUser();

if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && $currentUser
    && $currentUser['role'] === 'admin'
) {

    header(
        'Location: ' . $baseUrl . 'admin/index.php'
    );

    exit;
}

// ==========================================
// LOGIN REQUEST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {

        loginJson([
            'success' => false,
            'message' => alog('csrf_error')
        ], 403);
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (
        !is_string($username)
        || !is_string($password)
    ) {

        loginJson([
            'success' => false,
            'message' => alog('invalid_credentials')
        ], 422);
    }

    try {

        $result = $authService->login(
            $username,
            $password,
            'admin'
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

            loginJson([
                'success' => false,
                'message' => alog($result['code']),
                'retry_after' =>
                    $result['retry_after'] ?? 0
            ], $locked ? 429 : 401);
        }

        loginJson([
            'success' => true,
            'message' => alog('login_success'),
            'redirect' => $baseUrl . 'admin/index.php'
        ]);

    } catch (Throwable $exception) {

        error_log(
            'FCNFLS login failed: '
            . $exception->getMessage()
        );

        loginJson([
            'success' => false,
            'message' => alog('server_error')
        ], 500);
    }
}

// ==========================================
// PAGE NOTIFICATION
// ==========================================

$notice = $_GET['reason'] ?? '';

$allowedNotices = [
    'session_expired',
    'login_required',
    'logged_out'
];

$noticeMessage = is_string($notice)
    && in_array($notice, $allowedNotices, true)
        ? alog($notice)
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

    <title>Sign In | FCNFLS Admin</title>

    <!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <link rel="apple-touch-icon"
        href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">

    <script>
        try {

            const savedTheme =
                localStorage.getItem('fcnfls-admin-theme')
                || localStorage.getItem('theme');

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
        href="<?= e($baseUrl . 'assets/css/admin-login.css') ?>"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

</head>

<body>

    <header class="login-header">

        <a
            class="login-brand"
            href="<?= e($baseUrl) ?>"
        >

            <div class="login-brand-icon">
                <i data-lucide="map-pinned"></i>
            </div>

            <span>FCNFLS</span>

        </a>

        <div class="login-header-actions">

            <div class="login-language">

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
                id="login-theme-toggle"
                class="login-icon-button"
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

    <main class="login-main">

        <div class="login-wrapper">

            <section class="login-card">

                <div class="login-heading">

                    <div class="login-shield">
                        <i data-lucide="shield-check"></i>
                    </div>

                    <p class="login-eyebrow">
                        <?= e(alog('console')) ?>
                    </p>

                    <h1>
                        <?= e(alog('welcome')) ?>
                    </h1>

                    <p class="login-description">
                        <?= e(alog('description')) ?>
                    </p>

                </div>

                <div
                    id="login-feedback"
                    class="login-feedback"
                    role="status"
                    <?= $noticeMessage === ''
                        ? 'hidden' : '' ?>
                >
                    <?= e($noticeMessage) ?>
                </div>

                <form
                    id="admin-login-form"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(authCsrfToken()) ?>"
                    >

                    <div class="login-field">

                        <label for="username">
                            <?= e(alog('username')) ?>
                        </label>

                        <div class="login-input-wrapper">

                            <i
                                data-lucide="user-round"
                                class="login-input-icon"
                            ></i>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                placeholder="<?= e(
                                    alog('username_placeholder')
                                ) ?>"
                                autocomplete="username"
                                maxlength="100"
                                required
                            >

                        </div>

                    </div>

                    <div class="login-field">

                        <label for="password">
                            <?= e(alog('password')) ?>
                        </label>

                        <div class="login-input-wrapper">

                            <i
                                data-lucide="lock-keyhole"
                                class="login-input-icon"
                            ></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="<?= e(
                                    alog('password_placeholder')
                                ) ?>"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                id="password-toggle"
                                class="login-password-toggle"
                                aria-label="<?= e(
                                    alog('show_password')
                                ) ?>"
                                aria-pressed="false"
                            >
                                <i data-lucide="eye"></i>
                            </button>

                        </div>

                    </div>

                    <button
                        type="submit"
                        id="login-submit"
                        class="login-submit"
                    >

                        <span id="login-submit-text">
                            <?= e(alog('sign_in')) ?>
                        </span>

                        <i
                            data-lucide="arrow-right"
                            id="login-submit-icon"
                        ></i>

                        <span
                            class="login-spinner"
                            id="login-spinner"
                            hidden
                        ></span>

                    </button>

                </form>

                <div class="login-security-note">

                    <i data-lucide="shield-check"></i>

                    <span>
                        <?= e(alog('restricted')) ?>
                    </span>

                </div>

            </section>

            <a
                class="login-back"
                href="<?= e($baseUrl) ?>"
            >

                <i data-lucide="arrow-left"></i>

                <?= e(alog('back')) ?>

            </a>

        </div>

    </main>

    <footer class="login-footer">

        <p>
            &copy; <?= date('Y') ?> FCNFLS
        </p>

        <p>
            FTMK · Universiti Teknikal Malaysia Melaka
        </p>

    </footer>

    <script
        type="application/json"
        id="login-config"
    >
    <?= json_encode([
        'signIn' => alog('sign_in'),
        'signingIn' => alog('signing_in'),
        'serverError' => alog('server_error'),
        'showPassword' => alog('show_password'),
        'hidePassword' => alog('hide_password')
    ], JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT) ?>
    </script>

    <script>

        document.addEventListener(
            "DOMContentLoaded",
            () => {

                const get = id =>
                    document.getElementById(id);

                const config = JSON.parse(
                    get("login-config").textContent
                );

                const form = get("admin-login-form");

                const password = get("password");

                const passwordToggle =
                    get("password-toggle");

                const feedback = get("login-feedback");

                const submit = get("login-submit");

                let busy = false;

                const refreshIcons = () => {

                    window.lucide?.createIcons();

                };

                refreshIcons();

                // Theme toggle

                get("login-theme-toggle")
                    .addEventListener("click", () => {

                        const dark =
                            document.documentElement
                                .classList.toggle("dark");

                        try {

                            localStorage.setItem(
                                "fcnfls-admin-theme",
                                dark ? "dark" : "light"
                            );

                        } catch (error) {}

                    });

                // Password visibility

                passwordToggle.addEventListener(
                    "click",
                    () => {

                        const visible =
                            password.type === "password";

                        password.type = visible
                            ? "text"
                            : "password";

                        passwordToggle.setAttribute(
                            "aria-pressed",
                            String(visible)
                        );

                        passwordToggle.setAttribute(
                            "aria-label",
                            visible
                                ? config.hidePassword
                                : config.showPassword
                        );

                        const icon =
                            document.createElement("i");

                        icon.setAttribute(
                            "data-lucide",
                            visible ? "eye-off" : "eye"
                        );

                        passwordToggle.replaceChildren(
                            icon
                        );

                        refreshIcons();

                    }
                );

                // Feedback

                const showFeedback = (
                    message,
                    type
                ) => {

                    feedback.textContent = message;

                    feedback.dataset.type = type;

                    feedback.hidden = false;

                    feedback.setAttribute(
                        "role",
                        type === "error"
                            ? "alert"
                            : "status"
                    );

                };

                // Loading state

                const setLoading = loading => {

                    busy = loading;

                    submit.disabled = loading;

                    get("username").readOnly = loading;

                    password.readOnly = loading;

                    passwordToggle.disabled = loading;

                    get("login-submit-text")
                        .textContent = loading
                            ? config.signingIn
                            : config.signIn;

                    get("login-submit-icon")
                        .hidden = loading;

                    get("login-spinner")
                        .hidden = !loading;

                };

                // AJAX login

                form.addEventListener(
                    "submit",
                    async event => {

                        event.preventDefault();

                        if (
                            busy
                            || !form.reportValidity()
                        ) {
                            return;
                        }

                        const formData =
                            new FormData(form);

                        feedback.hidden = true;

                        setLoading(true);

                        let redirecting = false;

                        try {

                            const response = await fetch(
                                window.location.pathname
                                    + window.location.search,
                                {
                                    method: "POST",

                                    credentials:
                                        "same-origin",

                                    cache: "no-store",

                                    headers: {
                                        "Accept":
                                            "application/json"
                                    },

                                    body: formData
                                }
                            );

                            const data =
                                await response.json();

                            if (
                                !response.ok
                                || !data.success
                            ) {

                                throw new Error(
                                    data.message
                                    || config.serverError
                                );
                            }

                            showFeedback(
                                data.message,
                                "success"
                            );

                            password.value = "";

                            redirecting = true;

                            window.location.replace(
                                data.redirect
                            );

                        } catch (error) {

                            showFeedback(
                                error.message
                                || config.serverError,
                                "error"
                            );

                            password.value = "";

                        } finally {

                            if (!redirecting) {

                                setLoading(false);

                                password.focus();
                            }
                        }

                    }
                );

            }
        );

    </script>

</body>

</html>
