
<?php

require_once __DIR__ . '/../config/app.php';

// ==========================================
// AUTHENTICATION STATE
// ==========================================

$navbarUser = null;

if (authSession() !== null) {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../services/AuthService.php';

    $navbarAuthService = new AuthService($pdo);

    $navbarUser = $navbarAuthService->currentUser();
}

$isStudentLoggedIn = $navbarUser
    && $navbarUser['role'] === 'student';

$isAdminLoggedIn = $navbarUser
    && $navbarUser['role'] === 'admin';

$navbarUsername = $navbarUser['username'] ?? '';

$navbarInitial = mb_strtoupper(
    mb_substr($navbarUsername ?: 'S', 0, 1)
);

// ==========================================
// CURRENT PAGE
// ==========================================

$currentPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? 'index.php'
);

// ==========================================
// LANGUAGE URL
// ==========================================

if (!function_exists('fcnflsNavbarLanguageUrl')) {

    function fcnflsNavbarLanguageUrl(
        string $targetLanguage
    ): string {

        $requestUri = $_SERVER['REQUEST_URI']
            ?? '/dashboard/FCNFLS/index.php';

        $path = parse_url(
            $requestUri,
            PHP_URL_PATH
        );

        $queryString = parse_url(
            $requestUri,
            PHP_URL_QUERY
        );

        $params = [];

        if (is_string($queryString)) {

            parse_str($queryString, $params);
        }

        $params['lang'] =
            $targetLanguage === 'ms'
                ? 'ms'
                : 'en';

        $safePath = is_string($path)
            && str_starts_with(
                $path,
                '/dashboard/FCNFLS/'
            )
                ? $path
                : '/dashboard/FCNFLS/index.php';

        return $safePath
            . '?'
            . http_build_query($params);
    }
}

// ==========================================
// NAVIGATION LINKS
// ==========================================

$navLinks = [
    [
        'label' => t('home'),
        'url' => 'index.php',
        'icon' => 'house'
    ],
    [
        'label' => t('facilities'),
        'url' => 'pages/facilities.php',
        'icon' => 'building-2'
    ],
    [
        'label' => t('interactive_map'),
        'url' => 'pages/map.php',
        'icon' => 'map'
    ]
];

// ==========================================
// BILINGUAL LABELS
// ==========================================

$signInLabel = $language === 'ms'
    ? 'Log Masuk'
    : 'Sign In';

$signOutLabel = $language === 'ms'
    ? 'Log Keluar'
    : 'Sign Out';

$studentAccountLabel = $language === 'ms'
    ? 'Akaun Pelajar'
    : 'Student Account';

$adminConsoleLabel = $language === 'ms'
    ? 'Konsol Pentadbir'
    : 'Admin Console';

$logoutConfirmLabel = $language === 'ms'
    ? 'Adakah anda pasti mahu log keluar?'
    : 'Are you sure you want to sign out?';

$menuToggleLabel = $language === 'ms'
    ? 'Buka atau tutup menu navigasi'
    : 'Toggle navigation menu';

$mainNavLabel = $language === 'ms'
    ? 'Navigasi utama'
    : 'Main navigation';

$languageSwitchLabel = $language === 'ms'
    ? 'Pilih bahasa'
    : 'Choose language';

$languageLabel = $language === 'ms'
    ? 'Bahasa'
    : 'Language';

$appearanceLabel = $language === 'ms'
    ? 'Penampilan'
    : 'Appearance';

$lightModeLabel = $language === 'ms'
    ? 'Tukar ke mod cerah'
    : 'Switch to light mode';

$darkModeLabel = $language === 'ms'
    ? 'Tukar ke mod gelap'
    : 'Switch to dark mode';

$enUrl = fcnflsNavbarLanguageUrl('en');

$msUrl = fcnflsNavbarLanguageUrl('ms');

?>

