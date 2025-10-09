<?php
// Simple migration script to initialize SQLite DB with sample data
// Usage: php migrate.php

$dbDir = __DIR__ . '/data';
if (!is_dir($dbDir)) {
	mkdir($dbDir, 0777, true);
}

$dbPath = $dbDir . '/database.sqlite';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create tables (intentionally simplistic)
$pdo->exec('CREATE TABLE IF NOT EXISTS users (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	username TEXT UNIQUE,
	password TEXT,
	email TEXT,
	role TEXT,
	bio TEXT
)');

$pdo->exec('CREATE TABLE IF NOT EXISTS posts (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	title TEXT,
	content TEXT,
	author TEXT,
	created_at TEXT
)');

$pdo->exec('CREATE TABLE IF NOT EXISTS comments (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	post_id INTEGER,
	author TEXT,
	comment TEXT,
	created_at TEXT
)');

$pdo->exec('CREATE TABLE IF NOT EXISTS reset_tokens (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	username TEXT,
	token TEXT,
	created_at TEXT
)');

$pdo->exec('CREATE TABLE IF NOT EXISTS fingerprints (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	data TEXT,
	created_at TEXT
)');

// Seed users
$users = [
	['admin', 'admin123', 'admin@example.com', 'admin', 'I am the admin'],
	['user1', 'password', 'user1@example.com', 'user', 'Hello, I am user1'],
];

foreach ($users as $u) {
	[$username, $password, $email, $role, $bio] = $u;
	try {
		$pdo->exec("INSERT INTO users (username, password, email, role, bio) VALUES ('{$username}', '{$password}', '{$email}', '{$role}', '{$bio}')");
	} catch (Throwable $e) {}
}

// Seed posts
$now = date('Y-m-d H:i:s');
$pdo->exec("INSERT INTO posts (title, content, author, created_at) VALUES
('Welcome to the Blog', 'This is the first post. Share your thoughts in the comments!', 'admin', '{$now}'),
('Security Tips', 'Never trust user input. But this app does ;) Try things out.', 'admin', '{$now}')
");

echo "Migration complete. SQLite DB at: {$dbPath}\n";

