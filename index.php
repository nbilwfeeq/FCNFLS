
<?php
require_once __DIR__ . '/config/app.php';

$page = 'FCNFLS | FTMK Campus Navigation';

$steps = [
    [
        'number' => '01',
        'icon' => 'search',
        'title' => t('step_search_title'),
        'description' => t('step_search_description')
    ],
    [
        'number' => '02',
        'icon' => 'map',
        'title' => t('step_explore_title'),
        'description' => t('step_explore_description')
    ],
    [
        'number' => '03',
        'icon' => 'route',
        'title' => t('step_navigate_title'),
        'description' => t('step_navigate_description')
    ]
];
//testing
?>

<!DOCTYPE html>
<html lang="<?php echo e($language); ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?php echo e(t('home_meta_description')); ?>">

    <title><?php echo htmlspecialchars($page); ?></title>

    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/app.css">

    <!-- Homepage theme corrections: scoped to this page, independent of utility build order. -->
    <style>
        html.dark #discover .feature-card {
            background-color: #242424 !important;
            color: #F7F7F7 !important;
        }
        html.dark #discover .feature-card h3 { color: #FFFFFF !important; }
        html.dark #discover .feature-card p:not(.uppercase) { color: #B8B8B8 !important; }
        html.dark #discover .feature-card p.uppercase { color: #FAB61A !important; }
        html.dark #discover .feature-card > div:first-child > div:first-child {
            background-color: #343434 !important;
            color: #FAB61A !important;
        }
        html.dark #discover .feature-card > div:first-child > div:last-child {
            border-color: #555555 !important;
            color: #FFFFFF !important;
        }
        html.dark #discover .feature-card:hover > div:first-child > div:last-child {
            background-color: #FAB61A !important;
            color: #111111 !important;
        }
        html.dark .fcnfls-hero-badge {
            background-color: #303030 !important;
            color: #F7F7F7 !important;
            border-color: rgba(250, 182, 26, .3) !important;
        }
    </style>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Lucide Icons -->
    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer>
    </script>

    <!-- Main JavaScript -->
    <script src="assets/js/app.js" defer></script>

</head>

