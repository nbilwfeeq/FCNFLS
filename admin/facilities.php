<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/services/FacilityService.php';

$service = new FacilityService($pdo);

$adminPageTitle = at('facilities');

// ==========================================
// TRANSLATIONS
// ==========================================

$fmTranslations = [

    'title' => [
        'Facility Management',
        'Pengurusan Fasiliti'
    ],

    'description' => [
        'Manage and maintain campus facility information.',
        'Urus dan selenggara maklumat fasiliti kampus.'
    ],

    'add' => ['Add Facility', 'Tambah Fasiliti'],
    'edit' => ['Edit Facility', 'Sunting Fasiliti'],
    'view' => ['View Details', 'Lihat Butiran'],
    'back' => ['Back to Facilities', 'Kembali ke Fasiliti'],
    'save' => ['Save Changes', 'Simpan Perubahan'],
    'cancel' => ['Cancel', 'Batal'],
    'search' => ['Search facilities...', 'Cari fasiliti...'],
    'all_floors' => ['All Floors', 'Semua Aras'],
    'all_types' => ['All Categories', 'Semua Kategori'],
    'all_blocks' => ['All Blocks', 'Semua Blok'],
    'apply' => ['Apply Filters', 'Terapkan Penapis'],
    'reset' => ['Reset', 'Tetapkan Semula'],
    'matching' => ['Matching Records', 'Rekod Sepadan'],
    'id' => ['Facility ID', 'ID Fasiliti'],
    'name' => ['Facility Name', 'Nama Fasiliti'],
    'name_en' => ['Facility Name (EN)', 'Nama Fasiliti (EN)'],
    'name_ms' => ['Facility Name (BM)', 'Nama Fasiliti (BM)'],
    'category' => ['Category', 'Kategori'],
    'floor' => ['Floor', 'Aras'],
    'block' => ['Block', 'Blok'],
    'room' => ['Map Room Number', 'Nombor Bilik Peta'],
    'capacity' => ['Capacity', 'Kapasiti'],
    'actions' => ['Actions', 'Tindakan'],
    'location_en' => ['Location Description (EN)', 'Penerangan Lokasi (EN)'],
    'location_ms' => ['Location Description (BM)', 'Penerangan Lokasi (BM)'],
    'created_at' => ['Created At', 'Tarikh Dicipta'],
    'updated_at' => ['Last Updated', 'Kemaskini Terakhir'],
    'not_available' => ['Not available', 'Tidak tersedia'],
    'no_records' => ['No facilities found.', 'Tiada fasiliti dijumpai.'],
    'not_found' => ['Facility not found.', 'Fasiliti tidak dijumpai.'],
    'select' => ['Please select', 'Sila pilih'],
    'rows' => ['Rows per page', 'Rekod setiap halaman'],
    'sort' => ['Sort by', 'Susun mengikut'],
    'id_asc' => ['ID: Ascending', 'ID: Menaik'],
    'id_desc' => ['ID: Descending', 'ID: Menurun'],
    'name_asc' => ['Name: A–Z (EN)', 'Nama: A–Z (EN)'],
    'name_desc' => ['Name: Z–A (EN)', 'Nama: Z–A (EN)'],
    'floor_asc' => ['Floor: Ascending', 'Aras: Menaik'],
    'updated_desc' => ['Recently Updated', 'Kemaskini Terkini'],
    'showing' => ['Showing %d–%d of %d records', 'Memaparkan %d–%d daripada %d rekod'],
    'created' => ['Facility created successfully.', 'Fasiliti berjaya ditambah.'],
    'updated' => ['Facility updated successfully.', 'Fasiliti berjaya dikemaskini.'],
    'save_failed' => ['Unable to save facility. Check the server error log.', 'Fasiliti gagal disimpan. Semak log ralat pelayan.'],

    'map_locked' => [
        'Floor, block and room number are protected during navigation development.',
        'Aras, blok dan nombor bilik dilindungi sepanjang pembangunan navigasi.'
    ],

    'map_pending' => [
        'New facilities require separate SVG and navigation mapping before directions are available.',
        'Fasiliti baharu memerlukan pemetaan SVG dan navigasi sebelum arah perjalanan tersedia.'
    ],

    'delete_locked' => [
        'Permanent deletion is disabled until navigation dependencies are verified.',
        'Pemadaman kekal dinyahaktifkan sehingga kebergantungan navigasi disahkan.'
    ],

    'invalid_name' => [
        'English name is required and must not exceed 150 characters.',
        'Nama Inggeris diperlukan dan tidak boleh melebihi 150 aksara.'
    ],

    'invalid_name_ms' => [
        'Malay name must not exceed 150 characters.',
        'Nama Melayu tidak boleh melebihi 150 aksara.'
    ],

    'invalid_type' => ['Invalid facility category.', 'Kategori fasiliti tidak sah.'],
    'invalid_floor' => ['Invalid floor.', 'Aras tidak sah.'],
    'invalid_block' => ['Invalid block.', 'Blok tidak sah.'],
    'invalid_room' => ['Invalid map room number.', 'Nombor bilik peta tidak sah.'],
    'invalid_capacity' => ['Invalid capacity.', 'Kapasiti tidak sah.'],
    'duplicate_room' => ['This floor, block and room combination already exists.', 'Gabungan aras, blok dan bilik ini telah wujud.'],
    'invalid_description' => ['Location description is too long.', 'Penerangan lokasi terlalu panjang.']

];

