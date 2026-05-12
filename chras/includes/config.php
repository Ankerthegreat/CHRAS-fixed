<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'chras_db');

define('ADMIN_EMAIL', 'lucynjokikara@gmail.com');
define('SYSTEM_NAME', 'CHRAS — Kiambu County');
define('SYSTEM_FROM', 'noreply@chras.kesug.com');

define('ALERT_COUNT',   5);
define('ALERT_MINUTES', 6);

function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('DB connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function currentUser(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array {
    $user = currentUser();
    if (!$user) { header('Location: index.php'); exit; }
    return $user;
}

function requireRole(string ...$roles): array {
    $user = requireLogin();
    if (!in_array($user['role'], $roles)) { header('Location: index.php'); exit; }
    return $user;
}

function sendMail(string $to, string $subject, string $body): bool {
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "From: " . SYSTEM_NAME . " <" . SYSTEM_FROM . ">\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    return mail($to, $subject, $body, $headers);
}

function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function db_run(mysqli $db, string $sql, array $params = []): mysqli_stmt {
    $stmt = $db->prepare($sql);
    if (!empty($params)) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p))        $types .= 'i';
            elseif (is_float($p))  $types .= 'd';
            else                   $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}