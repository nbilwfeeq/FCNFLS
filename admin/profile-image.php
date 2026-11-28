<?php

ob_start();

require_once __DIR__ . '/includes/init.php';

$admin = adminCurrentUser();

$statement = $pdo->prepare(
    'SELECT
        profile_image_data,
        profile_image_mime
     FROM admin_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);

$statement->execute([
    'user_id' => $admin['user_id']
]);

$image = $statement->fetch(PDO::FETCH_ASSOC);

$allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (
    !$image
    || empty($image['profile_image_data'])
    || !in_array(
        $image['profile_image_mime'],
        $allowedTypes,
        true
    )
) {
    ob_end_clean();

    http_response_code(404);

    exit;
}

$imageData = $image['profile_image_data'];

if (is_resource($imageData)) {
    $imageData = stream_get_contents($imageData);
}

if (!is_string($imageData) || $imageData === '') {
    ob_end_clean();

    http_response_code(404);

    exit;
}

// Remove unwanted buffered output.

while (ob_get_level() > 0) {
    ob_end_clean();
}

// Send binary image response.

header_remove('Content-Type');

header(
    'Content-Type: ' . $image['profile_image_mime']
);

header(
    'Content-Length: ' . strlen($imageData)
);

header('Content-Disposition: inline');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

echo $imageData;

exit;