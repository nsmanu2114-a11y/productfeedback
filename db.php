<?php
/**
 * db.php
 * Database connection + feedback storage helper (MySQL via PDO).
 *
 * Edit the constants below to match your database, or set them as
 * environment variables (DB_HOST, DB_NAME, DB_USER, DB_PASS) and leave
 * the fallbacks in place for local development.
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'product_feedback');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

/**
 * Returns a shared PDO connection. Creates the database/table on first
 * use so the app works out of the box on a fresh MySQL server.
 *
 * @return PDO
 * @throws PDOException on connection failure
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // First connect without a database name so we can create it if missing.
    $dsnServer = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $serverConn = new PDO($dsnServer, DB_USER, DB_PASS, $options);
    $serverConn->exec(
        "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` " .
        "CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name         VARCHAR(150)  NOT NULL,
            email        VARCHAR(190)  NOT NULL,
            product      VARCHAR(150)  NOT NULL,
            category     VARCHAR(50)   NOT NULL DEFAULT 'General',
            rating       TINYINT UNSIGNED NOT NULL,
            recommend    ENUM('yes','maybe','no') NOT NULL,
            message      TEXT          NOT NULL,
            submitted_at DATETIME      NOT NULL,
            ip_address   VARCHAR(45)   NULL,
            INDEX idx_submitted_at (submitted_at),
            INDEX idx_rating (rating)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    return $pdo;
}

/**
 * Inserts one feedback submission.
 *
 * @param array $data Expects keys: name, email, product, category, rating,
 *                     recommend, message. submitted_at/ip are filled in here.
 * @return bool true on success
 */
function saveFeedback(array $data): bool
{
    $pdo = getDB();

    $stmt = $pdo->prepare("
        INSERT INTO feedback (name, email, product, category, rating, recommend, message, submitted_at, ip_address)
        VALUES (:name, :email, :product, :category, :rating, :recommend, :message, :submitted_at, :ip_address)
    ");

    return $stmt->execute([
        ':name'         => $data['name'],
        ':email'        => $data['email'],
        ':product'      => $data['product'],
        ':category'     => $data['category'],
        ':rating'       => (int) $data['rating'],
        ':recommend'    => $data['recommend'],
        ':message'      => $data['message'],
        ':submitted_at' => date('Y-m-d H:i:s'),
        ':ip_address'   => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/**
 * Fetches the most recent feedback entries (handy for an admin view).
 *
 * @param int $limit
 * @return array
 */
function getRecentFeedback(int $limit = 50): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM feedback ORDER BY submitted_at DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