function fm(string $key): string
{
    global $fmTranslations, $language;

    return $fmTranslations[$key][
        $language === 'ms' ? 1 : 0
    ] ?? $key;
}

// ==========================================
// URL HELPERS
// ==========================================

function facilityUrl(array $params = []): string
{
    global $language;

    $params['lang'] = $language;

    return adminUrl('facilities.php')
        . '?' . http_build_query($params);
}

function fmRedirect(array $params = []): void
{
    header('Location: ' . facilityUrl($params));
    exit;
}

function fmQuery(string $key, string $default = ''): string
{
    return isset($_GET[$key])
        && is_string($_GET[$key])

        ? $_GET[$key]
        : $default;
}

// ==========================================
// REQUEST HANDLING
// ==========================================

$action = fmQuery('action', 'list');

if (!in_array(
    $action,
    ['list', 'create', 'edit', 'view'],
    true
)) {
    $action = 'list';
}

$id = max(0, (int) fmQuery('id', '0'));

$floors = $service->getFloors();

$errors = [];

$facility = null;

if (in_array($action, ['view', 'edit'], true)) {

    $facility = $service->find($id);

    if ($facility === null) {
        http_response_code(404);
        exit(e(fm('not_found')));
    }
}

// ==========================================
// DEFAULT FORM VALUES
// ==========================================

$form = $facility ?? [

    'facility_name' => '',
    'facility_name_ms' => '',
    'facility_type' => '',
    'floor_id' => '',
    'block_code' => '',
    'map_room_number' => '',
    'capacity' => '',
    'location_description' => '',
    'location_description_ms' => ''
];

// ==========================================
// HANDLE CREATE & UPDATE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    adminVerifyCsrf();

    if (!in_array($action, ['create', 'edit'], true)) {
        http_response_code(405);
        exit('Method not allowed.');
    }

    $result = $service->validate(
        $_POST,
        $action === 'edit' ? $facility : null
    );

    $errors = $result['errors'];

    foreach ($form as $key => $value) {

        if (
            isset($_POST[$key]) &&
            is_string($_POST[$key])
        ) {
            $form[$key] = $_POST[$key];
        }
    }

    // Keep protected location fields unchanged.
    if ($action === 'edit') {

        foreach ([
            'floor_id',
            'block_code',
            'map_room_number'
        ] as $key) {

            $form[$key] = $facility[$key];
        }
    }

    if (empty($errors)) {

        try {

            $adminUser = adminCurrentUser();

            $userId = isset($adminUser['user_id'])

                ? (int) $adminUser['user_id']
                : null;

            if ($action === 'create') {

                $newId = $service->create(
                    $result['data'],
                    $userId
                );

                $_SESSION['facility_flash'] = 'created';

                fmRedirect([
                    'action' => 'view',
                    'id' => $newId
                ]);

            } else {

                $service->update(
                    $id,
                    $result['data'],
                    $userId
                );

                $_SESSION['facility_flash'] = 'updated';

                fmRedirect([
                    'action' => 'view',
                    'id' => $id
                ]);
            }

        } catch (Throwable $exception) {

            error_log($exception->getMessage());

            $errors[] = 'save_failed';
        }
    }
}

// ==========================================
// FILTERS & PAGINATION
// ==========================================

