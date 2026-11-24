
<?php
require_once __DIR__ . '/../config/app.php';

// Current page
$currentPage = basename(
    $_SERVER['SCRIPT_NAME'] ?? 'index.php'
);

// Preserve current URL parameters when switching language.
if (!function_exists('fcnflsNavbarLanguageUrl')) {
    function fcnflsNavbarLanguageUrl(
        string $targetLanguage
    ): string {
        $requestUri = $_SERVER['REQUEST_URI']
            ?? '/dashboard/FCNFLS/index.php';

        $path = parse_url($requestUri, PHP_URL_PATH);
        $queryString = parse_url(
            $requestUri,
            PHP_URL_QUERY
        );

        $params = [];

        if (is_string($queryString)) {
            parse_str($queryString, $params);
        }

        $params['lang'] =
            $targetLanguage === 'ms' ? 'ms' : 'en';

        $safePath = is_string($path)
            && str_starts_with(
                $path,
                '/dashboard/FCNFLS/'
            )
                ? $path
                : '/dashboard/FCNFLS/index.php';

        return $safePath . '?'
            . http_build_query($params);
    }
}

// Navigation links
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

// Bilingual labels
$signInLabel = $language === 'ms'
    ? 'Log Masuk'
    : 'Sign In';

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

<header
    id="site-header"
    class="fixed inset-x-0 top-0 z-50 border-b border-black/5 bg-white/85 backdrop-blur-xl transition-shadow duration-300"
