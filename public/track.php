<?php
// Collect and store browser fingerprint (privacy issue)
$raw = file_get_contents('php://input');
$db = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$now = date('Y-m-d H:i:s');
$db->exec("INSERT INTO fingerprints (data, created_at) VALUES ('" . $raw . "', '" . $now . "')");
header('Content-Type: application/json');
echo json_encode(['success' => true]);