<style>

    .navbar-account {
        position: relative;
    }

    .navbar-account summary {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 5px 11px 5px 5px;
        border: 1px solid #E5E5E7;
        border-radius: 999px;
        background: #FFFFFF;
        color: #171717;
        cursor: pointer;
        list-style: none;
    }

    .navbar-account summary::-webkit-details-marker {
        display: none;
    }

    .dark .navbar-account summary {
        background: #242424;
        border-color: #383838;
        color: #FFFFFF;
    }

    .navbar-account-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #FAB61A;
        color: #171717;
        font-size: 12px;
        font-weight: 800;
    }

    .navbar-account-name {
        max-width: 95px;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        font-size: 12px;
        font-weight: 600;
    }

    .navbar-account-menu {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        z-index: 60;
        width: 230px;
        padding: 8px;
        border: 1px solid #E5E5E7;
        border-radius: 16px;
        background: #FFFFFF;
        color: #171717;
        box-shadow: 0 12px 35px rgba(0, 0, 0, .10);
    }

    .dark .navbar-account-menu {
        background: #1D1D1D;
        border-color: #383838;
        color: #FFFFFF;
    }

    .navbar-account-heading {
        padding: 12px;
        margin-bottom: 5px;
        border-bottom: 1px solid #E5E5E7;
    }

    .dark .navbar-account-heading {
        border-color: #383838;
    }

    .navbar-account-heading strong {
        display: block;
        overflow-wrap: anywhere;
        font-size: 13px;
        font-weight: 700;
    }

    .navbar-account-heading span {
        display: block;
        margin-top: 4px;
        color: #737373;
        font-size: 11px;
    }

    .dark .navbar-account-heading span {
        color: #A3A3A3;
    }

    .navbar-logout-button {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        padding: 12px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #DC2626;
        text-align: left;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .navbar-logout-button:hover {
        background: #FEF2F2;
    }

    .dark .navbar-logout-button {
        color: #FCA5A5;
    }

    .dark .navbar-logout-button:hover {
        background: rgba(239, 68, 68, .12);
    }

    .navbar-mobile-account {
        padding: 14px;
        margin-bottom: 10px;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
    }

    .dark .navbar-mobile-account {
        border-color: #383838;
    }

    .navbar-mobile-account-info {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }

</style>

<header
    id="site-header"
    class="fixed inset-x-0 top-0 z-50 border-b border-black/5 bg-white/85 backdrop-blur-xl transition-shadow duration-300"
>

    <nav
        class="mx-auto flex h-[76px] max-w-7xl items-center justify-between gap-3 px-5 sm:px-8 lg:px-12"
        aria-label="<?= e($mainNavLabel) ?>"
    >

        <!-- BRAND -->

        <a
            href="<?= e($baseUrl) ?>index.php"
            class="flex min-w-0 items-center gap-3"
        >

            <span class="relative inline-flex h-10 w-[80px] shrink-0 items-center sm:h-11">

                <img
                    src="<?= e($baseUrl) ?>assets/images/branding/ftmk-original.png"
                    alt="FTMK Logo"
                    class="block h-full w-full object-contain dark:hidden"
                >

                <img
                    src="<?= e($baseUrl) ?>assets/images/branding/ftmk-white.png"
                    alt="FTMK Logo"
                    class="hidden h-full w-full object-contain dark:block"
                >

            </span>

            <div class="min-w-0 border-l border-gray-200 pl-3">

                <span class="block text-[16px] font-bold leading-tight tracking-tight text-ftmk-black">
                    FCNFLS
                </span>

                <span class="block max-w-[155px] truncate text-[9px] font-medium tracking-[0.07em] text-ftmk-grey sm:max-w-none">
                    FTMK CAMPUS NAVIGATION
                </span>

            </div>

        </a>

        <!-- DESKTOP NAVIGATION -->

        <div class="hidden items-center gap-6 md:flex lg:gap-9">

            <?php foreach ($navLinks as $link): ?>

                <?php
                $isActive =
                    basename($link['url']) === $currentPage;
                ?>

                <a
                    href="<?= e($baseUrl . $link['url']) ?>"
                    class="relative py-2 text-[13px] font-medium transition-colors duration-200
                    <?= $isActive
                        ? 'text-ftmk-black'
                        : 'text-ftmk-grey hover:text-ftmk-black' ?>"
                >

                    <?= e($link['label']) ?>

                    <?php if ($isActive): ?>

                        <span class="absolute inset-x-0 -bottom-1 h-[3px] rounded-full bg-ftmk-yellow"></span>

                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- DESKTOP ACTIONS -->

        <div class="hidden shrink-0 items-center gap-2 md:flex lg:gap-3">

            <!-- LANGUAGE SWITCH -->

            <div
                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                role="group"
                aria-label="<?= e($languageSwitchLabel) ?>"
            >

                <a
                    href="<?= e($enUrl) ?>"
                    lang="en"
                    hreflang="en"
                    aria-label="Switch to English"
                    <?= $language === 'en'
                        ? 'aria-current="true"' : '' ?>
                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?= $language === 'en'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                >
                    EN
                </a>

                <a
                    href="<?= e($msUrl) ?>"
                    lang="ms"
                    hreflang="ms"
                    aria-label="Tukar ke Bahasa Melayu"
                    <?= $language === 'ms'
                        ? 'aria-current="true"' : '' ?>
                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?= $language === 'ms'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                >
                    BM
                </a>

            </div>

            <!-- THEME TOGGLE -->

            <button
                type="button"
                class="theme-toggle"
                data-theme-toggle
                data-light-label="<?= e($lightModeLabel) ?>"
                data-dark-label="<?= e($darkModeLabel) ?>"
                aria-pressed="false"
                aria-label="<?= e($appearanceLabel) ?>"
            >

                <i
                    data-lucide="moon"
                    class="theme-icon-moon h-4 w-4"
                    aria-hidden="true"
                ></i>

                <i
                    data-lucide="sun"
                    class="theme-icon-sun h-4 w-4"
                    aria-hidden="true"
                ></i>

            </button>

            <!-- AUTHENTICATION ACTIONS -->

            <?php if ($isStudentLoggedIn): ?>

                <details
                    class="navbar-account"
                    id="navbar-account-dropdown"
                >

                    <summary>

                        <span class="navbar-account-avatar">
                            <?= e($navbarInitial) ?>
                        </span>

                        <span class="navbar-account-name">
                            <?= e($navbarUsername) ?>
                        </span>

                        <i
                            data-lucide="chevron-down"
                            class="h-4 w-4"
                        ></i>

                    </summary>

                    <div class="navbar-account-menu">

                        <div class="navbar-account-heading">

                            <strong>
                                <?= e($navbarUsername) ?>
                            </strong>

                            <span>
                                <?= e($studentAccountLabel) ?>
                            </span>

                        </div>

                        <form
                            method="POST"
                            action="<?= e($baseUrl . 'pages/logout.php') ?>"
                            data-student-logout
                            data-confirm="<?= e($logoutConfirmLabel) ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <button
                                type="submit"
                                class="navbar-logout-button"
                            >

                                <i
                                    data-lucide="log-out"
                                    class="h-4 w-4"
                                ></i>

                                <?= e($signOutLabel) ?>

                            </button>

                        </form>

                    </div>

                </details>

            <?php elseif ($isAdminLoggedIn): ?>

                <a
                    href="<?= e($baseUrl . 'admin/index.php') ?>"
                    class="inline-flex items-center gap-2 rounded-full bg-ftmk-yellow px-4 py-2.5 text-[13px] font-semibold text-black"
                >

                    <i
                        data-lucide="shield-check"
                        class="h-4 w-4"
                    ></i>

                    <?= e($adminConsoleLabel) ?>

                </a>

            <?php else: ?>

                <a
                    href="<?= e($baseUrl . 'pages/login.php') ?>"
                    class="inline-flex items-center gap-2 rounded-full bg-ftmk-black px-4 py-2.5 text-[13px] font-semibold text-white transition-all duration-200 hover:bg-ftmk-yellow hover:text-ftmk-black lg:px-5"
                >

                    <?= e($signInLabel) ?>

                    <i
                        data-lucide="arrow-up-right"
                        class="h-4 w-4"
                    ></i>

                </a>

            <?php endif; ?>

        </div>

        <!-- MOBILE HAMBURGER -->

        <button
            id="mobile-menu-button"
            type="button"
            aria-label="<?= e($menuToggleLabel) ?>"
            aria-controls="mobile-menu"
            aria-expanded="false"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-ftmk-black transition hover:bg-ftmk-yellow/20 md:hidden"
        >

            <i
                data-lucide="menu"
                class="h-6 w-6"
            ></i>

        </button>

    </nav>

    <!-- MOBILE MENU -->

    <div
        id="mobile-menu"
        class="hidden max-h-[calc(100dvh-76px)] overflow-y-auto border-t border-gray-100 bg-white/95 px-5 py-5 shadow-lg backdrop-blur-xl md:hidden"
    >

        <div class="mx-auto flex max-w-7xl flex-col gap-2">

            <!-- MOBILE NAVIGATION -->

            <?php foreach ($navLinks as $link): ?>

                <?php
                $isActive =
                    basename($link['url']) === $currentPage;
                ?>

                <a
                    href="<?= e($baseUrl . $link['url']) ?>"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition
                    <?= $isActive
                        ? 'bg-ftmk-yellow/15 text-ftmk-black'
                        : 'text-ftmk-grey hover:bg-gray-100 hover:text-ftmk-black' ?>"
                >

                    <i
                        data-lucide="<?= e($link['icon']) ?>"
                        class="h-5 w-5"
                    ></i>

                    <?= e($link['label']) ?>

                </a>

            <?php endforeach; ?>

            <!-- MOBILE PREFERENCES -->

            <div class="mt-3 space-y-5 border-t border-gray-100 pt-5">

                <!-- LANGUAGE -->

                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="languages"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">
                            <?= e($languageLabel) ?>
                        </span>

                    </div>

                    <div
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                        role="group"
                        aria-label="<?= e($languageSwitchLabel) ?>"
                    >

                        <a
                            href="<?= e($enUrl) ?>"
                            lang="en"
                            hreflang="en"
                            aria-label="Switch to English"
                            <?= $language === 'en'
                                ? 'aria-current="true"' : '' ?>
                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?= $language === 'en'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                        >
                            EN
                        </a>

                        <a
                            href="<?= e($msUrl) ?>"
                            lang="ms"
                            hreflang="ms"
                            aria-label="Tukar ke Bahasa Melayu"
                            <?= $language === 'ms'
                                ? 'aria-current="true"' : '' ?>
                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?= $language === 'ms'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black' ?>"
                        >
                            BM
                        </a>

                    </div>

                </div>

                <!-- APPEARANCE -->

                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="sun-moon"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">
                            <?= e($appearanceLabel) ?>
                        </span>

                    </div>

                    <button
                        type="button"
                        class="theme-toggle"
                        data-theme-toggle
                        data-light-label="<?= e($lightModeLabel) ?>"
                        data-dark-label="<?= e($darkModeLabel) ?>"
                        aria-pressed="false"
                        aria-label="<?= e($appearanceLabel) ?>"
                    >

                        <i
                            data-lucide="moon"
                            class="theme-icon-moon h-4 w-4"
                            aria-hidden="true"
                        ></i>

                        <i
                            data-lucide="sun"
                            class="theme-icon-sun h-4 w-4"
                            aria-hidden="true"
                        ></i>

                    </button>

                </div>

            </div>

            <!-- MOBILE AUTHENTICATION -->

            <div class="mt-4 border-t border-gray-100 pt-5">

                <?php if ($isStudentLoggedIn): ?>

                    <div class="navbar-mobile-account">

                        <div class="navbar-mobile-account-info">

                            <span class="navbar-account-avatar">
                                <?= e($navbarInitial) ?>
                            </span>

                            <div class="min-w-0">

                                <strong class="block truncate text-sm text-ftmk-black">
                                    <?= e($navbarUsername) ?>
                                </strong>

                                <span class="block text-xs text-ftmk-grey">
                                    <?= e($studentAccountLabel) ?>
                                </span>

                            </div>

                        </div>

                        <form
                            method="POST"
                            action="<?= e($baseUrl . 'pages/logout.php') ?>"
                            data-student-logout
                            data-confirm="<?= e($logoutConfirmLabel) ?>"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(authCsrfToken()) ?>"
                            >

                            <button
                                type="submit"
                                class="navbar-logout-button"
                            >

                                <i
                                    data-lucide="log-out"
                                    class="h-5 w-5"
                                ></i>

                                <?= e($signOutLabel) ?>

                            </button>

                        </form>

                    </div>

                <?php elseif ($isAdminLoggedIn): ?>

                    <a
                        href="<?= e($baseUrl . 'admin/index.php') ?>"
                        class="flex items-center justify-center gap-2 rounded-full bg-ftmk-yellow px-5 py-3 text-sm font-semibold text-black"
                    >

                        <i
                            data-lucide="shield-check"
                            class="h-5 w-5"
                        ></i>

                        <?= e($adminConsoleLabel) ?>

                    </a>

                <?php else: ?>

                    <a
                        href="<?= e($baseUrl . 'pages/login.php') ?>"
                        class="flex items-center justify-center gap-2 rounded-full bg-ftmk-black px-5 py-3 text-sm font-semibold text-white transition hover:bg-ftmk-yellow hover:text-ftmk-black"
                    >

                        <?= e($signInLabel) ?>

                        <i
                            data-lucide="arrow-up-right"
                            class="h-4 w-4"
                        ></i>

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</header>

<script>

    document.addEventListener(
        "DOMContentLoaded",
        () => {

            const accountDropdown =
                document.getElementById(
                    "navbar-account-dropdown"
                );

            // Close dropdown when clicking outside.

            document.addEventListener(
                "click",
                event => {

                    if (
                        accountDropdown
                        && !accountDropdown.contains(
                            event.target
                        )
                    ) {

                        accountDropdown.open = false;

                    }

                }
            );

            // Close dropdown with Escape.

            document.addEventListener(
                "keydown",
                event => {

                    if (
                        event.key === "Escape"
                        && accountDropdown?.open
                    ) {

                        accountDropdown.open = false;

                        accountDropdown
                            .querySelector("summary")
                            ?.focus();

                    }

                }
            );

            // Student logout confirmation.

            document.querySelectorAll(
                "[data-student-logout]"
            ).forEach(form => {

                form.addEventListener(
                    "submit",
                    event => {

                        if (
                            !window.confirm(
                                form.dataset.confirm
                            )
                        ) {

                            event.preventDefault();

                        }

                    }
                );

            });

        }
    );

</script>
