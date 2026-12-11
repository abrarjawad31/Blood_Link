<?php
/**
 * Database connection file using PHP PDO with MySQL (utf8mb4).
 * Provides a single getDBConnection() helper for prepared statements across the app.
 */

require_once __DIR__ . '/constants.php';

// Default XAMPP MySQL credentials
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bloodlink');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance configured for utf8mb4 and exception error handling.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Show a clear setup message if the database has not been imported yet
            die('Database connection failed. Please ensure MySQL is running in XAMPP and the bloodlink_schema.sql file is imported. Error: ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