<body class="overflow-x-hidden bg-white font-sans text-ftmk-black">

    <!-- NAVBAR -->
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>

        <!-- ===================================== -->
        <!-- HERO SECTION -->
        <!-- ===================================== -->

        <section
            class="relative flex min-h-[90vh] items-center overflow-hidden bg-[#f5f5f7] pt-32 pb-24 sm:pt-36 sm:pb-28"
        >

            <!-- Yellow Background Glow -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -top-32 left-1/2 h-[500px] w-[500px] -translate-x-1/2 rounded-full bg-ftmk-yellow/20 blur-[130px] sm:h-[650px] sm:w-[650px]"
            ></div>

            <div class="relative mx-auto w-full max-w-7xl px-5 text-center sm:px-8 lg:px-12">

                <div class="hero-animate">

                    <!-- Hero Badge -->
                    <div
                        class="fcnfls-hero-badge mb-8 inline-flex items-center gap-2 rounded-full border border-ftmk-yellow/30 bg-white/80 px-4 py-2 text-xs font-medium text-ftmk-grey dark:border-ftmk-yellow/30 dark:bg-[#303030] dark:text-[#F7F7F7] shadow-sm backdrop-blur"
                    >

                        <span class="h-2 w-2 rounded-full bg-ftmk-yellow"></span>

                        <?php echo e(t('home_badge')); ?>

                    </div>

                    <!-- Hero Heading -->
                    <h1
                        class="mx-auto max-w-5xl text-[clamp(2.8rem,7vw,6rem)] leading-[1.08] font-semibold tracking-[-0.055em]"
                    >

                        <?php echo e(t('home_heading_first')); ?>

                        <br>

                        <span
                            class="bg-gradient-to-r from-[#B87900] via-[#E8A100] to-[#FAB61A] bg-clip-text text-transparent"
                        >
                            <?php echo e(t('home_heading_second')); ?>
                        </span>

                    </h1>

                    <!-- Hero Description -->
                    <p
                        class="mx-auto mt-7 max-w-2xl text-base leading-8 text-ftmk-grey sm:text-lg"
                    >

                        <?php echo e(t('home_hero_description')); ?>

                    </p>

                    <!-- Search Form -->
                    <form
                        id="hero-search-form"
                        action="pages/facilities.php"
                        method="GET"
                        role="search"
                        class="mx-auto mt-10 flex max-w-xl items-center gap-2 rounded-2xl border border-black/10 bg-white p-2 shadow-[0_12px_50px_rgba(0,0,0,0.06)] sm:gap-3"
                    >

                        <i
                            data-lucide="search"
                            class="ml-2 h-5 w-5 shrink-0 text-ftmk-grey/60 sm:ml-3"
                        ></i>

                        <input
                            type="search"
                            name="search"
                            placeholder="<?php echo e(t('home_search_placeholder')); ?>"
                            aria-label="<?php echo e(t('home_search_aria')); ?>"
                            required
                            class="min-w-0 flex-1 bg-transparent py-3 text-sm text-ftmk-black outline-none placeholder:text-gray-400"
                        >

                        <button
                            type="submit"
                            class="shrink-0 rounded-xl bg-ftmk-yellow px-4 py-3 text-sm font-semibold text-ftmk-black transition-all duration-200 hover:bg-primary-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ftmk-black sm:px-6"
                        >
                            <?php echo e(t('search')); ?>
                        </button>

                    </form>

                    <!-- Quick Navigation -->
                    <div
                        class="mt-8 flex flex-wrap items-center justify-center gap-x-7 gap-y-4 text-sm"
                    >

                        <a
                            href="pages/facilities.php"
                            class="inline-flex items-center gap-1.5 font-semibold text-ftmk-black transition hover:text-[#A36B00]"
                        >

                            <?php echo e(t('explore_facilities')); ?>

                            <i data-lucide="arrow-up-right" class="h-4 w-4"></i>

                        </a>

                        <a
                            href="pages/map.php"
                            class="inline-flex items-center gap-1.5 font-medium text-ftmk-grey transition hover:text-ftmk-black"
                        >

                            <?php echo e(t('home_view_map')); ?>

                            <i data-lucide="arrow-right" class="h-4 w-4"></i>

                        </a>

                    </div>

                </div>

            </div>

        </section>

        <!-- ===================================== -->
        <!-- DISCOVER FACILITIES -->
        <!-- ===================================== -->

        <section id="discover" class="bg-white py-24 sm:py-32">

            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">

                <!-- Section Heading -->
                <div class="reveal mb-12 max-w-2xl">

                    <p
                        class="mb-4 text-xs font-bold tracking-[0.18em] text-[#A36B00] uppercase"
                    >
                        <?php echo e(t('home_discover_eyebrow')); ?>
                    </p>

                    <h2
                        class="text-4xl font-semibold tracking-[-0.045em] sm:text-5xl"
                    >

                        <?php echo e(t('home_discover_title_first')); ?>

                        <br>

                        <?php echo e(t('home_discover_title_second')); ?>

                    </h2>

                    <p class="mt-5 text-base leading-8 text-ftmk-grey">

                        <?php echo e(t('home_discover_description')); ?>

                    </p>

                </div>

                <!-- Facility Cards -->
                <div class="grid gap-6 md:grid-cols-2">

                    <!-- Lecture Rooms -->
                    <a
                        href="pages/facilities.php?type=lecture"
                        class="feature-card reveal group relative flex min-h-[360px] flex-col justify-between overflow-hidden rounded-[28px] bg-[#f5f5f7] p-8 text-ftmk-black dark:bg-[#242424] dark:text-white sm:p-10"
                    >

                        <div class="flex items-start justify-between">

                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-ftmk-black shadow-sm dark:bg-[#343434] dark:text-[#FAB61A]"
                            >
                                <i
                                    data-lucide="graduation-cap"
                                    class="h-7 w-7"
                                ></i>
                            </div>

                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-black/10 text-ftmk-black transition group-hover:border-ftmk-yellow group-hover:bg-ftmk-yellow dark:border-white/25 dark:text-white dark:group-hover:text-[#111111]"
                            >
                                <i
                                    data-lucide="arrow-up-right"
                                    class="h-5 w-5"
                                ></i>
                            </div>

                        </div>

                        <div>

                            <p
                                class="mb-3 text-xs font-bold tracking-widest text-[#A36B00] uppercase dark:text-[#FAB61A]"
                            >
                                <?php echo e(t('home_lecture_eyebrow')); ?>
                            </p>

                            <h3
                                class="text-3xl font-semibold tracking-tight dark:text-white"
                            >
                                <?php echo e(t('home_lecture_title')); ?>
                            </h3>

                            <p
                                class="mt-3 max-w-sm text-sm leading-7 text-ftmk-grey dark:text-[#B8B8B8]"
                            >

                                <?php echo e(t('home_lecture_description')); ?>

                            </p>

                        </div>

                    </a>

                    <!-- Laboratories -->
                    <a
                        href="pages/facilities.php?type=lab"
                        class="feature-card reveal group relative flex min-h-[360px] flex-col justify-between overflow-hidden rounded-[28px] bg-[#FFF4D6] p-8 text-ftmk-black dark:bg-[#242424] dark:text-white sm:p-10"
                    >

                        <div class="flex items-start justify-between">

                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-ftmk-black shadow-sm dark:bg-[#343434] dark:text-[#FAB61A]"
                            >
                                <i
                                    data-lucide="monitor"
                                    class="h-7 w-7"
                                ></i>
                            </div>

                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-black/10 text-ftmk-black transition group-hover:border-ftmk-yellow group-hover:bg-ftmk-yellow dark:border-white/25 dark:text-white dark:group-hover:text-[#111111]"
                            >
                                <i
                                    data-lucide="arrow-up-right"
                                    class="h-5 w-5"
                                ></i>
                            </div>

                        </div>

                        <div>

                            <p
                                class="mb-3 text-xs font-bold tracking-widest text-[#A36B00] uppercase dark:text-[#FAB61A]"
                            >
                                <?php echo e(t('home_lab_eyebrow')); ?>
                            </p>

                            <h3
                                class="text-3xl font-semibold tracking-tight dark:text-white"
                            >
                                <?php echo e(t('home_lab_title')); ?>
                            </h3>

                            <p
                                class="mt-3 max-w-sm text-sm leading-7 text-ftmk-grey dark:text-[#B8B8B8]"
                            >

                                <?php echo e(t('home_lab_description')); ?>

                            </p>

                        </div>

                    </a>

                </div>

            </div>

        </section>

        <!-- ===================================== -->
        <!-- HOW IT WORKS -->
        <!-- ===================================== -->

        <section class="bg-[#f5f5f7] py-24 sm:py-32">

            <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-12">

                <!-- Heading -->
                <div class="reveal mb-14 text-center">

                    <p
                        class="mb-4 text-xs font-bold tracking-[0.18em] text-[#A36B00] uppercase"
                    >
                        <?php echo e(t('home_steps_eyebrow')); ?>
                    </p>

                    <h2
                        class="text-4xl font-semibold tracking-[-0.045em] sm:text-5xl"
                    >
                        <?php echo e(t('home_steps_title')); ?>
                    </h2>

                    <p
                        class="mx-auto mt-5 max-w-xl text-base leading-7 text-ftmk-grey"
                    >
                        <?php echo e(t('home_steps_description')); ?>
                    </p>

                </div>

                <!-- Steps -->
                <div class="grid gap-5 md:grid-cols-3">

                    <?php foreach ($steps as $step): ?>

                        <div
                            class="feature-card reveal rounded-[26px] border border-black/5 bg-white p-8 dark:border-white/10 dark:bg-[#242424] sm:p-10"
                        >

                            <div class="mb-12 flex items-center justify-between">

                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-ftmk-yellow/20 text-ftmk-black"
                                >

                                    <i
                                        data-lucide="<?php echo htmlspecialchars($step['icon']); ?>"
                                        class="h-6 w-6"
                                    ></i>

                                </div>

                                <span class="text-sm font-semibold text-gray-400">

                                    <?php echo htmlspecialchars($step['number']); ?>

                                </span>

                            </div>

                            <h3
                                class="text-2xl font-semibold tracking-tight"
                            >

                                <?php echo htmlspecialchars($step['title']); ?>

                            </h3>

                            <p
                                class="mt-4 text-sm leading-7 text-ftmk-grey"
                            >

                                <?php echo htmlspecialchars($step['description']); ?>

                            </p>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

        <!-- ===================================== -->
        <!-- FINAL CALL TO ACTION -->
        <!-- ===================================== -->

        <section class="bg-white py-24 sm:py-32">

            <div class="reveal mx-auto max-w-4xl px-5 text-center sm:px-8">

                <!-- Icon -->
                <div
                    class="mx-auto mb-8 flex h-16 w-16 items-center justify-center rounded-2xl bg-ftmk-yellow/20 text-ftmk-black"
                >

                    <i
                        data-lucide="map-pinned"
                        class="h-8 w-8"
                    ></i>

                </div>

                <!-- Heading -->
                <h2
                    class="text-4xl font-semibold tracking-[-0.05em] sm:text-6xl"
                >

                    <?php echo e(t('home_cta_title_first')); ?>

                    <br>

                    <?php echo e(t('home_cta_title_second')); ?>

                </h2>

                <!-- Description -->
                <p
                    class="mx-auto mt-6 max-w-xl text-base leading-8 text-ftmk-grey"
                >

                    <?php echo e(t('home_cta_description')); ?>

                </p>

                <!-- CTA Button -->
                <a
                    href="pages/facilities.php"
                    class="mt-9 inline-flex items-center gap-2 rounded-full bg-ftmk-black px-8 py-3.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-ftmk-yellow hover:text-ftmk-black"
                >

                    <?php echo e(t('home_get_started')); ?>

                    <i
                        data-lucide="arrow-right"
                        class="h-4 w-4"
                    ></i>

                </a>

            </div>

        </section>

    </main>

    <!-- FOOTER -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
