<?php

ob_start();

require_once __DIR__ . '/../includes/student-auth.php';

// ==========================================
// AUTHENTICATED STUDENT
// ==========================================

$student = studentRequireAccess();

// ==========================================
// GET PROFILE IMAGE
// ==========================================

$statement = $pdo->prepare(
    'SELECT
        profile_image_data,
        profile_image_mime

     FROM students

     WHERE user_id = :user_id

     LIMIT 1'
);

$statement->execute([
    'user_id' => $student['user_id']
]);

$image = $statement->fetch(
    PDO::FETCH_ASSOC
);

// ==========================================
// VALIDATE IMAGE
// ==========================================

$allowedMimeTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (
    !$image
    || empty($image['profile_image_data'])
    || !in_array(
        $image['profile_image_mime'],
        $allowedMimeTypes,
        true
    )
) {

    http_response_code(404);

    exit;
}

$imageData = $image['profile_image_data'];

if (is_resource($imageData)) {

    $imageData = stream_get_contents(
        $imageData
    );
}

if (
    !is_string($imageData)
    || $imageData === ''
) {

    http_response_code(404);

    exit;
}

// ==========================================
// CLEAN OUTPUT BUFFER
// ==========================================

while (ob_get_level() > 0) {

    ob_end_clean();
}

// ==========================================
// RETURN PROFILE IMAGE
// ==========================================

header_remove('Content-Type');

header(
    'Content-Type: '
    . $image['profile_image_mime']
);

header(
    'Content-Length: '
    . strlen($imageData)
);

header('Content-Disposition: inline');

header('X-Content-Type-Options: nosniff');

header('Cache-Control: private, no-store');

echo $imageData;

exit;