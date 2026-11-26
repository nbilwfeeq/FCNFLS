<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageNames = [

    'facilities' => 'facilities',
    'users' => 'users',
    'analytics' => 'analytics',
    'reports' => 'reports',
    'activity-logs' => 'activity_logs',
    'settings' => 'settings',
    'profile' => 'profile'

];

$adminPageTitle = at(
    $pageNames[$currentAdminPage] ?? 'dashboard'
);

require __DIR__ . '/includes/header.php';

?>

<section class="mb-8">

    <p class="admin-eyebrow">
        FCNFLS · <?= e(at('admin_console')) ?>
    </p>

    <h1 class="admin-page-title">

        <?= e($adminPageTitle) ?>

    </h1>

</section>

<article class="admin-card py-16 text-center">

    <div class="admin-stat-icon mx-auto">

        <i data-lucide="construction"></i>

    </div>

    <h2 class="admin-card-title mt-5">

        <?= e($adminPageTitle) ?>

    </h2>

    <p class="admin-muted mt-3 text-sm">

        <?= e(at('coming_soon')) ?>

    </p>

</article>

<?php require __DIR__ . '/includes/footer.php'; ?>