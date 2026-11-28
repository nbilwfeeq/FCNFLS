<?php

$adminPageTitle = $adminPageTitle ?? at('dashboard');

$adminUser = adminCurrentUser();

$adminImage = adminProfileImageUrl($adminUser);

$adminAvatarInitials = adminInitials(
    $adminUser['fullname']
);

?>

<!DOCTYPE html>
<html lang="<?= e($language) ?>">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >

    <title>
        <?= e($adminPageTitle) ?> | FCNFLS Admin
    </title>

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

        } catch (error) {
            // Continue using default theme
        }
    </script>

    <link
        rel="stylesheet"
        href="<?= e(adminAsset('css/app.css')) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e(adminAsset('css/admin.css')) ?>"
    >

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

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="<?= e(adminAsset('js/admin/admin.js')) ?>"
        defer
    ></script>

    <style>

        .admin-avatar {
            overflow: hidden;
            flex-shrink: 0;
        }

        .admin-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: inherit;
        }

        .admin-profile-info {
            min-width: 0;
            max-width: 170px;
        }

        .admin-profile-info strong,
        .admin-profile-info span {
            display: block;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

    </style>

</head>

<body class="admin-body">

    <div id="admin-layout" class="admin-layout">

        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="admin-main">

            <header class="admin-header">

                <div class="admin-header-left">

                    <button
                        type="button"
                        id="admin-sidebar-toggle"
                        class="admin-icon-button"
                        aria-label="<?= e(at('toggle_sidebar')) ?>"
                        aria-controls="admin-sidebar"
                    >
                        <i data-lucide="panel-left"></i>
                    </button>

                    <div class="admin-breadcrumb">

                        <span>Admin</span>

                        <i data-lucide="chevron-right"></i>

                        <strong>
                            <?= e($adminPageTitle) ?>
                        </strong>

                    </div>

                </div>

                <div class="admin-header-right">

                    <div class="admin-language-toggle">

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
                        id="admin-theme-toggle"
                        class="admin-icon-button"
                        aria-label="<?= e(at('toggle_theme')) ?>"
                    >

                        <span class="admin-theme-light">
                            <i data-lucide="moon"></i>
                        </span>

                        <span class="admin-theme-dark">
                            <i data-lucide="sun"></i>
                        </span>

                    </button>

                    <div class="admin-header-divider"></div>

                    <a
                        href="<?= e(adminUrl('profile.php')) ?>"
                        class="admin-profile-link"
                        aria-label="<?= e(at('profile')) ?>"
                    >

                        <div
                            class="admin-avatar"
                            id="admin-header-avatar"
                        >

                            <?php if ($adminImage): ?>

                                <img
                                    src="<?= e($adminImage) ?>"
                                    alt=""
                                >

                            <?php else: ?>

                                <?= e($adminAvatarInitials) ?>

                            <?php endif; ?>

                        </div>

                        <div class="admin-profile-info">

                            <strong
                                id="admin-header-name"
                                title="<?= e($adminUser['fullname']) ?>"
                            >
                                <?= e($adminUser['fullname']) ?>
                            </strong>

                            <span id="admin-header-role">
                                <?= e(at('administrator')) ?>
                            </span>

                        </div>

                    </a>

                </div>

            </header>

            <main class="admin-content">

                <div class="admin-dev-notice">

                    <i data-lucide="info"></i>

                    <span>
                        <?= e(at('development_notice')) ?>
                    </span>

                </div>