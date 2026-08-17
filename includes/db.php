<?php
/**
 * StockSync - Database Connection
 *
 * Single source of truth for database credentials.
 * Connects to the SAME MySQL/MariaDB database that phpMyAdmin shows at
 * http://localhost/phpmyadmin/?db=stocksync_db
 *
 * Any page that needs the database should do:
 *     require_once 'db.php';
 * and then use the $conn object.
 */

// Load .env when present. Production secrets belong in environment variables;
// .env is deliberately ignored by git (see .env.example).
if (is_file(__DIR__ . '/../.env')) {
    foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}

// Local XAMPP defaults remain only as safe development fallbacks.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'stocksync_db');

// Make mysqli throw exceptions instead of failing silently,
// so mistakes surface immediately during development.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // utf8mb4 matches the tables' charset and supports emoji / all languages.
    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {
    // Never print credentials or raw SQL errors to the browser.
    http_response_code(500);
    die(
        '<h2 style="font-family:sans-serif;color:#b91c1c;">Database connection failed</h2>' .
        '<p style="font-family:sans-serif;">Check that <strong>MySQL</strong> is running in the XAMPP control panel, ' .
        'and that the database <strong>' . DB_NAME . '</strong> exists.</p>'
    );
}
