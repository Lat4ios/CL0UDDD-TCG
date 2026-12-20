<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/Database.php';
use App\Database;
$email = getenv('ADMIN_EMAIL');
$password = getenv('ADMIN_PASSWORD');
if (!$email || !$password) { fwrite(STDERR, "ADMIN_EMAIL and ADMIN_PASSWORD must be set.\n"); exit(1); }
if (strlen($password) < 12) { fwrite(STDERR, "ADMIN_PASSWORD must be at least 12 characters.\n"); exit(1); }
$db = Database::connection();
$check = $db->prepare('SELECT id FROM admins WHERE email = ?');
$check->execute([$email]);
if ($check->fetchColumn()) { echo "Admin already exists; leaving its password unchanged.\n"; exit(0); }
$insert = $db->prepare('INSERT INTO admins(email, password_hash) VALUES (?, ?)');
$insert->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Initial admin created: {$email}\n";