$filters = [

    'q' => fmQuery('q'),
    'floor' => fmQuery('floor'),
    'type' => fmQuery('type'),
    'block' => fmQuery('block'),
    'sort' => fmQuery('sort', 'id_asc'),
    'per_page' => fmQuery('per_page', '10'),
    'page' => fmQuery('page', '1')
];

$result = $service->paginate($filters);

$totalFacilities = $service->countAll();

$flash = $_SESSION['facility_flash'] ?? null;

unset($_SESSION['facility_flash']);

require __DIR__ . '/includes/header.php';

?>

<!-- PAGE HEADING -->

<section class="admin-dashboard-heading">

    <div>

        <p class="admin-eyebrow">
            FCNFLS · <?= e(at('management')) ?>
        </p>

        <h1 class="admin-page-title">
            <?= e(fm(
                $action === 'list'
                    ? 'title'
                    : ($action === 'create' ? 'add' : $action)
            )) ?>
        </h1>

        <p class="admin-page-description">
            <?= e(fm('description')) ?>
        </p>

    </div>

    <?php if ($action === 'list'): ?>

        <a
            href="<?= e(facilityUrl([
                'action' => 'create'
            ])) ?>"
            class="admin-btn admin-btn-primary"
        >
            <i data-lucide="plus"></i>
            <?= e(fm('add')) ?>
        </a>

    <?php else: ?>

        <a
            href="<?= e(facilityUrl()) ?>"
            class="admin-btn"
        >
            <i data-lucide="arrow-left"></i>
            <?= e(fm('back')) ?>
        </a>

    <?php endif; ?>

</section>

<?php if (is_string($flash)): ?>

    <div class="admin-alert success">
        <?= e(fm($flash)) ?>
    </div>

<?php endif; ?>

<?php if (!empty($errors)): ?>

    <div class="admin-alert error">

        <?php foreach ($errors as $error): ?>

            <p><?= e(fm($error)) ?></p>

        <?php endforeach; ?>

    </div>

<?php endif; ?>


<?php if ($action === 'list'): ?>

<!-- ======================================
     STATISTIC CARDS
======================================= -->

<section class="grid grid-cols-1 gap-4 sm:grid-cols-3">

    <?php

    $cards = [
        [
            at('total_facilities'),
            $totalFacilities,
            'building-2'
        ],
        [
            at('total_floors'),
            count($floors),
            'layers'
        ],
        [
            fm('matching'),
            $result['total'],
            'list-filter'
        ]
    ];

    ?>

    <?php foreach ($cards as $card): ?>

        <article class="admin-card">

            <div class="admin-stat-icon">
                <i data-lucide="<?= e($card[2]) ?>"></i>
            </div>

            <p class="admin-muted mt-4 text-sm">
                <?= e($card[0]) ?>
            </p>

            <h2 class="admin-stat-value">
                <?= number_format($card[1]) ?>
            </h2>

        </article>

    <?php endforeach; ?>

</section>

<!-- ======================================
     FILTERS
======================================= -->

