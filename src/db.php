<?php
// db.php - opens the database and creates it on first run.
// We use SQLite so the project runs with no database server to set up.
// The database file lives in /data, OUTSIDE the public web folder,
// so nobody can download it from the browser.

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }

    $pdo = new PDO('sqlite:' . $dir . '/app.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // One table: users. Passwords are stored as hashes, never as plain text.
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        username      TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role          TEXT NOT NULL CHECK (role IN ('admin','staff','student')),
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");

    // First run only: add three demo accounts so every role can be tested.
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count === 0) {
        $demo = [
            ['admin',   'admin123',   'admin'],
            ['staff',   'staff123',   'staff'],
            ['student', 'student123', 'student'],
        ];
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
        foreach ($demo as [$u, $p, $r]) {
            // password_hash() adds a random salt and stores the algorithm in the hash.
            $stmt->execute([$u, password_hash($p, PASSWORD_DEFAULT), $r]);
        }
    }
    return $pdo;
}
