
<?php

// FCNFLS Database Configuration

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'fcnfls_db';
$dbUsername = 'root';
$dbPassword = '';

try {

    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUsername,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log('FCNFLS database connection failed: ' . $e->getMessage());

    http_response_code(500);

    exit('Database connection failed. Please try again later.');
}