<section class="admin-card mt-6">

    <form
        method="GET"
        action="<?= e(adminUrl('facilities.php')) ?>"
    >

        <input
            type="hidden"
            name="lang"
            value="<?= e($language) ?>"
        >

        <div class="admin-filter-grid">

            <input
                type="search"
                name="q"
                class="admin-input"
                value="<?= e($filters['q']) ?>"
                placeholder="<?= e(fm('search')) ?>"
                aria-label="<?= e(fm('search')) ?>"
            >

            <select
                name="floor"
                class="admin-select"
                aria-label="<?= e(fm('floor')) ?>"
            >

                <option value="">
                    <?= e(fm('all_floors')) ?>
                </option>

                <?php foreach ($floors as $floor): ?>

                    <option
                        value="<?= (int) $floor['floor_id'] ?>"
                        <?= (string) $floor['floor_id']
                            === $filters['floor']
                            ? 'selected' : '' ?>
                    >
                        <?= e(at('level')) ?>
                        <?= (int) $floor['floor_no'] ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select
                name="type"
                class="admin-select"
                aria-label="<?= e(fm('category')) ?>"
            >

                <option value="">
                    <?= e(fm('all_types')) ?>
                </option>

                <?php foreach (FacilityService::TYPES as $type): ?>

                    <option
                        value="<?= e($type) ?>"
                        <?= $filters['type'] === $type
                            ? 'selected' : '' ?>
                    >
                        <?= e(at('type_' . $type)) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select
                name="block"
                class="admin-select"
                aria-label="<?= e(fm('block')) ?>"
            >

                <option value="">
                    <?= e(fm('all_blocks')) ?>
                </option>

                <?php foreach (FacilityService::BLOCKS as $block): ?>

                    <option
                        value="<?= e($block) ?>"
                        <?= $filters['block'] === $block
                            ? 'selected' : '' ?>
                    >
                        <?= e(fm('block')) ?>
                        <?= e($block) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="admin-filter-actions">

            <div class="flex flex-wrap items-center gap-3">

                <select
                    name="sort"
                    class="admin-select"
                    aria-label="<?= e(fm('sort')) ?>"
                >

                    <?php foreach ([
                        'id_asc',
                        'id_desc',
                        'name_asc',
                        'name_desc',
                        'floor_asc',
                        'updated_desc'
                    ] as $sort): ?>

                        <option
                            value="<?= e($sort) ?>"
                            <?= $filters['sort'] === $sort
                                ? 'selected' : '' ?>
                        >
                            <?= e(fm($sort)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <select
                    name="per_page"
                    class="admin-select"
                    aria-label="<?= e(fm('rows')) ?>"
                >

                    <?php foreach ([10, 25, 50] as $size): ?>

                        <option
                            value="<?= $size ?>"
                            <?= $result['per_page'] === $size
                                ? 'selected' : '' ?>
                        >
                            <?= $size ?>
                            · <?= e(fm('rows')) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="flex flex-wrap gap-2">

                <a
                    href="<?= e(facilityUrl()) ?>"
                    class="admin-btn"
                >
                    <i data-lucide="rotate-ccw"></i>
                    <?= e(fm('reset')) ?>
                </a>

                <button
                    type="submit"
                    class="admin-btn admin-btn-primary"
                >
                    <i data-lucide="list-filter"></i>
                    <?= e(fm('apply')) ?>
                </button>

            </div>

        </div>

    </form>

    <!-- FACILITY TABLE -->

    <div class="admin-table-wrapper mt-6">

        <table class="admin-table">

            <thead>

                <tr>

                    <?php foreach ([
                        'id',
                        'name',
                        'category',
                        'floor',
                        'block',
                        'room',
                        'capacity',
                        'actions'
                    ] as $column): ?>

                        <th><?= e(fm($column)) ?></th>

                    <?php endforeach; ?>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($result['records'] as $row): ?>

                    <?php

                    $displayName = $language === 'ms'

                        ? (
                            $row['facility_name_ms']
                            ?: $row['facility_name']
                        )

                        : $row['facility_name'];

                    ?>

                    <tr>

                        <td>
                            #<?= (int) $row['facility_id'] ?>
                        </td>

                        <td>

                            <div class="admin-facility-name">
                                <?= e($displayName) ?>
                            </div>

                            <div class="admin-facility-subtitle">
                                <?= e(
                                    $language === 'ms'
                                        ? $row['facility_name']
                                        : ($row['facility_name_ms'] ?? '')
                                ) ?>
                            </div>

                        </td>

                        <td>

                            <span class="admin-category-tag">
                                <?= e(at(
                                    'type_' . $row['facility_type']
                                )) ?>
                            </span>

                        </td>

                        <td>
                            <?= (int) $row['floor_no'] ?>
                        </td>

                        <td>
                            <?= e($row['block_code'] ?? '—') ?>
                        </td>

                        <td>
                            <?= e((string) (
                                $row['map_room_number'] ?? '—'
                            )) ?>
                        </td>

                        <td>
                            <?= e((string) (
                                $row['capacity'] ?? '—'
                            )) ?>
                        </td>

                        <td>

                            <div class="admin-table-actions">

                                <a
                                    class="admin-btn admin-btn-sm"
                                    href="<?= e(facilityUrl([
                                        'action' => 'view',
                                        'id' => $row['facility_id']
                                    ])) ?>"
                                    title="<?= e(fm('view')) ?>"
                                    aria-label="<?= e(fm('view')) ?>"
                                >
                                    <i data-lucide="eye"></i>
                                </a>

                                <a
                                    class="admin-btn admin-btn-sm"
                                    href="<?= e(facilityUrl([
                                        'action' => 'edit',
                                        'id' => $row['facility_id']
                                    ])) ?>"
                                    title="<?= e(fm('edit')) ?>"
                                    aria-label="<?= e(fm('edit')) ?>"
                                >
                                    <i data-lucide="pencil"></i>
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($result['records'])): ?>

                    <tr>

                        <td colspan="8">

                            <div class="admin-empty-state">

                                <i data-lucide="search-x"></i>

                                <?= e(fm('no_records')) ?>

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
                fm('showing'),
                $result['from'],
                $result['to'],
                $result['total']
            )) ?>

        </p>

        <div class="admin-page-links">

            <?php if ($result['page'] > 1): ?>

                <a
                    class="admin-page-link"
                    href="<?= e(facilityUrl(array_merge(
                        $filters,
                        ['page' => $result['page'] - 1]
                    ))) ?>"
                    aria-label="Previous page"
                >
                    &lsaquo;
                </a>

            <?php endif; ?>

            <?php for (
                $page = 1;
                $page <= $result['total_pages'];
                $page++
            ): ?>

                <a
                    class="admin-page-link <?= $page ===
                        $result['page'] ? 'active' : '' ?>"
                    href="<?= e(facilityUrl(array_merge(
                        $filters,
                        ['page' => $page]
                    ))) ?>"
                    <?= $page === $result['page']
                        ? 'aria-current="page"' : '' ?>
                >
                    <?= $page ?>
                </a>

            <?php endfor; ?>

            <?php if (
                $result['page'] < $result['total_pages']
            ): ?>

                <a
                    class="admin-page-link"
                    href="<?= e(facilityUrl(array_merge(
                        $filters,
                        ['page' => $result['page'] + 1]
                    ))) ?>"
                    aria-label="Next page"
                >
                    &rsaquo;
                </a>

            <?php endif; ?>

        </div>

    </div>

