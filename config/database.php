<?php
/**
 * ReMarket - Database configuration & PDO connection
 * ---------------------------------------------------
 * Default XAMPP credentials are used (user "root", empty password).
 * Change them below if your MySQL setup is different.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'remarket_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// While setting up, show the real database error on screen. Set to false afterwards.
define('DB_DEBUG', true);

// If the database does not exist yet, create it automatically from database/remarket_db.sql.
// Set to false once the site works.
define('DB_AUTO_SETUP', true);

// Site-wide constants
define('SITE_NAME', 'ReMarket');
define('SITE_TAGLINE', 'Second Hand Marketplace');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB

date_default_timezone_set('Asia/Kolkata');

function remarket_db_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
}

function remarket_db_open(): PDO
{
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        remarket_db_options()
    );
    // Keep MySQL and PHP on the same clock so "posted X ago" is accurate
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

/** Import database/remarket_db.sql using the same server the website connects to. */
function remarket_db_auto_setup(): void
{
    $file = dirname(__DIR__) . '/database/remarket_db.sql';
    if (!is_file($file)) {
        throw new RuntimeException('SQL file not found: ' . $file);
    }
    $admin = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $sql = file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);               // drop full-line comments
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $admin->exec($statement);
        }
    }
}

function remarket_db_fail(string $detail): void
{
    http_response_code(500);
    exit(
        '<div style="font-family:sans-serif;max-width:620px;margin:80px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#7f1d1d">'
        . '<h2 style="margin-top:0">Database connection failed</h2>'
        . '<p>Please start <strong>MySQL</strong> in the XAMPP Control Panel and import <code>database/remarket_db.sql</code> using phpMyAdmin.</p>'
        . (DB_DEBUG
            ? '<p style="font-size:14px"><strong>Actual error:</strong><br><code style="word-break:break-word">' . htmlspecialchars($detail) . '</code></p>'
              . '<p style="font-size:12px;color:#991b1b">Set DB_DEBUG to false in config/database.php once everything works.</p>'
            : '<p style="font-size:13px;color:#991b1b">Technical details are hidden for security. Check config/database.php.</p>')
        . '</div>'
    );
}

try {
    try {
        $pdo = remarket_db_open();
    } catch (PDOException $e) {
        // 1049 = "Unknown database": create it automatically from the SQL file
        if (DB_AUTO_SETUP && isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1049) {
            remarket_db_auto_setup();
            $pdo = remarket_db_open();
        } else {
            throw $e;
        }
    }
} catch (Throwable $e) {
    remarket_db_fail($e->getMessage());
}
