
<?php

// ==========================================
// FCNFLS - Application Configuration
// ==========================================

// Start session if not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL for the project.
$baseUrl = '/dashboard/FCNFLS/';

// Supported languages.
$supportedLanguages = ['en', 'ms'];


// ==========================================
// Handle language switching
// ==========================================

if (isset($_GET['lang']) && is_string($_GET['lang'])) {

    $requestedLanguage = $_GET['lang'];

    if (in_array($requestedLanguage, $supportedLanguages, true)) {
        $_SESSION['language'] = $requestedLanguage;
    }
}

// ==========================================
// Generate language switch URLs
// ==========================================

if (!function_exists('languageUrl')) {

    function languageUrl(string $newLanguage): string
    {
        $supported = ['en', 'ms'];

        if (!in_array($newLanguage, $supported, true)) {
            $newLanguage = 'en';
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/dashboard/FCNFLS/';

        $path = parse_url($requestUri, PHP_URL_PATH);
        $query = parse_url($requestUri, PHP_URL_QUERY);

        if (!is_string($path) || $path === '') {
            $path = '/dashboard/FCNFLS/';
        }

        $params = [];

        if (is_string($query)) {
            parse_str($query, $params);
        }

        $params['lang'] = $newLanguage;

        return $path . '?' . http_build_query($params);
    }

}

// Default language is English.
$language = $_SESSION['language'] ?? 'en';

// Validate stored language.
if (!in_array($language, $supportedLanguages, true)) {
    $language = 'en';
}

// ==========================================
// Load translation dictionary
// ==========================================

$translations = require __DIR__ . '/../lang/' . $language . '.php';

// ==========================================
// Translation helper
// ==========================================

if (!function_exists('t')) {

    function t(string $key): string
    {
        global $translations;

        return $translations[$key] ?? $key;
    }

}

// ==========================================
// HTML escaping helper
// ==========================================

if (!function_exists('e')) {

    function e(?string $value): string
    {
        return htmlspecialchars(
            $value ?? '',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

}