</section>


<?php elseif (
    $action === 'create' || $action === 'edit'
): ?>

<!-- ======================================
     CREATE / EDIT FORM
======================================= -->

<div class="admin-dev-notice">

    <i data-lucide="map-pinned"></i>

    <?= e(fm(
        $action === 'edit'
            ? 'map_locked'
            : 'map_pending'
    )) ?>

</div>

<section class="admin-card">

    <form
        method="POST"
        action="<?= e(facilityUrl([
            'action' => $action,
            'id' => $id
        ])) ?>"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(adminCsrfToken()) ?>"
        >

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

            <!-- Bilingual names -->

            <?php foreach ([
                'facility_name' => 'name_en',
                'facility_name_ms' => 'name_ms'
            ] as $key => $label): ?>

                <div>

                    <label
                        class="admin-field-label"
                        for="<?= e($key) ?>"
                    >
                        <?= e(fm($label)) ?>
                        <?= $key === 'facility_name' ? '*' : '' ?>
                    </label>

                    <input
                        type="text"
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        class="admin-input"
                        maxlength="150"
                        value="<?= e((string) (
                            $form[$key] ?? ''
                        )) ?>"
                        <?= $key === 'facility_name'
                            ? 'required' : '' ?>
                    >

                </div>

            <?php endforeach; ?>

            <!-- Category -->

            <div>

                <label
                    class="admin-field-label"
                    for="facility_type"
                >
                    <?= e(fm('category')) ?> *
                </label>

                <select
                    id="facility_type"
                    name="facility_type"
                    class="admin-select w-full"
                    required
                >

                    <option value="">
                        <?= e(fm('select')) ?>
                    </option>

                    <?php foreach (FacilityService::TYPES as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $form['facility_type'] === $type
                                ? 'selected' : '' ?>
                        >
                            <?= e(at('type_' . $type)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Capacity -->

            <div>

                <label
                    class="admin-field-label"
                    for="capacity"
                >
                    <?= e(fm('capacity')) ?>
                </label>

                <input
                    type="number"
                    id="capacity"
                    name="capacity"
                    min="0"
                    max="100000"
                    class="admin-input"
                    value="<?= e((string) (
                        $form['capacity'] ?? ''
                    )) ?>"
                >

            </div>

            <!-- Floor -->

            <div>

                <label
                    class="admin-field-label"
                    for="floor_id"
                >
                    <?= e(fm('floor')) ?> *
                </label>

                <select
                    id="floor_id"
                    name="floor_id"
                    class="admin-select w-full"
                    required
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

                    <option value="">
                        <?= e(fm('select')) ?>
                    </option>

                    <?php foreach ($floors as $floor): ?>

                        <option
                            value="<?= (int) $floor['floor_id'] ?>"
                            <?= (string) $form['floor_id']
                                === (string) $floor['floor_id']
                                ? 'selected' : '' ?>
                        >
                            <?= e(at('level')) ?>
                            <?= (int) $floor['floor_no'] ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Block -->

            <div>

                <label
                    class="admin-field-label"
                    for="block_code"
                >
                    <?= e(fm('block')) ?> *
                </label>

                <select
                    id="block_code"
                    name="block_code"
                    class="admin-select w-full"
                    required
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

                    <option value="">
                        <?= e(fm('select')) ?>
                    </option>

                    <?php foreach (FacilityService::BLOCKS as $block): ?>

                        <option
                            value="<?= e($block) ?>"
                            <?= $form['block_code'] === $block
                                ? 'selected' : '' ?>
                        >
                            <?= e(fm('block')) ?>
                            <?= e($block) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- Room number -->

            <div>

                <label
                    class="admin-field-label"
                    for="map_room_number"
                >
                    <?= e(fm('room')) ?> *
                </label>

                <input
                    type="number"
                    id="map_room_number"
                    name="map_room_number"
                    class="admin-input"
                    min="1"
                    max="999999"
                    required
                    value="<?= e((string) (
                        $form['map_room_number'] ?? ''
                    )) ?>"
                    <?= $action === 'edit' ? 'disabled' : '' ?>
                >

            </div>

        </div>

        <!-- Bilingual descriptions -->

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">

            <?php foreach ([
                'location_description' => 'location_en',
                'location_description_ms' => 'location_ms'
            ] as $key => $label): ?>

                <div>

                    <label
                        class="admin-field-label"
                        for="<?= e($key) ?>"
                    >
                        <?= e(fm($label)) ?>
                    </label>

                    <textarea
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        class="admin-textarea"
                        maxlength="2000"
                    ><?= e((string) (
                        $form[$key] ?? ''
                    )) ?></textarea>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="mt-8 flex flex-wrap justify-end gap-3">

            <a
                href="<?= e(facilityUrl()) ?>"
                class="admin-btn"
            >
                <?= e(fm('cancel')) ?>
            </a>

            <button
                type="submit"
                class="admin-btn admin-btn-primary"
            >
                <i data-lucide="save"></i>
                <?= e(fm('save')) ?>
            </button>

        </div>

    </form>