>

    <nav
        class="mx-auto flex h-[76px] max-w-7xl items-center justify-between gap-3 px-5 sm:px-8 lg:px-12"
        aria-label="<?php echo e($mainNavLabel); ?>"
    >

        <!-- BRAND -->
        <a
            href="<?php echo e($baseUrl); ?>index.php"
            class="flex min-w-0 items-center gap-3"
        >

            <!-- FTMK Logo - Automatic Light/Dark Mode -->

            <span class="relative inline-flex h-10 w-[80px] shrink-0 items-center sm:h-11">

                <!-- Light Mode Logo -->
                <img
                    src="<?php echo e($baseUrl); ?>assets/images/branding/ftmk-original.png"
                    alt="FTMK Logo"
                    class="block h-full w-full object-contain dark:hidden"
                >

                <!-- Dark Mode Logo -->
                <img
                    src="<?php echo e($baseUrl); ?>assets/images/branding/ftmk-white.png"
                    alt="FTMK Logo"
                    class="hidden h-full w-full object-contain dark:block"
                >

            </span>

            <div class="min-w-0 border-l border-gray-200 pl-3">

                <span
                    class="block text-[16px] font-bold leading-tight tracking-tight text-ftmk-black"
                >
                    FCNFLS
                </span>

                <span
                    class="block max-w-[155px] truncate text-[9px] font-medium tracking-[0.07em] text-ftmk-grey sm:max-w-none"
                >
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
                    href="<?php echo e($baseUrl . $link['url']); ?>"
                    class="relative py-2 text-[13px] font-medium transition-colors duration-200
                    <?php echo $isActive
                        ? 'text-ftmk-black'
                        : 'text-ftmk-grey hover:text-ftmk-black'; ?>"
                >

                    <?php echo e($link['label']); ?>

                    <?php if ($isActive): ?>
                        <span
                            class="absolute inset-x-0 -bottom-1 h-[3px] rounded-full bg-ftmk-yellow"
                        ></span>
                    <?php endif; ?>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- DESKTOP ACTIONS -->
        <div class="hidden shrink-0 items-center gap-2 md:flex lg:gap-3">

            <!-- Desktop Language Switch -->
            <div
                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                role="group"
                aria-label="<?php echo e($languageSwitchLabel); ?>"
            >

                <a
                    href="<?php echo e($enUrl); ?>"
                    lang="en"
                    hreflang="en"
                    aria-label="Switch to English"
                    <?php echo $language === 'en'
                        ? 'aria-current="true"'
                        : ''; ?>
                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?php echo $language === 'en'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black'; ?>"
                >
                    EN
                </a>

                <a
                    href="<?php echo e($msUrl); ?>"
                    lang="ms"
                    hreflang="ms"
                    aria-label="Tukar ke Bahasa Melayu"
                    <?php echo $language === 'ms'
                        ? 'aria-current="true"'
                        : ''; ?>
                    class="inline-flex min-h-8 min-w-9 items-center justify-center rounded-full px-2 text-[11px] font-bold transition-all duration-200
                    <?php echo $language === 'ms'
                        ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                        : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black'; ?>"
                >
                    BM
                </a>

            </div>

            <!-- Desktop Theme Toggle -->
            <button
                type="button"
                class="theme-toggle"
                data-theme-toggle
                data-light-label="<?php echo e($lightModeLabel); ?>"
                data-dark-label="<?php echo e($darkModeLabel); ?>"
                aria-pressed="false"
                aria-label="<?php echo e($appearanceLabel); ?>"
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

            <!-- Desktop Sign In -->
            <a
                href="<?php echo e($baseUrl); ?>pages/login.php"
                class="inline-flex items-center gap-2 rounded-full bg-ftmk-black px-4 py-2.5 text-[13px] font-semibold text-white transition-all duration-200 hover:bg-ftmk-yellow hover:text-ftmk-black lg:px-5"
            >

                <?php echo e($signInLabel); ?>

                <i
                    data-lucide="arrow-up-right"
                    class="h-4 w-4"
                ></i>

            </a>

        </div>

        <!-- MOBILE HAMBURGER ONLY -->
        <button
            id="mobile-menu-button"
            type="button"
            aria-label="<?php echo e($menuToggleLabel); ?>"
            aria-controls="mobile-menu"
            aria-expanded="false"
            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-ftmk-black transition hover:bg-ftmk-yellow/20 md:hidden"
        >
            <i data-lucide="menu" class="h-6 w-6"></i>
        </button>

    </nav>

    <!-- MOBILE MENU -->
    <div
        id="mobile-menu"
        class="hidden max-h-[calc(100dvh-76px)] overflow-y-auto border-t border-gray-100 bg-white/95 px-5 py-5 shadow-lg backdrop-blur-xl md:hidden"
    >

        <div class="mx-auto flex max-w-7xl flex-col gap-2">

            <!-- Mobile Navigation Links -->
            <?php foreach ($navLinks as $link): ?>

                <?php
                $isActive =
                    basename($link['url']) === $currentPage;
                ?>

                <a
                    href="<?php echo e($baseUrl . $link['url']); ?>"
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition
                    <?php echo $isActive
                        ? 'bg-ftmk-yellow/15 text-ftmk-black'
                        : 'text-ftmk-grey hover:bg-gray-100 hover:text-ftmk-black'; ?>"
                >

                    <i
                        data-lucide="<?php echo e($link['icon']); ?>"
                        class="h-5 w-5"
                    ></i>

                    <?php echo e($link['label']); ?>

                </a>

            <?php endforeach; ?>

            <!-- MOBILE PREFERENCES -->
            <div class="mt-3 space-y-5 border-t border-gray-100 pt-5">

                <!-- Language -->
                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="languages"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">
                            <?php echo e($languageLabel); ?>
                        </span>

                    </div>

                    <div
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border border-black/10 bg-[#f5f5f7] p-1"
                        role="group"
                        aria-label="<?php echo e($languageSwitchLabel); ?>"
                    >

                        <a
                            href="<?php echo e($enUrl); ?>"
                            lang="en"
                            hreflang="en"
                            aria-label="Switch to English"
                            <?php echo $language === 'en'
                                ? 'aria-current="true"'
                                : ''; ?>
                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?php echo $language === 'en'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black'; ?>"
                        >
                            EN
                        </a>

                        <a
                            href="<?php echo e($msUrl); ?>"
                            lang="ms"
                            hreflang="ms"
                            aria-label="Tukar ke Bahasa Melayu"
                            <?php echo $language === 'ms'
                                ? 'aria-current="true"'
                                : ''; ?>
                            class="inline-flex h-9 min-w-10 items-center justify-center rounded-full px-3 text-xs font-bold transition
                            <?php echo $language === 'ms'
                                ? 'bg-ftmk-yellow text-ftmk-black shadow-sm'
                                : 'text-ftmk-grey hover:bg-white hover:text-ftmk-black'; ?>"
                        >
                            BM
                        </a>

                    </div>

                </div>

                <!-- Appearance -->
                <div class="flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3">

                        <i
                            data-lucide="sun-moon"
                            class="h-5 w-5 shrink-0 text-ftmk-grey"
                        ></i>

                        <span class="text-sm font-medium text-ftmk-black">
                            <?php echo e($appearanceLabel); ?>
                        </span>

                    </div>

                    <button
                        type="button"
                        class="theme-toggle"
                        data-theme-toggle
                        data-light-label="<?php echo e($lightModeLabel); ?>"
                        data-dark-label="<?php echo e($darkModeLabel); ?>"
                        aria-pressed="false"
                        aria-label="<?php echo e($appearanceLabel); ?>"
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

            <!-- MOBILE SIGN IN -->
            <div class="mt-4 border-t border-gray-100 pt-5">

                <a
                    href="<?php echo e($baseUrl); ?>pages/login.php"
                    class="flex items-center justify-center gap-2 rounded-full bg-ftmk-black px-5 py-3 text-sm font-semibold text-white transition hover:bg-ftmk-yellow hover:text-ftmk-black"
                >

                    <?php echo e($signInLabel); ?>

                    <i
                        data-lucide="arrow-up-right"
                        class="h-4 w-4"
                    ></i>

                </a>

            </div>

        </div>

    </div>

</header>
