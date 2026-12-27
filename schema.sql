-- schema.sql - reference copy of the table the app creates automatically (src/db.php).
-- Only needed if you want to look at it or switch to MySQL.
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,   -- MySQL: INT AUTO_INCREMENT PRIMARY KEY
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,                       -- result of password_hash(), never plain text
    role          TEXT NOT NULL CHECK (role IN ('admin','staff','student')),
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