</section>


<?php elseif ($action === 'view'): ?>

<!-- ======================================
     FACILITY DETAILS
======================================= -->

<section class="admin-card">

    <div class="admin-card-header">

        <div>

            <div class="admin-stat-icon mb-4">
                <i data-lucide="building-2"></i>
            </div>

            <h2 class="admin-page-title">

                <?= e(
                    $language === 'ms'

                        ? (
                            $facility['facility_name_ms']
                            ?: $facility['facility_name']
                        )

                        : $facility['facility_name']
                ) ?>

            </h2>

            <p class="admin-card-description">
                <?= e(fm('id')) ?>
                #<?= (int) $facility['facility_id'] ?>
            </p>

        </div>

        <a
            class="admin-btn admin-btn-primary"
            href="<?= e(facilityUrl([
                'action' => 'edit',
                'id' => $id
            ])) ?>"
        >
            <i data-lucide="pencil"></i>
            <?= e(fm('edit')) ?>
        </a>

    </div>

    <div class="admin-detail-grid mt-8">

        <?php

        $details = [

            'name_en' => $facility['facility_name'],

            'name_ms' => $facility['facility_name_ms'],

            'category' => at(
                'type_' . $facility['facility_type']
            ),

            'floor' => $facility['floor_no'],

            'block' => $facility['block_code'],

            'room' => $facility['map_room_number'],

            'capacity' => $facility['capacity'],

            'location_en' =>
                $facility['location_description'],

            'location_ms' =>
                $facility['location_description_ms'],

            'created_at' => $facility['created_at'],

            'updated_at' => $facility['updated_at']
        ];

        ?>

        <?php foreach ($details as $label => $value): ?>

            <div>

                <p class="admin-detail-label">
                    <?= e(fm($label)) ?>
                </p>

                <p class="admin-detail-value">

                    <?= e(
                        $value === null || $value === ''

                            ? fm('not_available')

                            : (string) $value
                    ) ?>

                </p>

            </div>

        <?php endforeach; ?>

    </div>

</section>

<div class="admin-dev-notice mt-6">

    <i data-lucide="shield-check"></i>

    <?= e(fm('delete_locked')) ?>

</div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>